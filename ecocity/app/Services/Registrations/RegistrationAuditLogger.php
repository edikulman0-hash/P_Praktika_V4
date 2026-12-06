<?php

namespace App\Services\Registrations;

use App\Models\AuditLog;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RegistrationAuditLogger
{
    public function log(?int $userId, string $action, int $registrationId, ?array $old, ?array $new, ?Request $request): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => EventRegistration::class,
            'auditable_id' => $registrationId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 512, '') : 'System',
            'created_at' => now(),
        ]);
    }
}
