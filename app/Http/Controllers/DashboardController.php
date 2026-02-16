<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment; // Required to use Appointment::
use Illuminate\Support\Facades\Storage;
// use App\Models\User; // Not strictly needed for this logic, but okay to keep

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

    // Get all tickets for the user
    $tickets = \App\Models\Ticket::where('user_id', $userId)
        ->latest()
        ->get();

    // Default to the latest active ticket for the chat box
    $activeTicket = \App\Models\Ticket::where('user_id', $userId)
        ->whereIn('status', ['open', 'ongoing'])
        ->latest()
        ->first();

    return view('dashboard', compact('appointments', 'tickets', 'activeTicket'));
}

public function updateProfile(Request $request)
{
    $user = auth()->user();
    if ($user->role !== 'patient') {
        abort(403);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'surname' => 'required|string|max:255',
        'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $user->id],
        'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:4096',
    ]);

    if ($request->hasFile('profile_picture')) {
        if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
            Storage::disk('public')->delete($user->profile_picture);
        }

        $file = $request->file('profile_picture');
        $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
        $path = $file->storeAs('avatars', $filename, 'public');
        $validated['profile_picture'] = $path;
    }

    $user->update($validated);

    return redirect()->route('dashboard')->with('success', 'Profile updated successfully.');
}
}
