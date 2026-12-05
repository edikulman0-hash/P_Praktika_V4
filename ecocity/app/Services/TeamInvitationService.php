<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamInvitationService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * @return array{invitation: TeamInvitation, plain_token: string}
     */
    public function createInvitation(User $captain, Team $team, Request $request): array
    {
        if ($team->isDisbanded()) {
            abort(404);
        }

        $plainToken = Str::random(41);
        $ttlHours = (int) config('ecocity.invite_ttl_hours', 72);
        $maxUses = (int) config('ecocity.invite_max_uses', 5);

        $invitation = TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addHours($ttlHours),
            'max_uses' => $maxUses,
            'uses_count' => 0,
        ]);

        $this->logAudit($captain->id, 'team.invite_created', TeamInvitation::class, $invitation->id, null, [
            'team_id' => $team->id,
            'expires_at' => $invitation->expires_at->toIso8601String(),
            'max_uses' => $maxUses,
        ], $request);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    public function revokeInvitation(User $captain, TeamInvitation $invitation, Request $request): void
    {
        if ($invitation->revoked_at !== null) {
            return;
        }

        $invitation->update([
            'revoked_at' => now(),
        ]);

        $this->logAudit($captain->id, 'team.invite_revoked', TeamInvitation::class, $invitation->id, null, [
            'team_id' => $invitation->team_id,
        ], $request);
    }

    public function findValidByToken(string $plainToken): ?TeamInvitation
    {
        if (mb_strlen($plainToken) < 40) {
            return null;
        }

        $hash = hash('sha256', $plainToken);

        /** @var TeamInvitation|null $invitation */
        $invitation = TeamInvitation::with(['team.captain', 'team.activeMembers'])
            ->where('token_hash', $hash)
            ->first();

        if (! $invitation || ! $invitation->isValid()) {
            return null;
        }

        return $invitation;
    }

    /**
     * @throws ValidationException
     */
    public function acceptInvitation(User $user, string $plainToken, Request $request): Team
    {
        if ($user->isAdmin()) {
            abort(403);
        }

        if (mb_strlen($plainToken) < 40) {
            abort(404, __('ecocity.messages.invite_invalid'));
        }

        $hash = hash('sha256', $plainToken);
        $notifyData = null;

        $team = DB::transaction(function () use ($user, $hash, $request, &$notifyData): Team {
            /** @var TeamInvitation|null $lockedInvite */
            $lockedInvite = TeamInvitation::with('team.captain')
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $lockedInvite || ! $lockedInvite->isValid()) {
                abort(404, __('ecocity.messages.invite_invalid'));
            }

            /** @var Team $team */
            $team = $lockedInvite->team;

            $this->membershipService->addMemberToTeamLocked($team, $user);

            $lockedInvite->increment('uses_count');

            $this->logAudit($user->id, 'team.invite_accepted', TeamInvitation::class, $lockedInvite->id, null, [
                'team_id' => $team->id,
                'user_id' => $user->id,
            ], $request);

            if ($team->captain && $team->captain->id !== $user->id) {
                $notifyData = [
                    $team->captain,
                    'Новый участник по приглашению',
                    "Пользователь {$user->name} вступил в команду «{$team->name}» по пригласительной ссылке.",
                    '/teams/'.$team->id,
                ];
            }

            return $team;
        });

        if ($notifyData !== null) {
            $this->notificationService->notify(...$notifyData);
        }

        return $team;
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
