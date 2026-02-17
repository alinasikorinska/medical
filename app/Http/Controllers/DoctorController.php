<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorTimeOff;
use App\Models\DoctorProfile;
use App\Models\Setting;
use App\Mail\AppointmentPrescriptionMail;
use App\Mail\DoctorTimeOffRequestedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $doctorId = auth()->id();

        $query = Appointment::where('doctor_id', $doctorId)->orderBy('appointment_date', 'asc');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }

        $appointments = $query->paginate(12)->withQueryString();

        return view('doctor.dashboard', compact('appointments'));
    }

    public function profile()
    {
        $doctor = auth()->user()->load('doctorProfile');
        if (!$doctor->doctorProfile) {
            $doctor->doctorProfile()->create([
                'bio' => null,
                'experience_years' => 0,
                'price_per_visit' => 0,
                'slot_duration_minutes' => 30,
                'working_days' => [],
            ]);
            $doctor->load('doctorProfile');
        }

        $timeOffRequests = $doctor->doctorProfile->timeOff()->latest()->paginate(10);

        return view('doctor.profile', compact('doctor', 'timeOffRequests'));
    }

    public function updateProfile(Request $request)
    {
        $doctor = auth()->user()->load('doctorProfile');
        $profile = $doctor->doctorProfile;
        if (!$profile) {
            $profile = new DoctorProfile(['user_id' => $doctor->id]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $doctor->id],
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
            'bio' => 'nullable|string|max:4000',
            'experience_years' => 'required|integer|min:0|max:80',
            'price_per_visit' => 'required|numeric|min:0|max:999999.99',
            'slot_duration_minutes' => 'required|integer|min:5|max:240',
            'working_days' => 'array',
            'working_days.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'day_start' => 'array',
            'day_end' => 'array',
        ]);

        if ($request->hasFile('profile_picture')) {
            if ($doctor->profile_picture && Storage::disk($this->avatarDisk())->exists($doctor->profile_picture)) {
                Storage::disk($this->avatarDisk())->delete($doctor->profile_picture);
            }

            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $validated['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        $doctor->update([
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'phone' => $validated['phone'],
            'profile_picture' => $validated['profile_picture'] ?? $doctor->profile_picture,
        ]);

        $selectedDays = $request->input('working_days', []);
        $dayStarts = $request->input('day_start', []);
        $dayEnds = $request->input('day_end', []);
        $workingDays = [];

        foreach ($selectedDays as $day) {
            $start = trim((string) ($dayStarts[$day] ?? ''));
            $end = trim((string) ($dayEnds[$day] ?? ''));

            if ($start === '' || $end === '') {
                return back()->withErrors([
                    'working_days' => "Please set start and end time for {$day}.",
                ])->withInput();
            }

            if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
                return back()->withErrors([
                    'working_days' => "Invalid time format for {$day}.",
                ])->withInput();
            }

            if ($start >= $end) {
                return back()->withErrors([
                    'working_days' => "End time must be later than start time for {$day}.",
                ])->withInput();
            }

            $workingDays[$day] = "{$start}-{$end}";
        }

        $profile->fill([
            'bio' => $validated['bio'] ?? null,
            'experience_years' => (int) $validated['experience_years'],
            'price_per_visit' => $validated['price_per_visit'],
            'slot_duration_minutes' => (int) $validated['slot_duration_minutes'],
            'working_days' => $workingDays,
        ]);
        $profile->user_id = $doctor->id;
        $profile->save();

        return redirect()->route('doctor.settings')->with('success', 'Profile updated successfully.');
    }

    public function storeTimeOff(Request $request)
    {
        $doctor = auth()->user()->load('doctorProfile');
        $profile = $doctor->doctorProfile;

        if (!$profile) {
            return back()->withErrors(['time_off' => 'Doctor profile is missing.'])->withInput();
        }

        $validated = $request->validate([
            'type' => 'required|in:day_off,sick_leave,vacation',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'reason' => 'nullable|string|max:2000',
        ]);

        $startAt = Carbon::parse($validated['start_at']);
        $endAt = Carbon::parse($validated['end_at']);
        if ($startAt->lt(Carbon::now())) {
            return back()->withErrors([
                'start_at' => 'Start date/time must be in the future.',
            ])->withInput();
        }

        if (!$this->isRangeWithinWorkingSchedule($profile, $startAt, $endAt)) {
            return back()->withErrors([
                'start_at' => 'Time off must match your configured working days and working hours.',
            ])->withInput();
        }

        $timeOff = DoctorTimeOff::create([
            'doctor_profile_id' => $profile->id,
            'type' => $validated['type'],
            'start_at' => $startAt,
            'end_at' => $endAt,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
            'approved_by' => null,
        ]);
        
        $mailWarnings = [];
        $adminEmail = Setting::where('key', 'contact_email')->value('value');
        if (!$adminEmail) {
            $mailWarnings[] = 'Time-off request was saved, but clinic contact email is not configured.';
        } else {
            $mailData = [
                'doctor_name' => trim(($doctor->name ?? '') . ' ' . ($doctor->surname ?? '')),
                'type' => str_replace('_', ' ', ucfirst($timeOff->type)),
                'start_at' => $timeOff->start_at->format('d M Y H:i'),
                'end_at' => $timeOff->end_at->format('d M Y H:i'),
                'status' => $timeOff->status,
                'reason' => $timeOff->reason,
            ];

            try {
                Mail::to($adminEmail)->send(new DoctorTimeOffRequestedMail($mailData));
            } catch (\Throwable $e) {
                $mailWarnings[] = 'Time-off request was saved, but notification email could not be sent.';
            }
        }

        $response = redirect()->route('doctor.settings')->with('success', 'Time-off request submitted. Waiting for approval.');
        if (!empty($mailWarnings)) {
            $response->with('warning', implode(' ', $mailWarnings));
        }
        return $response;
    }

    private function isRangeWithinWorkingSchedule(DoctorProfile $profile, Carbon $startAt, Carbon $endAt): bool
    {
        $workingDays = $profile->working_days;
        if (!is_array($workingDays) || empty($workingDays)) {
            return false;
        }

        $dayCursor = $startAt->copy()->startOfDay();
        $lastDay = $endAt->copy()->startOfDay();

        while ($dayCursor->lte($lastDay)) {
            $dayName = $dayCursor->format('l');
            $range = $workingDays[$dayName] ?? null;
            if (!is_string($range) || !str_contains($range, '-')) {
                return false;
            }

            [$windowStart, $windowEnd] = array_map('trim', explode('-', $range, 2));
            if ($windowStart === '' || $windowEnd === '' || $windowStart >= $windowEnd) {
                return false;
            }

            $workStart = Carbon::createFromFormat('Y-m-d H:i', $dayCursor->format('Y-m-d') . ' ' . $windowStart);
            $workEnd = Carbon::createFromFormat('Y-m-d H:i', $dayCursor->format('Y-m-d') . ' ' . $windowEnd);
            $requestSegmentStart = $startAt->copy()->max($dayCursor->copy()->startOfDay());
            $requestSegmentEnd = $endAt->copy()->min($dayCursor->copy()->endOfDay());

            if ($requestSegmentStart->lte($requestSegmentEnd)) {
                $hasWorkingOverlap = $requestSegmentStart->lt($workEnd) && $workStart->lt($requestSegmentEnd);
                if (!$hasWorkingOverlap) {
                    return false;
                }
            }

            $dayCursor->addDay();
        }

        return true;
    }

    public function updateComment(Request $request, Appointment $appointment)
    {
        if ((int) $appointment->doctor_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'doctor_comments' => 'nullable|string|max:4000',
        ]);

        $appointment->update([
            'doctor_comments' => $validated['doctor_comments'] ?? null,
        ]);

        $comment = trim((string) ($validated['doctor_comments'] ?? ''));
        $mailWarning = null;
        if ($comment !== '') {
            $doctorName = trim((auth()->user()->name ?? '') . ' ' . (auth()->user()->surname ?? ''));
            $mailData = [
                'appointment_id' => $appointment->id,
                'patient_name' => $appointment->full_name,
                'doctor_name' => $doctorName,
                'date' => $appointment->appointment_date?->format('Y-m-d'),
                'time' => $appointment->appointment_date?->format('H:i'),
                'doctor_comments' => $comment,
            ];

            try {
                Mail::to($appointment->email)->send(new AppointmentPrescriptionMail($mailData));
            } catch (\Exception $e) {
                $mailWarning = "Comment was saved, but prescription email could not be sent.";
            }
        }

        $response = back()->with('success', "Comment updated for appointment #{$appointment->id}.");
        if ($mailWarning) {
            $response->with('warning', $mailWarning);
        }
        return $response;
    }
}
