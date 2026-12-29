<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentCancelledMail;
use App\Services\DoctorAvailabilityService;
use Illuminate\Support\Facades\Mail;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    public function __construct(private DoctorAvailabilityService $availabilityService)
    {
    }

public function store(Request $request, $doctorId)
{
    $request->validate([
        'patient_name' => 'required|string|max:255',
        'patient_email' => 'required|email|max:255',
        'patient_phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
        'notes' => 'nullable|string|max:2000',
        'appointment_date' => 'required|date',
        'appointment_time' => 'required|date_format:H:i',
    ]);

    $dateTime = Carbon::parse($request->appointment_date . ' ' . $request->appointment_time);
    $doctor = User::where('id', $doctorId)
        ->where('role', 'doctor')
        ->with('doctorProfile')
        ->first();
    if (!$doctor || !$doctor->doctorProfile) {
        return back()
            ->withErrors(['doctor' => 'Selected doctor is invalid.'])
            ->withInput();
    }

    $availableSlots = $this->availabilityService->getAvailableSlots($doctor, $request->appointment_date);
    if (!in_array($request->appointment_time, $availableSlots, true)) {
        return back()
            ->withErrors(['appointment_time' => 'Selected slot is not available anymore. Please pick another one.'])
            ->withInput();
    }

    try {
        $appointment = Appointment::create([
            'user_id' => auth()->id(),
            'doctor_id' => $doctorId,
            'full_name' => $request->patient_name,
            'email' => $request->patient_email,
            'phone' => $request->patient_phone,
            'notes' => $request->notes,
            'appointment_date' => $dateTime,
            'status' => 'created',
        ]);
    } catch (UniqueConstraintViolationException $e) {
        // Someone else booked this slot between our availability check and this insert.
        return back()
            ->withErrors(['appointment_time' => 'Selected slot is not available anymore. Please pick another one.'])
            ->withInput();
    }

    $mailData = [
        'doctor_name' => $doctor->name . ' ' . $doctor->surname,
        'patient_name' => $request->patient_name,
        'patient_email' => $request->patient_email,
        'patient_phone' => $request->patient_phone,
        'notes' => $request->notes,
        'date' => $request->appointment_date,
        'time' => $request->appointment_time,
    ];

    $mailWarnings = [];
    $adminEmail = Setting::where('key', 'contact_email')->value('value');
    if (!$adminEmail) {
        $mailWarnings[] = 'Clinic contact email is not configured, so admin notification was not sent.';
    } else {
        try {
            Mail::to($adminEmail)->send(new AppointmentBookedMail($mailData));
        } catch (\Exception $e) {
            $mailWarnings[] = 'Appointment saved, but admin notification email could not be sent.';
        }
    }

    try {
        Mail::to($request->patient_email)->send(new AppointmentBookedMail($mailData));
    } catch (\Exception $e) {
        $mailWarnings[] = 'Appointment saved, but patient confirmation email could not be sent.';
    }

    $response = back()->with('success', 'Your appointment has been requested successfully!');
    if (!empty($mailWarnings)) {
        $response->with('warning', implode(' ', $mailWarnings));
    }
    return $response;
}
    
public function getAvailableSlots(Request $request, $doctorId)
{
    $date = $request->date;
    $excludeAppointmentId = $request->query('exclude_appointment') ? (int) $request->query('exclude_appointment') : null;
    $doctor = User::where('id', $doctorId)
        ->where('role', 'doctor')
        ->with('doctorProfile')
        ->first();
    if (!$doctor || !$doctor->doctorProfile) {
        return response()->json([]);
    }
    $slots = $this->availabilityService->getAvailableSlots($doctor, (string) $date, $excludeAppointmentId);
    return response()->json($slots);
}
public function cancel(Appointment $appointment)
{
    $user = auth()->user();
    $ownsByUserId = (int) $appointment->user_id === (int) $user->id;
    $ownsLegacyGuestBooking = empty($appointment->user_id)
        && strcasecmp((string) $appointment->email, (string) $user->email) === 0;

    if (!$ownsByUserId && !$ownsLegacyGuestBooking) {
        return redirect()->route('dashboard')->with('warning', 'You cannot cancel this appointment.');
    }

    $appointment->update([
        'user_id' => $appointment->user_id ?: $user->id,
        'status' => 'cancelled',
    ]);

    $doctorName = $appointment->doctor
        ? trim($appointment->doctor->name . ' ' . $appointment->doctor->surname)
        : 'Specialist';

    $mailData = [
        'doctor_name'    => $doctorName,
        'patient_name'   => $appointment->full_name,
        'patient_email'  => $appointment->email,
        'date'           => $appointment->appointment_date->format('d M Y'),
        'time'           => $appointment->appointment_date->format('H:i A'),
    ];

    $mailWarnings = [];
    $adminEmail = \App\Models\Setting::where('key', 'contact_email')->value('value');
    if (!$adminEmail) {
        $mailWarnings[] = 'Clinic contact email is not configured, so admin cancellation notification was not sent.';
    } else {
        try {
            Mail::to($adminEmail)->send(new AppointmentCancelledMail($mailData));
        } catch (\Exception $e) {
            $mailWarnings[] = 'Appointment was cancelled, but admin notification email could not be sent.';
        }
    }

    try {
        Mail::to($appointment->email)->send(new AppointmentCancelledMail($mailData));
    } catch (\Exception $e) {
        $mailWarnings[] = 'Appointment was cancelled, but patient cancellation email could not be sent.';
    }

    $response = redirect()->route('dashboard')->with('success', 'Appointment cancelled successfully.');
    if (!empty($mailWarnings)) {
        $response->with('warning', implode(' ', $mailWarnings));
    }
    return $response;
}
}
