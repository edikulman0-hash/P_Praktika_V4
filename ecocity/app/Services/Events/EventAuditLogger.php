<?php

namespace App\Services\Events;

use App\Models\AuditLog;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventAuditLogger
{
    public function log(?int $userId, string $action, int $eventId, ?array $old, ?array $new, ?Request $request): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => Event::class,
            'auditable_id' => $eventId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 512, '') : 'Artisan/Scheduler',
            'created_at' => now(),
        ]);
    }
}
