<?php

namespace App\Services\Registrations;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRegistrationService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly RegistrationAuditLogger $auditLogger,
    ) {}

    /**
     * Атомарная регистрация команды на мероприятие или постановка в лист ожидания (раздел 8.2–8.3).
     *
     * @throws ValidationException
     */
    public function register(User $captain, Event $event, bool $confirmWaitlist, Request $request): EventRegistration
    {
        if ($captain->isAdmin()) {
            abort(403);
        }

        $membership = $captain->activeMembership()
            ->where('is_captain', true)
            ->with('team')
            ->first();

        if (! $membership || ! $membership->team || $membership->team->isDisbanded()) {
            abort(403);
        }

        $team = $membership->team;
        $notifications = [];

        $registration = DB::transaction(function () use ($captain, $event, $team, $confirmWaitlist, $request, &$notifications): EventRegistration {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status === EventStatus::Draft) {
                abort(404);
            }

            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->isDisbanded() || $lockedTeam->captain_id !== $captain->id) {
                abort(403);
            }

            $now = now();
            $tz = config('ecocity.display_timezone', 'Asia/Almaty');

            if ($lockedEvent->status !== EventStatus::RegistrationOpen || $lockedEvent->registration_ends_at->lt($now)) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_closed', ['event' => $lockedEvent->title]),
                ]);
            }

            if ($lockedEvent->registration_starts_at->gt($now)) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_not_started', [
                        'event' => $lockedEvent->title,
                        'datetime' => $lockedEvent->registration_starts_at->timezone($tz)->format('d.m.Y H:i'),
                    ]),
                ]);
            }

            $alreadyActive = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('team_id', $lockedTeam->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                ->lockForUpdate()
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_already_exists', ['team' => $lockedTeam->name]),
                ]);
            }

            $activeMembers = TeamMember::with('user')
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->get();

            $membersCount = $activeMembers->count();
            $minTeamSize = (int) config('ecocity.min_team_size', 2);

            if ($membersCount < $minTeamSize) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_team_too_small', ['min' => $minTeamSize]),
                ]);
            }

            $conflictingReg = EventRegistration::with('event')
                ->where('team_id', $lockedTeam->id)
                ->where('event_id', '!=', $lockedEvent->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                ->whereHas('event', function ($q) use ($lockedEvent): void {
                    $q->whereNotIn('status', [EventStatus::Cancelled->value])
                        ->where('starts_at', '<', $lockedEvent->ends_at)
                        ->where('ends_at', '>', $lockedEvent->starts_at);
                })
                ->first();

            if ($conflictingReg && $conflictingReg->event) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_time_conflict', [
                        'team' => $lockedTeam->name,
                        'event' => $conflictingReg->event->title,
                    ]),
                ]);
            }

            $occupied = (int) EventRegistration::where('event_id', $lockedEvent->id)
                ->where('status', RegistrationStatus::Confirmed->value)
                ->lockForUpdate()
                ->sum('participants_count');

            $available = max(0, $lockedEvent->max_participants - $occupied);
            $hasWaitlist = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('status', RegistrationStatus::Waitlisted->value)
                ->exists();

            $fitsImmediately = ! $hasWaitlist && $available >= $membersCount;

            if (! $fitsImmediately && ! $confirmWaitlist) {
                throw ValidationException::withMessages([
                    'waitlist_required' => __('ecocity.messages.reg_waitlisted', [
                        'required' => $membersCount,
                        'available' => $available,
                    ]),
                ]);
            }

            if ($fitsImmediately) {
                $reg = EventRegistration::create([
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'registered_by' => $captain->id,
                    'status' => RegistrationStatus::Confirmed,
                    'participants_count' => $membersCount,
                    'confirmed_at' => $now,
                ]);
            } else {
                $maxPos = (int) EventRegistration::where('event_id', $lockedEvent->id)
                    ->where('status', RegistrationStatus::Waitlisted->value)
                    ->max('waitlist_position');

                $reg = EventRegistration::create([
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'registered_by' => $captain->id,
                    'status' => RegistrationStatus::Waitlisted,
                    'participants_count' => $membersCount,
                    'waitlist_position' => $maxPos + 1,
                ]);
            }

            foreach ($activeMembers as $member) {
                EventRegistrationMember::create([
                    'event_registration_id' => $reg->id,
                    'user_id' => $member->user_id,
                ]);

                if ($member->user && $reg->status === RegistrationStatus::Confirmed) {
                    $notifications[] = [
                        $member->user,
                        'Регистрация команды подтверждена',
                        "Команда «{$lockedTeam->name}» зарегистрирована на мероприятие «{$lockedEvent->title}».",
                        '/events/'.$lockedEvent->id,
                    ];
                }
            }

            if ($reg->status === RegistrationStatus::Waitlisted) {
                $notifications[] = [
                    $captain,
                    'Команда добавлена в лист ожидания',
                    "Команда «{$lockedTeam->name}» добавлена в лист ожидания (позиция #{$reg->waitlist_position}) на мероприятие «{$lockedEvent->title}».",
                    '/events/'.$lockedEvent->id,
                ];
            }

            $this->auditLogger->log($captain->id, 'registration.created', $reg->id, null, [
                'event_id' => $lockedEvent->id,
                'team_id' => $lockedTeam->id,
                'status' => $reg->status->value,
                'participants_count' => $membersCount,
                'waitlist_position' => $reg->waitlist_position,
            ], $request);

            return $reg;
        });

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }

        return $registration;
    }
}
