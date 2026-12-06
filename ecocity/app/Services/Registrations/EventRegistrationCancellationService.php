<?php

namespace App\Services\Registrations;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\TeamEventSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRegistrationCancellationService
{
    public function __construct(
        private readonly TeamEventSyncService $eventSyncService,
        private readonly NotificationService $notificationService,
        private readonly RegistrationAuditLogger $auditLogger,
    ) {}

    /**
     * Отмена регистрации капитаном команды (до закрытия регистрации).
     *
     * @throws ValidationException
     */
    public function cancelByCaptain(User $captain, EventRegistration $registration, ?string $reason, Request $request): void
    {
        if ($captain->isAdmin()) {
            abort(403);
        }

        $membership = $captain->activeMembership()
            ->where('is_captain', true)
            ->first();

        if (! $membership || $membership->team_id !== $registration->team_id) {
            abort(403);
        }

        $notifications = [];

        DB::transaction(function () use ($captain, $registration, $reason, $request, &$notifications): void {
            /** @var EventRegistration $lockedReg */
            $lockedReg = EventRegistration::with(['event', 'team'])
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReg->team?->captain_id !== $captain->id || ! $lockedReg->status->isActive()) {
                abort(403);
            }

            $event = $lockedReg->event;
            if (! $event || $event->status !== EventStatus::RegistrationOpen || $event->registration_ends_at->lt(now())) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.messages.reg_closed', ['event' => $event?->title ?? '']),
                ]);
            }

            $wasConfirmed = $lockedReg->status === RegistrationStatus::Confirmed;
            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : 'Отменено капитаном команды';

            $lockedReg->update([
                'status' => RegistrationStatus::CancelledByTeam->value,
                'waitlist_position' => null,
                'cancelled_by' => $captain->id,
                'cancelled_at' => now(),
                'cancel_reason' => $cleanReason,
            ]);

            if ($wasConfirmed) {
                $this->eventSyncService->promoteWaitlistIfPossible($event->id, $notifications);
            } else {
                $this->eventSyncService->compactWaitlistPositions($event->id);
            }

            $this->auditLogger->log($captain->id, 'registration.cancelled_by_team', $lockedReg->id, [
                'status' => $wasConfirmed ? RegistrationStatus::Confirmed->value : RegistrationStatus::Waitlisted->value,
            ], [
                'status' => RegistrationStatus::CancelledByTeam->value,
                'reason' => $cleanReason,
            ], $request);
        });

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }
    }

    /**
     * Исключение команды из мероприятия администратором (в статусах RegistrationOpen и RegistrationClosed).
     *
     * @throws ValidationException
     */
    public function excludeByAdmin(User $admin, EventRegistration $registration, string $reason, Request $request): void
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Причина исключения должна содержать не менее 10 символов.',
            ]);
        }

        $notifications = [];

        DB::transaction(function () use ($admin, $registration, $cleanReason, $request, &$notifications): void {
            /** @var EventRegistration $lockedReg */
            $lockedReg = EventRegistration::with(['event', 'team.activeMembers.user'])
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReg->status->isActive()) {
                throw ValidationException::withMessages([
                    'registration' => 'Эта регистрация уже не активна.',
                ]);
            }

            $event = $lockedReg->event;
            if (! $event || ! in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                throw ValidationException::withMessages([
                    'registration' => 'Исключить команду можно только до завершения или отмены мероприятия.',
                ]);
            }

            $wasConfirmed = $lockedReg->status === RegistrationStatus::Confirmed;

            $lockedReg->update([
                'status' => RegistrationStatus::ExcludedByAdmin->value,
                'waitlist_position' => null,
                'cancelled_by' => $admin->id,
                'cancelled_at' => now(),
                'cancel_reason' => $cleanReason,
            ]);

            foreach ($lockedReg->team?->activeMembers ?? [] as $member) {
                if ($member->user) {
                    $notifications[] = [
                        $member->user,
                        'Команда исключена из мероприятия',
                        "Команда «{$lockedReg->team->name}» исключена из мероприятия «{$event->title}» администратором. Причина: {$cleanReason}",
                        '/events/'.$event->id,
                    ];
                }
            }

            if ($wasConfirmed) {
                $this->eventSyncService->promoteWaitlistIfPossible($event->id, $notifications);
            } else {
                $this->eventSyncService->compactWaitlistPositions($event->id);
            }

            $this->auditLogger->log($admin->id, 'registration.excluded_by_admin', $lockedReg->id, [
                'status' => $wasConfirmed ? RegistrationStatus::Confirmed->value : RegistrationStatus::Waitlisted->value,
            ], [
                'status' => RegistrationStatus::ExcludedByAdmin->value,
                'reason' => $cleanReason,
            ], $request);
        });

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }
    }
}
