<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\Registrations\CancelEventRegistrationRequest;
use App\Http\Requests\Registrations\StoreEventRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Registrations\EventRegistrationCancellationService;
use App\Services\Registrations\EventRegistrationService;
use Illuminate\Http\RedirectResponse;

class EventRegistrationController extends Controller
{
    public function __construct(
        private readonly EventRegistrationService $registrationService,
        private readonly EventRegistrationCancellationService $cancellationService,
    ) {}

    public function store(StoreEventRegistrationRequest $request, Event $event): RedirectResponse
    {
        $registration = $this->registrationService->register(
            $request->user(),
            $event,
            $request->boolean('confirm_waitlist'),
            $request
        );

        $teamName = $registration->team?->name ?? '';

        if ($registration->status === RegistrationStatus::Waitlisted) {
            return redirect()
                ->route('events.show', $event)
                ->with('success', "Команда «{$teamName}» добавлена в лист ожидания (позиция #{$registration->waitlist_position}).");
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('ecocity.messages.reg_confirmed', ['team' => $teamName]));
    }

    public function cancel(CancelEventRegistrationRequest $request, EventRegistration $registration): RedirectResponse
    {
        $eventId = $registration->event_id;

        $this->cancellationService->cancelByCaptain(
            $request->user(),
            $registration,
            $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('events.show', $eventId)
            ->with('success', __('ecocity.messages.reg_cancelled'));
    }
}
