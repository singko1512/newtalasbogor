<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->user_id === $user->id;
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->user_id === $user->id;
    }

    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function closeByRequester(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id && $ticket->status === Ticket::STATUS_RESOLVED;
    }

    public function rate(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id
            && in_array($ticket->status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED], true);
    }
}
