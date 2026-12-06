<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SiteStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserAdminService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
        private readonly AdminAuditLogger $auditLogger,
    ) {}

    /**
     * Блокировка пользователя с проверкой защиты от самоблокировки и блокировки последнего администратора.
     *
     * @throws ValidationException
     */
    public function block(User $admin, User $target, string $reason, Request $request): void
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        if ($admin->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'Нельзя заблокировать собственную учётную запись.',
            ]);
        }

        $cleanReason = trim($reason);
        $shouldNotify = false;

        DB::transaction(function () use ($admin, $target, $cleanReason, $request, &$shouldNotify): void {
            /** @var User $lockedTarget */
            $lockedTarget = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($lockedTarget->is_blocked) {
                return;
            }

            if ($lockedTarget->isAdmin()) {
                $activeAdminsCount = User::where('role', UserRole::Admin->value)
                    ->where('is_blocked', false)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdminsCount <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'Нельзя заблокировать единственного активного администратора в системе.',
                    ]);
                }
            }

            $lockedTarget->forceFill([
                'is_blocked' => true,
                'blocked_reason' => $cleanReason,
                'blocked_at' => now(),
            ])->save();

            DB::table('sessions')->where('user_id', $lockedTarget->id)->delete();

            $this->auditLogger->log($admin->id, 'user.blocked', User::class, $lockedTarget->id, [
                'is_blocked' => false,
            ], [
                'is_blocked' => true,
                'blocked_reason' => $cleanReason,
            ], $request);

            $shouldNotify = true;
        });

        if ($shouldNotify) {
            $this->statsService->flush();
            $this->notificationService->notify(
                $target->fresh(),
                'Учётная запись заблокирована',
                "Ваша учётная запись в EcoCity заблокирована администратором. Причина: {$cleanReason}"
            );
        }
    }

    /**
     * Разблокировка учётной записи пользователя.
     */
    public function unblock(User $admin, User $target, Request $request): void
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        $shouldNotify = false;

        DB::transaction(function () use ($admin, $target, $request, &$shouldNotify): void {
            /** @var User $lockedTarget */
            $lockedTarget = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! $lockedTarget->is_blocked) {
                return;
            }

            $oldReason = $lockedTarget->blocked_reason;

            $lockedTarget->forceFill([
                'is_blocked' => false,
                'blocked_reason' => null,
                'blocked_at' => null,
            ])->save();

            $this->auditLogger->log($admin->id, 'user.unblocked', User::class, $lockedTarget->id, [
                'is_blocked' => true,
                'blocked_reason' => $oldReason,
            ], [
                'is_blocked' => false,
            ], $request);

            $shouldNotify = true;
        });

        if ($shouldNotify) {
            $this->statsService->flush();
            $this->notificationService->notify(
                $target->fresh(),
                'Учётная запись разблокирована',
                'Доступ к вашей учётной записи EcoCity восстановлен администратором.',
                '/login'
            );
        }
    }
}
