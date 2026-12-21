<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function accessStaffQueue(User $user): bool
    {
        return in_array($user->role, SupportTicket::SUPPORT_ROLES, true);
    }

    public function manageRouting(User $user): bool
    {
        return $user->role === 'celp_head';
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        if ((int) $ticket->requester_id === (int) $user->id) {
            return true;
        }

        return $this->canHandleAsStaff($user, $ticket);
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        if ($ticket->isClosed()) {
            return false;
        }

        return $this->view($user, $ticket);
    }

    public function manage(User $user, SupportTicket $ticket): bool
    {
        return $this->canHandleAsStaff($user, $ticket);
    }

    public function confirmOrReopen(User $user, SupportTicket $ticket): bool
    {
        return (int) $ticket->requester_id === (int) $user->id
            && $ticket->status === SupportTicket::STATUS_RESOLVED;
    }

    public function canHandleAsStaff(User $user, SupportTicket $ticket): bool
    {
        if (! $this->accessStaffQueue($user)) {
            return false;
        }

        if ((int) $ticket->assigned_to_user_id === (int) $user->id) {
            return true;
        }

        if ($user->role === 'celp_head') {
            return true;
        }

        if ($ticket->assigned_role === $user->role) {
            return true;
        }

        if ($user->role === 'coordinator' && $ticket->escalated_from_role === 'celp_secretary') {
            return true;
        }

        return false;
    }
}
