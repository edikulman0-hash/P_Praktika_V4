<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function view(?User $user, Event $event): bool
    {
        if ($event->status === EventStatus::Draft) {
            return $user !== null && $user->isAdmin();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return ! in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() && $event->status === EventStatus::Draft;
    }

    public function changeStatus(User $user, Event $event): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return ! in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true);
    }
}
