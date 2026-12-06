<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registrations\ExcludeEventRegistrationRequest;
use App\Http\Requests\Registrations\UpdateEventAttendanceRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Registrations\EventAttendanceService;
use App\Services\Registrations\EventRegistrationCancellationService;
use Illuminate\Http\RedirectResponse;

class EventAdminRegistrationController extends Controller
{
    public function __construct(
        private readonly EventRegistrationCancellationService $cancellationService,
        private readonly EventAttendanceService $attendanceService,
    ) {}

    public function exclude(ExcludeEventRegistrationRequest $request, EventRegistration $registration): RedirectResponse
    {
        $eventId = $registration->event_id;
        $teamName = $registration->team?->name ?? '';

        $this->cancellationService->excludeByAdmin(
            $request->user(),
            $registration,
            (string) $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('events.show', $eventId)
            ->with('success', __('ecocity.messages.reg_excluded', ['team' => $teamName]));
    }

    public function updateAttendance(UpdateEventAttendanceRequest $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        $this->attendanceService->saveAttendance(
            $request->user(),
            $event,
            $registration,
            (array) $request->input('attended', []),
            $request
        );

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('ecocity.messages.attendance_saved'));
    }
}
