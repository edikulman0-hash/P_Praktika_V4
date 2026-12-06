<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\NotificationService;
use App\Services\SiteStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VolunteerApplicationReviewService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
        private readonly AdminAuditLogger $auditLogger,
    ) {}

    /**
     * Одобрение заявки волонтёра с созданием учётной записи и отправкой временного пароля.
     *
     * @return array{user: User, temporary_password: string}
     *
     * @throws ValidationException
     */
    public function approve(User $admin, VolunteerApplication $application, Request $request): array
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        $plainPassword = Str::password(10, true, true, false, false).'1a';

        $result = DB::transaction(function () use ($admin, $application, $plainPassword, $request): array {
            /** @var VolunteerApplication $lockedApp */
            $lockedApp = VolunteerApplication::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApp->status !== VolunteerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => __('ecocity.messages.application_already_reviewed', ['id' => $lockedApp->id]),
                ]);
            }

            $duplicateExists = User::where('email', $lockedApp->email)
                ->orWhere('phone', $lockedApp->phone)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'application' => 'Пользователь с таким email или номером телефона уже зарегистрирован в системе.',
                ]);
            }

            $user = new User([
                'name' => $lockedApp->full_name,
                'email' => $lockedApp->email,
                'phone' => $lockedApp->phone,
                'password' => Hash::make($plainPassword),
            ]);
            $user->role = UserRole::User;
            $user->is_blocked = false;
            $user->must_change_password = true;
            $user->email_verified_at = now();
            $user->save();

            $lockedApp->update([
                'status' => VolunteerApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'created_user_id' => $user->id,
            ]);

            $this->auditLogger->log($admin->id, 'application.approved', VolunteerApplication::class, $lockedApp->id, [
                'status' => VolunteerApplicationStatus::Pending->value,
            ], [
                'status' => VolunteerApplicationStatus::Approved->value,
                'created_user_id' => $user->id,
            ], $request);

            return [
                'user' => $user,
                'temporary_password' => $plainPassword,
            ];
        });

        $this->statsService->flush();

        /** @var User $createdUser */
        $createdUser = $result['user'];

        $this->notificationService->notify(
            $createdUser,
            'Заявка волонтёра одобрена',
            "Добро пожаловать в EcoCity! Ваша заявка одобрена. Для входа используйте email {$createdUser->email} и временный пароль: {$plainPassword}",
            '/login'
        );

        return $result;
    }

    /**
     * Отклонение заявки волонтёра с указанием причины.
     *
     * @throws ValidationException
     */
    public function reject(User $admin, VolunteerApplication $application, string $reason, Request $request): void
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        $cleanReason = trim($reason);

        $appData = DB::transaction(function () use ($admin, $application, $cleanReason, $request): array {
            /** @var VolunteerApplication $lockedApp */
            $lockedApp = VolunteerApplication::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApp->status !== VolunteerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => __('ecocity.messages.application_already_reviewed', ['id' => $lockedApp->id]),
                ]);
            }

            $lockedApp->update([
                'status' => VolunteerApplicationStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'reject_reason' => $cleanReason,
            ]);

            $this->auditLogger->log($admin->id, 'application.rejected', VolunteerApplication::class, $lockedApp->id, [
                'status' => VolunteerApplicationStatus::Pending->value,
            ], [
                'status' => VolunteerApplicationStatus::Rejected->value,
                'reject_reason' => $cleanReason,
            ], $request);

            return [
                'email' => $lockedApp->email,
                'name' => $lockedApp->full_name,
            ];
        });

        if (! empty($appData['email'])) {
            $body = "Здравствуйте, {$appData['name']}!\n\nВаша предварительная заявка волонтёра в EcoCity отклонена.\nПричина: {$cleanReason}";
            Mail::raw($body, function ($mail) use ($appData): void {
                $mail->to($appData['email'], $appData['name'])
                    ->subject('[EcoCity] Результат рассмотрения заявки волонтёра');
            });
        }
    }
}
