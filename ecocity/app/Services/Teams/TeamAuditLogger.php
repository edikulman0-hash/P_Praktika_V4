<?php

namespace App\Services\Teams;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TeamAuditLogger
{
    public function log(?int $userId, string $action, string $type, int $id, ?array $old, ?array $new, Request $request): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
            'created_at' => now(),
        ]);
    }
}
