<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\Teams\TeamAuditLogger;
use App\Services\Teams\TeamCaptainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamMembershipService
{
    public function __construct(
        private readonly TeamEventSyncService $eventSyncService,
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
        private readonly TeamCaptainService $captainService,
        private readonly TeamAuditLogger $auditLogger,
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

        $this->eventSyncService->syncOnMemberAdded($lockedTeam, $user, $currentCount + 1);

        $now = now();
        TeamMember::create([
            'team_id' => $lockedTeam->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => $now,
        ]);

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

            $this->auditLogger->log($user->id, 'team.member_left', Team::class, $lockedTeam->id, null, [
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

            $this->auditLogger->log($captain->id, 'team.member_kicked', Team::class, $lockedTeam->id, null, [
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
        $this->captainService->transferCaptain($captain, $team, $newCaptain, $request);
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
}
