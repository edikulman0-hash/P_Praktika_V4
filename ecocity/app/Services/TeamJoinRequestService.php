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

class TeamJoinRequestService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function send(User $user, Team $team, ?string $message, Request $request): TeamJoinRequest
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'message' => __('ecocity.messages.admin_cannot_join_team'),
            ]);
        }

        if ($team->isDisbanded()) {
            abort(404);
        }

        $notifyData = null;

        $joinRequest = DB::transaction(function () use ($user, $team, $message, $request, &$notifyData): TeamJoinRequest {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            /** @var Team $lockedTeam */
            $lockedTeam = Team::with('captain')->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $activeMembership = TeamMember::with('team')
                ->where('user_id', $lockedUser->id)
                ->whereNull('left_at')
                ->first();

            if ($activeMembership && $activeMembership->team) {
                throw ValidationException::withMessages([
                    'message' => __('ecocity.messages.already_in_team', ['team' => $activeMembership->team->name]),
                ]);
            }

            $maxSize = (int) config('ecocity.max_team_size', 10);
            $currentCount = TeamMember::where('team_id', $lockedTeam->id)->whereNull('left_at')->count();
            if ($currentCount >= $maxSize) {
                throw ValidationException::withMessages([
                    'message' => __('ecocity.messages.team_full', ['team' => $lockedTeam->name, 'max' => $maxSize]),
                ]);
            }

            $alreadyPending = TeamJoinRequest::where('team_id', $lockedTeam->id)
                ->where('user_id', $lockedUser->id)
                ->where('status', JoinRequestStatus::Pending->value)
                ->exists();

            if ($alreadyPending) {
                throw ValidationException::withMessages([
                    'message' => 'Вы уже отправили заявку в эту команду и она ожидает рассмотрения.',
                ]);
            }

            $cooldownHours = (int) config('ecocity.reapply_cooldown_hours', 24);
            $lastRejected = TeamJoinRequest::where('team_id', $lockedTeam->id)
                ->where('user_id', $lockedUser->id)
                ->where('status', JoinRequestStatus::Rejected->value)
                ->whereNotNull('reviewed_at')
                ->orderByDesc('reviewed_at')
                ->first();

            if ($lastRejected && $lastRejected->reviewed_at) {
                $unlockAt = $lastRejected->reviewed_at->addHours($cooldownHours);
                if ($unlockAt->isFuture()) {
                    $formatted = $unlockAt->timezone(config('ecocity.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i');

                    throw ValidationException::withMessages([
                        'message' => __('ecocity.messages.join_request_cooldown', [
                            'team' => $lockedTeam->name,
                            'datetime' => $formatted,
                        ]),
                    ]);
                }
            }

            $created = TeamJoinRequest::create([
                'team_id' => $lockedTeam->id,
                'user_id' => $lockedUser->id,
                'message' => $message !== null && trim($message) !== '' ? trim($message) : null,
                'status' => JoinRequestStatus::Pending,
            ]);

            $this->logAudit($lockedUser->id, 'team.join_request_sent', TeamJoinRequest::class, $created->id, null, [
                'team_id' => $lockedTeam->id,
            ], $request);

            if ($lockedTeam->captain) {
                $notifyData = [
                    $lockedTeam->captain,
                    'Новая заявка на вступление в команду',
                    "Пользователь {$lockedUser->name} подал заявку на вступление в команду «{$lockedTeam->name}».",
                    '/teams/'.$lockedTeam->id,
                ];
            }

            return $created;
        });

        if ($notifyData !== null) {
            $this->notificationService->notify(...$notifyData);
        }

        return $joinRequest;
    }

    /**
     * @throws ValidationException
     */
    public function approve(User $captain, TeamJoinRequest $joinRequest, Request $request): void
    {
        $notifyData = null;

        DB::transaction(function () use ($captain, $joinRequest, $request, &$notifyData): void {
            /** @var TeamJoinRequest $lockedReq */
            $lockedReq = TeamJoinRequest::with(['team', 'user'])
                ->whereKey($joinRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReq->status !== JoinRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'request' => 'Эта заявка уже была обработана.',
                ]);
            }

            $team = $lockedReq->team;
            $applicant = $lockedReq->user;

            $this->membershipService->addMemberToTeamLocked($team, $applicant);

            $lockedReq->update([
                'status' => JoinRequestStatus::Approved->value,
                'reviewed_by' => $captain->id,
                'reviewed_at' => now(),
            ]);

            $this->logAudit($captain->id, 'team.join_request_approved', TeamJoinRequest::class, $lockedReq->id, null, [
                'team_id' => $team->id,
                'user_id' => $applicant->id,
            ], $request);

            $notifyData = [
                $applicant,
                'Заявка в команду одобрена',
                "Ваша заявка на вступление в команду «{$team->name}» одобрена!",
                '/teams/'.$team->id,
            ];
        });

        if ($notifyData !== null) {
            $this->notificationService->notify(...$notifyData);
        }
    }

    /**
     * @throws ValidationException
     */
    public function reject(User $captain, TeamJoinRequest $joinRequest, ?string $reason, Request $request): void
    {
        $notifyData = null;

        DB::transaction(function () use ($captain, $joinRequest, $reason, $request, &$notifyData): void {
            /** @var TeamJoinRequest $lockedReq */
            $lockedReq = TeamJoinRequest::with(['team', 'user'])
                ->whereKey($joinRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReq->status !== JoinRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'request' => 'Эта заявка уже была обработана.',
                ]);
            }

            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
            $lockedReq->update([
                'status' => JoinRequestStatus::Rejected->value,
                'reviewed_by' => $captain->id,
                'reviewed_at' => now(),
                'reject_reason' => $cleanReason,
            ]);

            $this->logAudit($captain->id, 'team.join_request_rejected', TeamJoinRequest::class, $lockedReq->id, null, [
                'team_id' => $lockedReq->team_id,
                'user_id' => $lockedReq->user_id,
                'reason' => $cleanReason,
            ], $request);

            $msg = "Ваша заявка на вступление в команду «{$lockedReq->team->name}» отклонена.";
            if ($cleanReason) {
                $msg .= " Причина: {$cleanReason}";
            }

            $notifyData = [
                $lockedReq->user,
                'Заявка в команду отклонена',
                $msg,
                '/teams/'.$lockedReq->team_id,
            ];
        });

        if ($notifyData !== null) {
            $this->notificationService->notify(...$notifyData);
        }
    }

    /**
     * @throws ValidationException
     */
    public function withdraw(User $user, TeamJoinRequest $joinRequest, Request $request): void
    {
        DB::transaction(function () use ($user, $joinRequest, $request): void {
            /** @var TeamJoinRequest $lockedReq */
            $lockedReq = TeamJoinRequest::whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();

            if ($lockedReq->status !== JoinRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'request' => 'Нельзя отозвать уже рассмотренную заявку.',
                ]);
            }

            $lockedReq->update([
                'status' => JoinRequestStatus::Withdrawn->value,
                'reviewed_at' => now(),
            ]);

            $this->logAudit($user->id, 'team.join_request_withdrawn', TeamJoinRequest::class, $lockedReq->id, null, [
                'team_id' => $lockedReq->team_id,
            ], $request);
        });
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
