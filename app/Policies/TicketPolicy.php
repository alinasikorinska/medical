<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TicketPolicy
{
    /** The patient who opened the ticket, and any admin or super-admin. */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff()
            || ($user->isPatient() && $ticket->user_id === $user->id);
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    /** The owner closing their own chat. Admins close tickets from the admin panel. */
    public function close(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id;
    }

    public function unassign(User $user, Ticket $ticket): Response
    {
        return (int) $ticket->admin_id === (int) $user->id
            ? Response::allow()
            : Response::deny('Only current assignee can unassign this ticket.');
    }
}
