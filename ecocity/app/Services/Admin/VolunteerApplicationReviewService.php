<?php

namespace App\Services\Admin;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\SystemEventMail;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\NotificationService;
use App\Services\TeamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VolunteerApplicationReviewService
{
    public function __construct(
        private readonly AdminAuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * @return array{application: VolunteerApplication, user: User, team_warning: ?string}
     *
     * @throws ValidationException
     */
    public function approve(VolunteerApplication $application, User $reviewer, ?Request $request = null): array
    {
        $teamWarning = null;
        $captainNotification = null;

        /** @var array{application: VolunteerApplication, user: User, temporary_password: string} $txResult */
        $txResult = DB::transaction(function () use ($application, $reviewer, $request, &$teamWarning, &$captainNotification): array {
            /** @var VolunteerApplication $lockedApp */
            $lockedApp = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($lockedApp->status !== VolunteerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => __('ecocity.messages.application_already_reviewed', ['id' => $lockedApp->id]),
                ]);
            }

            $oldStatus = $lockedApp->status->value;
            $temporaryPassword = $this->generateTemporaryPassword();

            /** @var User|null $user */
            $user = User::where('email', $lockedApp->email)
                ->orWhere('phone', $lockedApp->phone)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                $user = new User([
                    'name' => $lockedApp->full_name,
                    'email' => $lockedApp->email,
                    'phone' => $lockedApp->phone,
                    'password' => Hash::make($temporaryPassword),
                ]);
                $user->role = UserRole::User;
                $user->is_blocked = false;
                $user->must_change_password = true;
                $user->email_verified_at = now();
                $user->save();
            } else {
                $user->password = Hash::make($temporaryPassword);
                $user->must_change_password = true;
                $user->save();
            }

            if ($lockedApp->participation_format === ParticipationFormat::Team && $lockedApp->team_name !== null && trim($lockedApp->team_name) !== '') {
                $normalizedTeamName = TeamService::normalizeName($lockedApp->team_name);
                $maxTeamSize = (int) config('ecocity.max_team_size', 10);

                /** @var Team|null $team */
                $team = Team::with('captain')
                    ->withCount('activeMembers')
                    ->whereNull('disbanded_at')
                    ->where('normalized_name', $normalizedTeamName)
                    ->lockForUpdate()
                    ->first();

                if ($team === null) {
                    $teamWarning = "Учётная запись создана, но команда «{$lockedApp->team_name}» не найдена среди активных команд.";
                } elseif ((int) $team->active_members_count >= $maxTeamSize) {
                    $teamWarning = "Учётная запись создана, но в команде «{$team->name}» достигнут лимит участников ({$maxTeamSize}).";
                } else {
                    $alreadyMember = $team->activeMembers()->where('user_id', $user->id)->exists();
                    $alreadyPending = TeamJoinRequest::where('team_id', $team->id)
                        ->where('user_id', $user->id)
                        ->where('status', JoinRequestStatus::Pending->value)
                        ->exists();

                    if (! $alreadyMember && ! $alreadyPending) {
                        TeamJoinRequest::create([
                            'team_id' => $team->id,
                            'user_id' => $user->id,
                            'message' => 'Автоматическая заявка при одобрении анкеты волонтёра.',
                            'status' => JoinRequestStatus::Pending,
                        ]);

                        if ($team->captain !== null) {
                            $captainNotification = [
                                $team->captain,
                                'Новая заявка на вступление в команду',
                                "Волонтёр {$user->name} подал заявку на вступление в команду «{$team->name}».",
                                '/teams/'.$team->id,
                            ];
                        }
                    }
                }
            }

            $reviewedAt = now();
            $lockedApp->update([
                'status' => VolunteerApplicationStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $reviewedAt,
                'created_user_id' => $user->id,
            ]);

            $newValues = [
                'status' => VolunteerApplicationStatus::Approved->value,
                'created_user_id' => $user->id,
                'team_warning' => $teamWarning,
            ];

            $this->recordAudit($reviewer->id, 'volunteer_application.approved', $lockedApp->id, [
                'status' => $oldStatus,
            ], $newValues, $request);

            return [
                'application' => $lockedApp->fresh(),
                'user' => $user->fresh(),
                'temporary_password' => $temporaryPassword,
            ];
        });

        if ($captainNotification !== null) {
            $this->notificationService->notify(...$captainNotification);
        }

        $emailMessage = "Ваша заявка волонтёра в EcoCity одобрена.\n"
            ."Логин (email): {$txResult['user']->email}\n"
            ."Временный пароль: {$txResult['temporary_password']}\n"
            .'При первом входе в систему потребуется сменить пароль.';

        if ($teamWarning !== null) {
            $emailMessage .= "\nПримечание по команде: {$teamWarning}";
        }

        Mail::to($txResult['user']->email)->queue(
            new SystemEventMail(
                'Заявка волонтёра одобрена',
                $emailMessage,
                route('login')
            )
        );

        return [
            'application' => $txResult['application'],
            'user' => $txResult['user'],
            'team_warning' => $teamWarning,
        ];
    }

    /**
     * @throws ValidationException
     */
    public function reject(VolunteerApplication $application, User $reviewer, string $reason, ?Request $request = null): VolunteerApplication
    {
        $cleanReason = trim($reason);

        $updated = DB::transaction(function () use ($application, $reviewer, $cleanReason, $request): VolunteerApplication {
            /** @var VolunteerApplication $lockedApp */
            $lockedApp = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($lockedApp->status !== VolunteerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => __('ecocity.messages.application_already_reviewed', ['id' => $lockedApp->id]),
                ]);
            }

            $oldStatus = $lockedApp->status->value;
            $reviewedAt = now();

            $lockedApp->update([
                'status' => VolunteerApplicationStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $reviewedAt,
                'reject_reason' => $cleanReason,
            ]);

            $this->recordAudit($reviewer->id, 'volunteer_application.rejected', $lockedApp->id, [
                'status' => $oldStatus,
            ], [
                'status' => VolunteerApplicationStatus::Rejected->value,
                'reject_reason' => $cleanReason,
            ], $request);

            return $lockedApp->fresh();
        });

        Mail::to($updated->email)->queue(
            new SystemEventMail(
                'Заявка волонтёра отклонена',
                "К сожалению, ваша заявка волонтёра в EcoCity отклонена.\nПричина: {$cleanReason}",
                route('volunteer.show')
            )
        );

        return $updated;
    }

    private function generateTemporaryPassword(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $pool = $letters.$digits;

        $chars = [
            $letters[random_int(0, strlen($letters) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = 2; $i < 12; $i++) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    private function recordAudit(int $actorId, string $action, int $auditableId, ?array $old, ?array $new, ?Request $request): void
    {
        if ($request !== null) {
            $this->auditLogger->log(
                $actorId,
                $action,
                VolunteerApplication::class,
                $auditableId,
                $old,
                $new,
                $request
            );

            return;
        }

        AuditLog::create([
            'user_id' => $actorId,
            'action' => $action,
            'auditable_type' => VolunteerApplication::class,
            'auditable_id' => $auditableId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => null,
            'user_agent' => Str::limit('System/Service', 512, ''),
            'created_at' => now(),
        ]);
    }
}
