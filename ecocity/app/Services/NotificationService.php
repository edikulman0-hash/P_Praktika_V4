<?php

namespace App\Services;

use App\Mail\SystemEventMail;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function notify(User $user, string $title, string $message, ?string $url = null): void
    {
        $user->notify(new class($title, $message, $url) extends Notification
        {
            public function __construct(
                private readonly string $title,
                private readonly string $message,
                private readonly ?string $url,
            ) {}

            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toArray(object $notifiable): array
            {
                return [
                    'title' => $this->title,
                    'message' => $this->message,
                    'url' => $this->url,
                ];
            }
        });

        if (! empty($user->email)) {
            Mail::to($user->email)->queue(new SystemEventMail($title, $message, $url));
        }
    }
}
