<?php

namespace App\Services;

use App\Mail\SystemEventMail;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function notify(User $user, string $title, string $message, ?string $url = null): void
    {
        $user->notify(new SystemEventNotification($title, $message, $url));

        if (! empty($user->email)) {
            Mail::to($user->email)->queue(new SystemEventMail($title, $message, $url));
        }
    }
}
