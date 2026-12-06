<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAdminService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AdminAuditLogger $auditLogger,
    ) {}

    public function block(User $admin, User $target, string $reason, ?Request $request = null): void
    {
        if ($admin->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'Нельзя заблокировать собственную учётную запись.',
            ]);
        }

        DB::transaction(function () use ($admin, $target, $reason, $request): void {
            $lockedTarget = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($lockedTarget->is_blocked) {
                throw ValidationException::withMessages([
                    'user' => 'Пользователь уже заблокирован.',
                ]);
            }

            if ($lockedTarget->isAdmin()) {
                $activeAdminsCount = User::where('role', UserRole::Admin->value)
                    ->where('is_blocked', false)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdminsCount <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'Нельзя заблокировать единственного активного администратора.',
                    ]);
                }
            }

            $trimmedReason = trim($reason);
            $lockedTarget->is_blocked = true;
            $lockedTarget->blocked_reason = $trimmedReason;
            $lockedTarget->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $lockedTarget->id)
                    ->delete();
            }

            $this->auditLogger->log(
                $admin->id,
                'user.blocked',
                User::class,
                $lockedTarget->id,
                ['is_blocked' => false],
                ['is_blocked' => true, 'blocked_reason' => $trimmedReason],
                $request,
            );

            $this->notificationService->notify(
                $lockedTarget,
                'Учётная запись заблокирована',
                "Доступ к платформе EcoCity ограничен администратором. Причина: {$trimmedReason}",
                null,
            );
        });
    }

    public function unblock(User $admin, User $target, ?Request $request = null): void
    {
        DB::transaction(function () use ($admin, $target, $request): void {
            $lockedTarget = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! $lockedTarget->is_blocked) {
                throw ValidationException::withMessages([
                    'user' => 'Учётная запись пользователя не заблокирована.',
                ]);
            }

            $oldReason = $lockedTarget->blocked_reason;
            $lockedTarget->is_blocked = false;
            $lockedTarget->blocked_reason = null;
            $lockedTarget->save();

            $this->auditLogger->log(
                $admin->id,
                'user.unblocked',
                User::class,
                $lockedTarget->id,
                ['is_blocked' => true, 'blocked_reason' => $oldReason],
                ['is_blocked' => false, 'blocked_reason' => null],
                $request,
            );

            $this->notificationService->notify(
                $lockedTarget,
                'Учётная запись разблокирована',
                'Доступ к платформе EcoCity восстановлен администратором.',
                '/profile',
            );
        });
    }

    public function exportCsv(?string $search, ?string $role, ?string $status, string $timezone = 'Asia/Almaty'): StreamedResponse
    {
        $query = User::with('activeMembership.team')->orderByDesc('created_at');

        if ($search !== null && trim($search) !== '') {
            $escaped = addcslashes(trim($search), '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%");
            });
        }

        if ($role !== null && $role !== '' && UserRole::tryFrom($role) !== null) {
            $query->where('role', $role);
        }

        if ($status === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($status === 'active') {
            $query->where('is_blocked', false);
        }

        $users = $query->get();
        $filename = 'ecocity_users_'.now()->format('Ymd_His').'.csv';
        $headers = ['ID', 'Имя', 'Email', 'Телефон', 'Роль', 'Команда', 'Статус', 'Причина блокировки', 'Дата регистрации'];

        return response()->streamDownload(function () use ($headers, $users, $timezone): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';');

            foreach ($users as $user) {
                $row = [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->formattedPhone(),
                    $user->role->label(),
                    $user->activeMembership?->team?->name ?? 'Без команды',
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    $user->blocked_reason ?? '',
                    $user->created_at?->timezone($timezone)->format('d.m.Y H:i') ?? '',
                ];
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}
