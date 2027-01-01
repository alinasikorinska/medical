<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePatientProfileRequest;
use Illuminate\Http\Request;
use App\Models\Appointment;

class DashboardController extends Controller
{
public function index(Request $request)
{
    $user = auth()->user();
    if ($user->role === 'super-admin') {
        return redirect()->route('superadmin.dashboard');
    }
    if ($user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }
    if ($user->role === 'doctor') {
        return redirect()->route('doctor.dashboard');
    }
    if ($user->role === 'patient' && !$user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }
    $userId = $user->id;

    $appointments = Appointment::where('email', $user->email)
        ->with('doctor')
        ->orderBy('appointment_date', 'asc')
        ->get();

    $tickets = \App\Models\Ticket::where('user_id', $userId)
        ->latest()
        ->get();

    $activeTicket = \App\Models\Ticket::where('user_id', $userId)
        ->whereIn('status', ['open', 'ongoing'])
        ->latest()
        ->first();

    return view('dashboard', compact('appointments', 'tickets', 'activeTicket'));
}

public function updateProfile(UpdatePatientProfileRequest $request)
{
    $user = auth()->user();
    $validated = $request->validated();

    if ($request->hasFile('profile_picture')) {
        $upload = $this->storeAvatar($request->file('profile_picture'));
        if (!$upload['path']) {
            return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
        }

        $this->deleteAvatarIfExists($user->profile_picture);
        $validated['profile_picture'] = $upload['path'];
    }

    $user->update($validated);

    return redirect()->route('dashboard')->with('success', 'Profile updated successfully.');
}
}
