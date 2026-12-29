<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Appointment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Setting;
use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentUpdatedMail;
use App\Services\DoctorAvailabilityService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function __construct(private DoctorAvailabilityService $availabilityService)
    {
    }

    public function profile()
    {
        return view('admin.profile');
    }

    public function updateProfile(Request $request)
    {
        $admin = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $admin->id],
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        if ($request->hasFile('profile_picture')) {
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }

            $this->deleteAvatarIfExists($admin->profile_picture);
            $validated['profile_picture'] = $upload['path'];
        }

        $admin->update($validated);

        return redirect()->route('admin.profile')->with('success', 'Profile updated successfully.');
    }

    public function index()
    {
        $today = Carbon::today();

        $stats = [
            'total_appointments' => Appointment::count(),
            'pending_messages' => Ticket::whereNull('admin_id')
                ->whereIn('status', ['open', 'ongoing'])
                ->count(),
            'upcoming_appointments' => Appointment::whereDate('appointment_date', '>=', $today)->count(),
            'resolved_tickets' => Ticket::where('status', 'resolved')->count(),
        ];

        $recentTickets = Ticket::with(['user', 'admin'])
            ->latest()
            ->take(5)
            ->get();

        $upcomingAppointments = Appointment::with('doctor')
            ->whereDate('appointment_date', '>=', $today)
            ->orderBy('appointment_date')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTickets', 'upcomingAppointments'));
    }

    public function messages(Request $request)
    {
        $adminId = auth()->id();
        $status = $request->query('status');
        $assignment = $request->query('assignment', 'all');
        $search = trim((string) $request->query('search', ''));
        $assigneeId = $request->query('assignee_id');
        $sortBy = $request->query('sort_by', 'date');
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $selectedTicketId = $request->query('ticket');

        $query = Ticket::with(['user', 'admin', 'latestMessage']);

        if (in_array($status, ['open', 'ongoing', 'resolved'])) {
            $query->where('status', $status);
        }

        if ($assignment === 'unassigned') {
            $query->whereNull('admin_id');
        } elseif ($assignment === 'mine') {
            $query->where('admin_id', $adminId);
        } elseif ($assignment === 'assigned') {
            $query->whereNotNull('admin_id');
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('surname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($assigneeId !== null && $assigneeId !== '') {
            if ($assigneeId === 'unassigned') {
                $query->whereNull('admin_id');
            } elseif (ctype_digit((string) $assigneeId)) {
                $query->where('admin_id', (int) $assigneeId);
            }
        }

        $sortColumn = $sortBy === 'id' ? 'id' : 'created_at';
        $query->orderBy($sortColumn, $sortDir);

        $tickets = $query->paginate(12)->withQueryString();
        $admins = User::where('role', 'admin')->orderBy('name')->orderBy('surname')->get(['id', 'name', 'surname']);

        $activeTicket = null;
        if ($selectedTicketId) {
            $activeTicket = Ticket::with(['user', 'admin', 'messages.sender'])
                ->find($selectedTicketId);
        } elseif ($tickets->count() > 0) {
            $activeTicket = Ticket::with(['user', 'admin', 'messages.sender'])
                ->find($tickets->first()->id);
        }

        return view('admin.messages', compact(
            'tickets',
            'activeTicket',
            'status',
            'assignment',
            'search',
            'assigneeId',
            'sortBy',
            'sortDir',
            'admins'
        ));
    }

    public function assign(Ticket $ticket)
    {
        $updates = ['admin_id' => auth()->id()];
        if (in_array($ticket->status, ['open', 'resolved'])) {
            $updates['status'] = 'ongoing';
        }
        $ticket->update($updates);

        if (request()->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Ticket #{$ticket->id} assigned to you.",
                'ticket' => $ticket->fresh(),
            ]);
        }

        return back()->with('success', "Ticket #{$ticket->id} assigned to you.");
    }

    public function unassign(Ticket $ticket, Request $request)
    {
        if ((int) $ticket->admin_id !== (int) auth()->id()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Only current assignee can unassign this ticket.',
                ], 403);
            }
            return back()->withErrors(['ticket' => 'Only current assignee can unassign this ticket.']);
        }

        $ticket->update(['admin_id' => null]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Ticket #{$ticket->id} unassigned.",
                'ticket' => $ticket->fresh(),
            ]);
        }

        return back()->with('success', "Ticket #{$ticket->id} unassigned.");
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:4000',
        ]);

        Message::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'receiver_id' => $ticket->user_id,
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $updates = [];
        if (in_array($ticket->status, ['open', 'resolved'])) {
            $updates['status'] = 'ongoing';
        }
        if ($ticket->admin_id !== auth()->id()) {
            $updates['admin_id'] = auth()->id();
        }
        if (!empty($updates)) {
            $ticket->update($updates);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Reply sent to ticket #{$ticket->id}.",
            ]);
        }

        return redirect()->route('admin.messages', [
            'ticket' => $ticket->id,
            'status' => $request->input('status'),
            'assignment' => $request->input('assignment'),
            'search' => $request->input('search'),
            'assignee_id' => $request->input('assignee_id'),
            'sort_by' => $request->input('sort_by'),
            'sort_dir' => $request->input('sort_dir'),
        ])->with('success', "Reply sent to ticket #{$ticket->id}.");
    }

    public function closeTicket(Ticket $ticket, Request $request)
    {
        $ticket->update([
            'status' => 'resolved',
            'admin_id' => $ticket->admin_id ?? auth()->id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Chat has been closed. You can open a new chat for a new question.",
                'ticket' => $ticket->fresh(),
            ]);
        }

        return back()->with('success', "Ticket #{$ticket->id} marked as resolved.");
    }

    public function storeAppointment(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'doctor_id' => 'required|integer|exists:users,id',
            'appointment_date' => 'required|date_format:Y-m-d',
            'appointment_time' => 'required|date_format:H:i',
            'status' => 'required|in:created,pending,unpaid,confirmed,cancelled',
        ]);

        $doctor = User::where('id', $validated['doctor_id'])
            ->where('role', 'doctor')
            ->with('doctorProfile')
            ->first();

        if (!$doctor) {
            return back()->withErrors(['doctor_id' => 'Selected user is not a doctor.'])->withInput();
        }

        $slots = $this->availabilityService->getAvailableSlots($doctor, $validated['appointment_date']);
        if (!in_array($validated['appointment_time'], $slots, true)) {
            return back()->withErrors(['appointment_time' => 'Selected slot is not available for this doctor/date.'])->withInput();
        }

        $dateTime = Carbon::createFromFormat('Y-m-d H:i', "{$validated['appointment_date']} {$validated['appointment_time']}");

        try {
            $appointment = Appointment::create([
                'user_id' => null,
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'doctor_id' => $doctor->id,
                'appointment_date' => $dateTime,
                'status' => $validated['status'],
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['appointment_time' => 'Selected slot is not available for this doctor/date.'])->withInput();
        }

        $mailData = [
            'doctor_name' => trim($doctor->name . ' ' . $doctor->surname),
            'patient_name' => $validated['full_name'],
            'patient_email' => $validated['email'],
            'patient_phone' => $validated['phone'],
            'date' => $validated['appointment_date'],
            'time' => $validated['appointment_time'],
        ];

        $mailWarnings = [];
        try {
            Mail::to($validated['email'])->send(new AppointmentBookedMail($mailData));
        } catch (\Throwable $e) {
            $mailWarnings[] = "Appointment #{$appointment->id} was created, but patient email could not be sent.";
        }

        $adminEmail = Setting::where('key', 'contact_email')->value('value');
        if (!$adminEmail) {
            $mailWarnings[] = 'Clinic contact email is not configured, so admin notification was not sent.';
        } else {
            try {
                Mail::to($adminEmail)->send(new AppointmentBookedMail($mailData));
            } catch (\Throwable $e) {
                $mailWarnings[] = "Appointment #{$appointment->id} was created, but clinic notification email could not be sent.";
            }
        }

        $response = back()->with('success', "Appointment #{$appointment->id} created.");
        if (!empty($mailWarnings)) {
            $response->with('warning', implode(' ', $mailWarnings));
        }
        return $response;
    }

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'doctor_id' => 'required|integer|exists:users,id',
            'appointment_date' => 'nullable|date_format:Y-m-d',
            'appointment_time' => 'nullable|date_format:H:i',
            'status' => 'required|in:created,pending,unpaid,confirmed,cancelled',
        ]);

        $doctor = User::where('id', $validated['doctor_id'])
            ->where('role', 'doctor')
            ->with('doctorProfile')
            ->first();

        if (!$doctor) {
            return back()->withErrors(['doctor_id' => 'Selected user is not a doctor.'])->withInput();
        }

        $oldDoctorId = (int) $appointment->doctor_id;
        $oldDate = $appointment->appointment_date->format('Y-m-d');
        $oldTime = $appointment->appointment_date->format('H:i');

        $date = trim((string) ($validated['appointment_date'] ?? '')) ?: $oldDate;
        $time = trim((string) ($validated['appointment_time'] ?? '')) ?: $oldTime;

        $isSameSlot = (int) $doctor->id === $oldDoctorId
            && $date === $oldDate
            && $time === $oldTime;

        $isRescheduling = !$isSameSlot;

        if ($isRescheduling && (trim((string) ($validated['appointment_date'] ?? '')) === '' || trim((string) ($validated['appointment_time'] ?? '')) === '')) {
            return back()->withErrors([
                'appointment_time' => 'Please select a valid time slot when changing doctor or date.',
            ])->withInput();
        }

        $selectedDate = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $today = Carbon::today();
        if ($isRescheduling && $selectedDate->lt($today)) {
            return back()->withErrors([
                'appointment_date' => 'You cannot choose a past date.',
            ])->withInput();
        }

        $workingDays = $doctor->doctorProfile?->working_days;
        $dayName = $selectedDate->format('l');
        if ($isRescheduling && (!is_array($workingDays) || !isset($workingDays[$dayName]))) {
            return back()->withErrors([
                'appointment_date' => 'Selected date is not in this doctor working days.',
            ])->withInput();
        }

        $availableSlots = $this->availabilityService->getAvailableSlots($doctor, $date, $appointment->id);
        if ($isRescheduling && !in_array($time, $availableSlots, true)) {
            return back()->withErrors([
                'appointment_time' => 'Selected slot is not available for this doctor/date.',
            ])->withInput();
        }

        $oldDoctorName = trim(($appointment->doctor?->name ?? '') . ' ' . ($appointment->doctor?->surname ?? ''));
        $oldStatus = $appointment->status;

        $appointmentDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}");
        try {
            $appointment->update([
                'doctor_id' => $doctor->id,
                'appointment_date' => $appointmentDateTime,
                'status' => $validated['status'],
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // For example, re-activating a cancelled appointment whose slot was booked again since.
            return back()->withErrors([
                'appointment_time' => 'Another active appointment already uses this slot.',
            ])->withInput();
        }

        $mailData = [
            'appointment_id' => $appointment->id,
            'patient_name' => $appointment->full_name,
            'patient_email' => $appointment->email,
            'patient_phone' => $appointment->phone,
            'doctor_name' => trim($doctor->name . ' ' . $doctor->surname),
            'date' => $appointmentDateTime->format('Y-m-d'),
            'time' => $appointmentDateTime->format('H:i'),
            'status' => $appointment->status,
            'old_doctor_name' => $oldDoctorName,
            'old_date' => $oldDate,
            'old_time' => $oldTime,
            'old_status' => $oldStatus,
        ];

        $mailWarnings = [];
        try {
            Mail::to($appointment->email)->send(new AppointmentUpdatedMail($mailData));
        } catch (\Exception $e) {
            $mailWarnings[] = "Appointment #{$appointment->id} was updated, but patient email could not be sent.";
        }

        $adminEmail = Setting::where('key', 'contact_email')->value('value');
        if (!$adminEmail) {
            $mailWarnings[] = 'Clinic contact email is not configured, so admin update notification was not sent.';
        } else {
            try {
                Mail::to($adminEmail)->send(new AppointmentUpdatedMail($mailData));
            } catch (\Exception $e) {
                $mailWarnings[] = "Appointment #{$appointment->id} was updated, but clinic notification email could not be sent.";
            }
        }

        $response = back()->with('success', "Appointment #{$appointment->id} updated successfully.");
        if (!empty($mailWarnings)) {
            $response->with('warning', implode(' ', $mailWarnings));
        }
        return $response;
    }
    public function appointments(Request $request)
    {
        $doctors = \App\Models\User::where('role', 'doctor')
            ->has('doctorProfile')
            ->with('doctorProfile.timeOff')
            ->get();

        $doctorBlockedDatesMap = [];
        foreach ($doctors as $doctor) {
            $doctorBlockedDatesMap[$doctor->id] = $this->availabilityService->getBlockedDates($doctor);
        }

        $query = \App\Models\Appointment::with(['patient', 'doctor']);
        $sortBy = $request->query('sort_by', 'date');
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($request->has('search') && $request->search != '') {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('full_name', 'like', "%{$searchTerm}%")
                ->orWhere('email', 'like', "%{$searchTerm}%")
                ->orWhere('phone', 'like', "%{$searchTerm}%");
            });
        }

        if ($request->has('doctor_id') && $request->doctor_id != '') {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->has('date') && $request->date != '') {
            $query->whereDate('appointment_date', $request->date);
        }

        $sortColumn = $sortBy === 'id' ? 'id' : 'appointment_date';
        $appointments = $query->orderBy($sortColumn, $sortDir)->paginate(10);

        return view('admin.appointments', compact('appointments', 'doctors', 'doctorBlockedDatesMap', 'sortBy', 'sortDir'));
    }

    public function deleteAppointment(Appointment $appointment)
    {
        $appointmentId = $appointment->id;
        $appointment->delete();

        return back()->with('success', "Appointment #{$appointmentId} deleted.");
    }

    public function bulkDeleteAppointments(Request $request)
    {
        $validated = $request->validate([
            'appointment_ids' => 'required|array|min:1',
            'appointment_ids.*' => 'integer|exists:appointments,id',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['appointment_ids'])));
        $deleted = Appointment::whereIn('id', $ids)->delete();

        return back()->with('success', "{$deleted} appointment(s) deleted.");
    }
}
