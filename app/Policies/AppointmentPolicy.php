<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    /** The patient who booked it. Guest bookings belong to the account with the same email, once it is verified. */
    public function cancel(User $user, Appointment $appointment): Response
    {
        $ownsByUserId = (int) $appointment->user_id === (int) $user->id;
        $ownsLegacyGuestBooking = empty($appointment->user_id)
            && $user->hasVerifiedEmail()
            && strcasecmp((string) $appointment->email, (string) $user->email) === 0;

        return $ownsByUserId || $ownsLegacyGuestBooking
            ? Response::allow()
            : Response::deny('You cannot cancel this appointment.');
    }

    /** Only the doctor the appointment is with. */
    public function comment(User $user, Appointment $appointment): bool
    {
        return (int) $appointment->doctor_id === (int) $user->id;
    }
}
