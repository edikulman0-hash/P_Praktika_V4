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

class TeamService
{
    public function __construct(
        private readonly TeamEventSyncService $eventSyncService,
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
    ) {}

    public static function normalizeName(string $name): string
    {
        $collapsed = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return mb_strtolower($collapsed);
    }

    public static function cleanDisplayName(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    }

    /**
     * @throws ValidationException
     */
    public function createTeam(User $creator, array $data, Request $request): Team
    {
        if ($creator->isAdmin()) {
            throw ValidationException::withMessages([
                'name' => __('ecocity.messages.admin_cannot_join_team'),
            ]);
        }

        $displayName = self::cleanDisplayName((string) $data['name']);
        $normalized = self::normalizeName($displayName);

        $team = DB::transaction(function () use ($creator, $displayName, $normalized, $data, $request): Team {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($creator->id)->lockForUpdate()->firstOrFail();

            $activeMembership = TeamMember::with('team')
                ->where('user_id', $lockedUser->id)
                ->whereNull('left_at')
                ->first();

            if ($activeMembership && $activeMembership->team) {
                throw ValidationException::withMessages([
                    'name' => __('ecocity.messages.already_in_team', ['team' => $activeMembership->team->name]),
                ]);
            }

            $exists = Team::whereNull('disbanded_at')
                ->where('normalized_name', $normalized)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'name' => __('ecocity.messages.team_name_taken'),
                ]);
            }

            $now = now();
            $team = Team::create([
                'name' => $displayName,
                'normalized_name' => $normalized,
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'captain_id' => $lockedUser->id,
            ]);

            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $lockedUser->id,
                'is_captain' => true,
                'joined_at' => $now,
            ]);

            TeamJoinRequest::where('user_id', $lockedUser->id)
                ->where('status', JoinRequestStatus::Pending->value)
                ->update([
                    'status' => JoinRequestStatus::Cancelled->value,
                    'reviewed_at' => $now,
                ]);

            $this->logAudit($lockedUser->id, 'team.created', Team::class, $team->id, null, [
                'name' => $team->name,
            ], $request);

            return $team;
        });

        $this->statsService->flush();

        return $team;
    }

    /**
     * @throws ValidationException
     */
    public function updateTeam(User $actor, Team $team, array $data, Request $request): Team
    {
        $displayName = self::cleanDisplayName((string) $data['name']);
        $normalized = self::normalizeName($displayName);

        return DB::transaction(function () use ($actor, $team, $displayName, $normalized, $data, $request): Team {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            $duplicate = Team::whereNull('disbanded_at')
                ->where('normalized_name', $normalized)
                ->where('id', '!=', $lockedTeam->id)
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => __('ecocity.messages.team_name_taken'),
                ]);
            }

            $old = [
                'name' => $lockedTeam->name,
                'description' => $lockedTeam->description,
            ];

            $lockedTeam->update([
                'name' => $displayName,
                'normalized_name' => $normalized,
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
            ]);

            $this->logAudit($actor->id, 'team.updated', Team::class, $lockedTeam->id, $old, [
                'name' => $lockedTeam->name,
                'description' => $lockedTeam->description,
            ], $request);

            return $lockedTeam;
        });
    }

    public function disbandTeam(User $actor, Team $team, Request $request): void
    {
        $notifications = [];

        DB::transaction(function () use ($actor, $team, $request, &$notifications): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->isDisbanded()) {
                return;
            }

            $now = now();

            $activeMembers = TeamMember::with('user')
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->get();

            foreach ($activeMembers as $member) {
                $member->update([
                    'is_captain' => false,
                    'left_at' => $now,
                    'leave_reason' => 'Команда расформирована',
                ]);

                if ($member->user && $member->user->id !== $actor->id) {
                    $notifications[] = [
                        $member->user,
                        'Команда расформирована',
                        "Команда «{$lockedTeam->name}» была расформирована капитаном.",
                        '/teams',
                    ];
                }
            }

            $this->eventSyncService->cancelTeamRegistrations(
                $lockedTeam->id,
                $actor->id,
                'Команда расформирована',
                $notifications
            );

            $lockedTeam->invitations()->whereNull('revoked_at')->update(['revoked_at' => $now]);
            $lockedTeam->joinRequests()
                ->where('status', JoinRequestStatus::Pending->value)
                ->update([
                    'status' => JoinRequestStatus::Cancelled->value,
                    'reviewed_at' => $now,
                ]);

            $lockedTeam->update(['disbanded_at' => $now]);

            $this->logAudit($actor->id, 'team.disbanded', Team::class, $lockedTeam->id, null, [
                'name' => $lockedTeam->name,
            ], $request);
        });

        $this->statsService->flush();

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
