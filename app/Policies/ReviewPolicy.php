<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    /**
     * Only patients who have actually seen the doctor can review them.
     * The message is shown to the user as a warning.
     */
    public function create(User $user, User $doctor): Response
    {
        if (!$user->isPatient()) {
            return Response::deny('Only patients can leave reviews.');
        }

        return $user->hasVisited($doctor)
            ? Response::allow()
            : Response::deny('You can review this doctor after your appointment.');
    }

    /** See hidden reviews, and hide or show them. */
    public function moderate(User $user): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->isSuperAdmin();
    }
}
