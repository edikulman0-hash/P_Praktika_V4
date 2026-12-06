<?php

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SiteStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventStatusService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly SiteStatsService $statsService,
        private readonly EventAuditLogger $auditLogger,
    ) {}

    /**
     * @throws ValidationException
     */
    public function changeStatus(?User $actor, Event $event, EventStatus $targetStatus, ?string $reason, ?Request $request = null): Event
    {
        $notifications = [];

        $updated = DB::transaction(function () use ($actor, $event, $targetStatus, $reason, $request, &$notifications): Event {
            /** @var Event $locked */
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $currentStatus = $locked->status;

            $this->assertCanTransition($locked, $currentStatus, $targetStatus);

            $now = now();
            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            if ($targetStatus === EventStatus::Cancelled) {
                $this->handleCancellation($locked, $actor, $cleanReason, $now, $notifications);
            }

            if ($targetStatus === EventStatus::RegistrationClosed) {
                $this->expireWaitlist($locked, $notifications);
            }

            $locked->update([
                'status' => $targetStatus->value,
                'cancel_reason' => $targetStatus === EventStatus::Cancelled ? $cleanReason : $locked->cancel_reason,
                'version' => $locked->version + 1,
            ]);

            EventStatusHistory::create([
                'event_id' => $locked->id,
                'changed_by' => $actor?->id,
                'from_status' => $currentStatus->value,
                'to_status' => $targetStatus->value,
                'reason' => $cleanReason,
                'created_at' => $now,
            ]);

            $this->auditLogger->log($actor?->id, 'event.status_changed', $locked->id, [
                'status' => $currentStatus->value,
            ], [
                'status' => $targetStatus->value,
                'reason' => $cleanReason,
            ], $request);

            return $locked;
        });

        $this->statsService->flush();

        foreach ($notifications as [$recipient, $title, $message, $url]) {
            $this->notificationService->notify($recipient, $title, $message, $url);
        }

        return $updated;
    }

    /**
     * @throws ValidationException
     */
    private function assertCanTransition(Event $event, EventStatus $from, EventStatus $to): void
    {
        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => __('ecocity.messages.event_invalid_transition', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ]),
            ]);
        }

        $now = now();

        if ($from === EventStatus::Draft && $to === EventStatus::RegistrationOpen && $event->registration_ends_at->lte($now)) {
            throw ValidationException::withMessages([
                'status' => 'Нельзя открыть регистрацию: дата окончания регистрации уже прошла.',
            ]);
        }

        if ($from === EventStatus::RegistrationOpen && $to === EventStatus::Draft && $event->registrations()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Нельзя вернуть мероприятие в черновик, так как у него уже есть регистрации.',
            ]);
        }

        if ($from === EventStatus::RegistrationClosed && $to === EventStatus::RegistrationOpen) {
            if ($event->starts_at->lte($now) || $event->registration_ends_at->lte($now)) {
                throw ValidationException::withMessages([
                    'status' => 'Возобновить регистрацию можно только до начала мероприятия и после продления срока окончания регистрации.',
                ]);
            }
        }

        if ($to === EventStatus::Completed && $event->ends_at->gt($now)) {
            throw ValidationException::withMessages([
                'status' => __('ecocity.messages.event_complete_too_early'),
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function handleCancellation(Event $event, ?User $actor, ?string $cleanReason, Carbon $now, array &$notifications): void
    {
        if ($cleanReason === null || mb_strlen($cleanReason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Для отмены мероприятия необходимо указать причину (не менее 10 символов).',
            ]);
        }

        $activeRegs = EventRegistration::with('team.activeMembers.user')
            ->where('event_id', $event->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
            ->lockForUpdate()
            ->get();

        foreach ($activeRegs as $reg) {
            $reg->update([
                'status' => RegistrationStatus::CancelledByEvent->value,
                'waitlist_position' => null,
                'cancelled_by' => $actor?->id,
                'cancelled_at' => $now,
                'cancel_reason' => $cleanReason,
            ]);

            foreach ($reg->team?->activeMembers ?? [] as $member) {
                if ($member->user) {
                    $notifications[] = [
                        $member->user,
                        'Мероприятие отменено',
                        "Мероприятие «{$event->title}» отменено. Причина: {$cleanReason}",
                        '/events/'.$event->id,
                    ];
                }
            }
        }
    }

    private function expireWaitlist(Event $event, array &$notifications): void
    {
        $waitlistedRegs = EventRegistration::with('team.captain')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->lockForUpdate()
            ->get();

        foreach ($waitlistedRegs as $wReg) {
            $wReg->update([
                'status' => RegistrationStatus::WaitlistExpired->value,
                'waitlist_position' => null,
            ]);

            if ($wReg->team?->captain) {
                $notifications[] = [
                    $wReg->team->captain,
                    'Лист ожидания истёк',
                    "Регистрация на мероприятие «{$event->title}» закрыта; заявка команды «{$wReg->team->name}» в листе ожидания не была подтверждена.",
                    '/events/'.$event->id,
                ];
            }
        }
    }
}
