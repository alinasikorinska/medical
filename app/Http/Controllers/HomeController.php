<?php

namespace App\Http\Controllers;

use App\Services\DoctorAvailabilityService;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class HomeController extends Controller
{
    public function index()
    {
        $doctors = User::where('role', 'doctor')
            ->has('doctorProfile') 
            ->with(['doctorProfile.specialties'])
            ->take(6)
            ->get();

        return view('home', compact('doctors'));
    }
public function showDoctor($id, DoctorAvailabilityService $availabilityService)
{
    $isModerator = Gate::allows('moderate', Review::class);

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
    $canReview = Gate::allows('create', [Review::class, $doctor]);

    return view('doctor-profile', compact('doctor', 'blockedDates', 'canReview'));
}
}
