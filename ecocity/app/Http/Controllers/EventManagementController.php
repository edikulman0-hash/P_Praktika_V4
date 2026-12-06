<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\ChangeEventStatusRequest;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Services\Events\EventMutationService;
use App\Services\Events\EventStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventManagementController extends Controller
{
    public function __construct(
        private readonly EventMutationService $mutationService,
        private readonly EventStatusService $statusService,
    ) {}

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create', [
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = $this->mutationService->create(
            $request->user(),
            $request->payload(),
            $request->file('image'),
            $request
        );

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('ecocity.messages.event_created', ['title' => $event->title]));
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        return view('events.edit', [
            'event' => $event,
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'timezone' => $tz,
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
            'isClosed' => $event->status === EventStatus::RegistrationClosed,
            'startsAtLocal' => $event->starts_at->timezone($tz)->format('Y-m-d\TH:i'),
            'endsAtLocal' => $event->ends_at->timezone($tz)->format('Y-m-d\TH:i'),
            'regStartsAtLocal' => $event->registration_starts_at->timezone($tz)->format('Y-m-d\TH:i'),
            'regEndsAtLocal' => $event->registration_ends_at->timezone($tz)->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $updated = $this->mutationService->update(
            $request->user(),
            $event,
            $request->payload(),
            (int) $request->validated('version'),
            $request->file('image'),
            $request->boolean('remove_image'),
            $request
        );

        return redirect()
            ->route('events.show', $updated)
            ->with('success', __('ecocity.messages.event_updated', ['title' => $updated->title]));
    }

    public function changeStatus(ChangeEventStatusRequest $request, Event $event): RedirectResponse
    {
        $updated = $this->statusService->changeStatus(
            $request->user(),
            $event,
            $request->enum('status', EventStatus::class),
            $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('events.show', $updated)
            ->with('success', __('ecocity.messages.event_status_changed', ['status' => $updated->status->label()]));
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $this->mutationService->deleteDraft($request->user(), $event, $request);

        return redirect()
            ->route('events.index')
            ->with('success', 'Черновик мероприятия удалён.');
    }
}
