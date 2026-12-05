<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamMembershipService
{
    public function __construct(
        private readonly TeamEventSyncService $eventSyncService,
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
    ) {}

    /**
     * Добавление участника в команду внутри активной транзакции (одобрение заявки или приглашение).
     *
     * @throws ValidationException
     */
    public function addMemberToTeamLocked(Team $team, User $user): void
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'team' => __('ecocity.messages.admin_cannot_join_team'),
            ]);
        }

        /** @var Team $lockedTeam */
        $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

        if ($lockedTeam->isDisbanded()) {
            abort(404);
        }

        $existingMembership = TeamMember::with('team')
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->lockForUpdate()
            ->first();

        if ($existingMembership && $existingMembership->team) {
            throw ValidationException::withMessages([
                'team' => __('ecocity.messages.already_in_team', ['team' => $existingMembership->team->name]),
            ]);
        }

        $maxSize = (int) config('ecocity.max_team_size', 10);
        $currentCount = TeamMember::where('team_id', $lockedTeam->id)
            ->whereNull('left_at')
            ->lockForUpdate()
            ->count();

        if ($currentCount >= $maxSize) {
            throw ValidationException::withMessages([
                'team' => __('ecocity.messages.team_full', ['team' => $lockedTeam->name, 'max' => $maxSize]),
            ]);
        }

        $newCount = $currentCount + 1;
        $this->eventSyncService->syncOnMemberAdded($lockedTeam, $user, $newCount);

        $now = now();

        TeamMember::create([
            'team_id' => $lockedTeam->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => $now,
        ]);

        // Все остальные активные заявки пользователя в другие команды аннулируются (раздел 6.4)
        TeamJoinRequest::where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->update([
                'status' => JoinRequestStatus::Cancelled->value,
                'reviewed_at' => $now,
            ]);
    }

    /**
     * Выход участника из команды. Возвращает true, если команда была расформирована (вышел последний участник).
     *
     * @throws ValidationException
     */
    public function leaveTeam(User $user, Team $team, Request $request): bool
    {
        $notifications = [];
        $disbanded = false;

        DB::transaction(function () use ($user, $team, $request, &$notifications, &$disbanded): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::with('captain')->whereKey($team->id)->lockForUpdate()->firstOrFail();

            /** @var TeamMember|null $membership */
            $membership = TeamMember::where('team_id', $lockedTeam->id)
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                abort(403);
            }

            $activeMembersCount = TeamMember::where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->count();

            if ($membership->is_captain && $activeMembersCount > 1) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.messages.captain_cannot_leave'),
                ]);
            }

            $this->eventSyncService->assertCanRemoveMember($lockedTeam, $activeMembersCount);

            $now = now();

            if ($activeMembersCount === 1) {
                $membership->update([
                    'is_captain' => false,
                    'left_at' => $now,
                    'leave_reason' => 'Команда расформирована',
                ]);

                $this->eventSyncService->cancelTeamRegistrations($lockedTeam->id, $user->id, 'Команда расформирована', $notifications);
                $lockedTeam->update(['disbanded_at' => $now]);
                $lockedTeam->invitations()->whereNull('revoked_at')->update(['revoked_at' => $now]);
                $lockedTeam->joinRequests()
                    ->where('status', JoinRequestStatus::Pending->value)
                    ->update(['status' => JoinRequestStatus::Cancelled->value, 'reviewed_at' => $now]);
                $disbanded = true;
            } else {
                $membership->update([
                    'is_captain' => false,
                    'left_at' => $now,
                    'leave_reason' => 'Вышел сам',
                ]);

                $this->eventSyncService->syncOnMemberRemoved($lockedTeam->id, $user->id, $notifications);

                if ($lockedTeam->captain && $lockedTeam->captain->id !== $user->id) {
                    $notifications[] = [
                        $lockedTeam->captain,
                        'Участник покинул команду',
                        "Участник {$user->name} покинул команду «{$lockedTeam->name}».",
                        '/teams/'.$lockedTeam->id,
                    ];
                }
            }

            $this->logAudit($user->id, 'team.member_left', Team::class, $lockedTeam->id, null, [
                'user_id' => $user->id,
                'disbanded' => $disbanded,
            ], $request);
        });

        if ($disbanded) {
            $this->statsService->flush();
        }

        $this->dispatchNotifications($notifications);

        return $disbanded;
    }

    /**
     * @throws ValidationException
     */
    public function kickMember(User $captain, Team $team, User $targetUser, Request $request): void
    {
        if ($captain->id === $targetUser->id) {
            throw ValidationException::withMessages([
                'team' => __('ecocity.messages.captain_cannot_leave'),
            ]);
        }

        $notifications = [];

        DB::transaction(function () use ($captain, $team, $targetUser, $request, &$notifications): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            /** @var TeamMember|null $membership */
            $membership = TeamMember::where('team_id', $lockedTeam->id)
                ->where('user_id', $targetUser->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                abort(404);
            }

            $activeMembersCount = TeamMember::where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->count();

            $this->eventSyncService->assertCanRemoveMember($lockedTeam, $activeMembersCount);

            $membership->update([
                'is_captain' => false,
                'left_at' => now(),
                'leave_reason' => 'Исключён капитаном',
            ]);

            $this->eventSyncService->syncOnMemberRemoved($lockedTeam->id, $targetUser->id, $notifications);

            $this->logAudit($captain->id, 'team.member_kicked', Team::class, $lockedTeam->id, null, [
                'target_user_id' => $targetUser->id,
            ], $request);

            $notifications[] = [
                $targetUser,
                'Вы исключены из команды',
                "Капитан исключил вас из команды «{$lockedTeam->name}».",
                '/teams',
            ];
        });

        $this->dispatchNotifications($notifications);
    }

    /**
     * @throws ValidationException
     */
    public function transferCaptain(User $captain, Team $team, User $newCaptain, Request $request): void
    {
        if ($captain->id === $newCaptain->id) {
            return;
        }

        $notifications = [];

        DB::transaction(function () use ($captain, $team, $newCaptain, $request, &$notifications): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            $currentCaptainMembership = TeamMember::where('team_id', $lockedTeam->id)
                ->where('user_id', $captain->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->firstOrFail();

            $newCaptainMembership = TeamMember::where('team_id', $lockedTeam->id)
                ->where('user_id', $newCaptain->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if (! $newCaptainMembership) {
                throw ValidationException::withMessages([
                    'new_captain_id' => 'Выбранный пользователь не является активным участником команды.',
                ]);
            }

            $currentCaptainMembership->update(['is_captain' => false]);
            $newCaptainMembership->update(['is_captain' => true]);
            $lockedTeam->update(['captain_id' => $newCaptain->id]);

            $this->logAudit($captain->id, 'team.captain_transferred', Team::class, $lockedTeam->id, [
                'captain_id' => $captain->id,
            ], [
                'captain_id' => $newCaptain->id,
            ], $request);

            $activeMembers = TeamMember::with('user')
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->get();

            foreach ($activeMembers as $member) {
                if (! $member->user) {
                    continue;
                }

                $notifications[] = [
                    $member->user,
                    'Права капитана команды переданы',
                    "Новым капитаном команды «{$lockedTeam->name}» назначен(а) {$newCaptain->name}.",
                    '/teams/'.$lockedTeam->id,
                ];
            }
        });

        $this->dispatchNotifications($notifications);
    }

    /**
     * @param  array<int, array{0: User, 1: string, 2: string, 3: string}>  $notifications
     */
    private function dispatchNotifications(array $notifications): void
    {
        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }
    }

    private function logAudit(?int $userId, string $action, string $type, int $id, ?array $old, ?array $new, Request $request): void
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
