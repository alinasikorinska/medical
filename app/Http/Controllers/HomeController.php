<?php

namespace App\Http\Controllers;

use App\Services\DoctorAvailabilityService;
use App\Models\User; // Ensure this is here
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        // We added a check to make sure the doctor actually has a profile 
        // to prevent "Trying to access property of non-object" errors.
        $doctors = User::where('role', 'doctor')
            ->has('doctorProfile') 
            ->with(['doctorProfile.specialties'])
            ->take(6)
            ->get();

        return view('home', compact('doctors'));
    }
    // app/Http/Controllers/HomeController.php

public function showDoctor($id, DoctorAvailabilityService $availabilityService)
{
    $isModerator = auth()->check() && in_array(auth()->user()->role, ['admin', 'super-admin'], true);

    $doctor = User::where('role', 'doctor')
        ->with(['doctorProfile.specialties', 'doctorProfile.timeOff'])
        ->with(['reviews' => function ($query) use ($isModerator) {
            if (!$isModerator) {
                $query->where('status', 'visible');
            }
            $query->with('user')->latest();
        }])
        ->findOrFail($id);

    $blockedDates = $availabilityService->getBlockedDates($doctor);

    return view('doctor-profile', compact('doctor', 'blockedDates'));
}
}
