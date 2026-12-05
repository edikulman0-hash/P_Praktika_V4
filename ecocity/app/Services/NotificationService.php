<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function notify(User $recipient, string $title, string $message, ?string $url = null, bool $sendEmail = true): void
    {
        $recipient->notify(new SystemEventNotification($title, $message, $url));

        if ($sendEmail && $recipient->email) {
            $body = $message.($url ? "\n\nПерейти: ".url($url) : '');
            Mail::raw($body, function ($mail) use ($recipient, $title): void {
                $mail->to($recipient->email, $recipient->name)
                    ->subject('[EcoCity] '.$title);
            });
        }
    }
}
