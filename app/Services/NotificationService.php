<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class NotificationService
{
    public function notifyUser(
        User $user,
        string $type,
        string $title,
        string $message,
        ?Ticket $ticket = null,
        ?string $actionUrl = null
    ): Notification {
        return Notification::query()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'is_read' => false,
        ]);
    }

    public function notifyStaff(
        string $type,
        string $title,
        string $message,
        ?Ticket $ticket = null,
        ?string $actionUrl = null,
        bool $supervisorsOnly = false,
        ?int $excludeUserId = null
    ): void {
        $roles = $supervisorsOnly ? [Role::SUPERVISOR] : [Role::PETUGAS, Role::SUPERVISOR];

        $staffUsers = User::query()
            ->active()
            ->whereHas('role', fn (Builder $q) => $q->whereIn('slug', $roles))
            ->when($excludeUserId, fn (Builder $q) => $q->where('id', '!=', $excludeUserId))
            ->get();

        foreach ($staffUsers as $staffUser) {
            $this->notifyUser($staffUser, $type, $title, $message, $ticket, $actionUrl);
        }
    }
}
