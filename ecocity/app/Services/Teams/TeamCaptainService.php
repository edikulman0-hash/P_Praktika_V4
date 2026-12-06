<?php

namespace App\Services\Teams;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamCaptainService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly TeamAuditLogger $auditLogger,
    ) {}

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

            $this->auditLogger->log($captain->id, 'team.captain_transferred', Team::class, $lockedTeam->id, [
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

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }
    }
}
