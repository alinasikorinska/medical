<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /** The profile form on the patient dashboard. Other roles have their own profile pages. */
    public function updatePatientProfile(User $user, User $patient): bool
    {
        return $user->isPatient() && $user->is($patient);
    }

    public function manageDoctor(User $user, User $doctor): Response
    {
        return $this->manageUserWithRole($user, $doctor->isDoctor());
    }

    public function manageAdmin(User $user, User $admin): Response
    {
        return $this->manageUserWithRole($user, $admin->isAdmin());
    }

    /** A target with the wrong role is a 404, as if the doctor or admin didn't exist. */
    private function manageUserWithRole(User $user, bool $targetHasRole): Response
    {
        if (!$user->isSuperAdmin()) {
            return Response::deny();
        }

        return $targetHasRole ? Response::allow() : Response::denyAsNotFound();
    }
}
