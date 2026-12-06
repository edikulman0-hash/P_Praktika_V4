<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TeamEventSyncService
{
    /**
     * Проверка и синхронизация регистраций команды при добавлении нового участника (раздел 8.4).
     *
     * @throws ValidationException
     */
    public function syncOnMemberAdded(Team $team, User $newUser, int $newMembersCount): void
    {
        $activeRegs = EventRegistration::with('event')
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($activeRegs as $reg) {
            $event = $reg->event;
            if (! $event) {
                continue;
            }

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationClosed) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.messages.team_locked_by_event', ['event' => $event->title]),
                ]);
            }

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationOpen) {
                /** @var Event $lockedEvent */
                $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
                $occupied = (int) EventRegistration::where('event_id', $lockedEvent->id)
                    ->where('status', RegistrationStatus::Confirmed->value)
                    ->sum('participants_count');
                $available = max(0, $lockedEvent->max_participants - $occupied);

                if ($available < 1) {
                    throw ValidationException::withMessages([
                        'team' => __('ecocity.messages.team_limit_exceeded_for_event', [
                            'event' => $lockedEvent->title,
                            'available' => $available,
                            'required' => 1,
                        ]),
                    ]);
                }
            }
        }

        foreach ($activeRegs as $reg) {
            if ($reg->event && $reg->event->status === EventStatus::RegistrationOpen) {
                $reg->update(['participants_count' => $newMembersCount]);
                EventRegistrationMember::firstOrCreate([
                    'event_registration_id' => $reg->id,
                    'user_id' => $newUser->id,
                ]);
            }
        }
    }

    /**
     * Проверка допустимости уменьшения состава команды (раздел 8.4).
     *
     * @throws ValidationException
     */
    public function assertCanRemoveMember(Team $team, int $currentMembersCount): void
    {
        $minSize = (int) config('ecocity.min_team_size', 2);
        $newCount = $currentMembersCount - 1;

        $confirmedRegs = EventRegistration::with('event')
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->lockForUpdate()
            ->get();

        foreach ($confirmedRegs as $reg) {
            $event = $reg->event;
            if (! $event) {
                continue;
            }

            if ($event->status === EventStatus::RegistrationClosed) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.messages.team_locked_by_event', ['event' => $event->title]),
                ]);
            }

            if ($event->status === EventStatus::RegistrationOpen && $newCount < $minSize) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.messages.team_min_size_blocked', [
                        'min' => $minSize,
                        'event' => $event->title,
                    ]),
                ]);
            }
        }
    }

    /**
     * Обновление численности, снимка и листа ожидания после выхода/исключения участника.
     *
     * @param  array<int, array{0: User, 1: string, 2: string, 3: string}>  $notifications
     */
    public function syncOnMemberRemoved(int $teamId, int $removedUserId, array &$notifications): void
    {
        $newCount = TeamMember::where('team_id', $teamId)->whereNull('left_at')->count();

        $activeRegs = EventRegistration::with('event')
            ->where('team_id', $teamId)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($activeRegs as $reg) {
            if ($reg->event && $reg->event->status === EventStatus::RegistrationOpen) {
                $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
                $reg->update(['participants_count' => max(1, $newCount)]);
                EventRegistrationMember::where('event_registration_id', $reg->id)
                    ->where('user_id', $removedUserId)
                    ->delete();

                if ($wasConfirmed) {
                    $this->promoteWaitlistIfPossible($reg->event_id, $notifications);
                }
            }
        }
    }

    /**
     * Отмена всех активных регистраций команды (при расформировании) и продвижение листа ожидания.
     *
     * @param  array<int, array{0: User, 1: string, 2: string, 3: string}>  $notifications
     */
    public function cancelTeamRegistrations(int $teamId, int $actorId, string $reason, array &$notifications): void
    {
        $now = now();

        $activeRegs = EventRegistration::with('event')
            ->where('team_id', $teamId)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($activeRegs as $reg) {
            if ($reg->event && in_array($reg->event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
                $eventId = $reg->event_id;
                $reg->update([
                    'status' => RegistrationStatus::CancelledByTeam->value,
                    'waitlist_position' => null,
                    'cancelled_by' => $actorId,
                    'cancelled_at' => $now,
                    'cancel_reason' => $reason,
                ]);

                if ($wasConfirmed) {
                    $this->promoteWaitlistIfPossible($eventId, $notifications);
                } else {
                    $this->compactWaitlistPositions($eventId);
                }
            }
        }
    }

    /**
     * @param  array<int, array{0: User, 1: string, 2: string, 3: string}>  $notifications
     */
    public function promoteWaitlistIfPossible(int $eventId, array &$notifications): void
    {
        /** @var Event|null $event */
        $event = Event::whereKey($eventId)->lockForUpdate()->first();
        if (! $event || $event->status !== EventStatus::RegistrationOpen) {
            return;
        }

        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        $waitlisted = EventRegistration::with('team.activeMembers.user')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlist_position')
            ->lockForUpdate()
            ->get();

        $occupied = (int) EventRegistration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('participants_count');

        foreach ($waitlisted as $candidate) {
            $team = $candidate->team;
            if (! $team || $team->isDisbanded()) {
                continue;
            }

            if ($candidate->participants_count < $minTeamSize) {
                continue;
            }

            if ($occupied + $candidate->participants_count > $event->max_participants) {
                continue;
            }

            $hasOverlap = EventRegistration::where('team_id', $team->id)
                ->where('event_id', '!=', $event->id)
                ->where('status', RegistrationStatus::Confirmed->value)
                ->whereHas('event', function ($q) use ($event): void {
                    $q->whereNotIn('status', [EventStatus::Cancelled->value])
                        ->where('starts_at', '<', $event->ends_at)
                        ->where('ends_at', '>', $event->starts_at);
                })
                ->exists();

            if ($hasOverlap) {
                continue;
            }

            $candidate->update([
                'status' => RegistrationStatus::Confirmed->value,
                'waitlist_position' => null,
                'confirmed_at' => now(),
            ]);
            $occupied += $candidate->participants_count;

            foreach ($team->activeMembers as $member) {
                if ($member->user) {
                    $notifications[] = [
                        $member->user,
                        'Регистрация команды подтверждена из листа ожидания',
                        "Команда «{$team->name}» переведена из листа ожидания в основной состав мероприятия «{$event->title}»!",
                        '/events/'.$event->id,
                    ];
                }
            }
        }

        $this->compactWaitlistPositions($event->id);
    }

    public function compactWaitlistPositions(int $eventId): void
    {
        $remaining = EventRegistration::where('event_id', $eventId)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlist_position')
            ->get();

        $pos = 1;
        foreach ($remaining as $item) {
            if ($item->waitlist_position !== $pos) {
                $item->update(['waitlist_position' => $pos]);
            }
            $pos++;
        }
    }
}
