<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventPublicController extends Controller
{
    public function index(Request $request): View
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        $query = Event::with('direction')
            ->withSum(['registrations as confirmed_participants_sum' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed)], 'participants_count');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft);
        }

        if ($request->filled('direction')) {
            $slug = (string) $request->query('direction');
            $query->whereHas('direction', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%');
            });
        }

        $events = $query->orderBy('starts_at')->paginate(9)->withQueryString();

        return view('events.index', [
            'events' => $events,
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        if ($event->status === EventStatus::Draft && ! $isAdmin) {
            abort(404);
        }

        $event->load([
            'direction',
            'confirmedRegistrations.team',
            'waitlistedRegistrations.team',
        ]);

        return view('events.show', [
            'event' => $event,
        ]);
    }
}
