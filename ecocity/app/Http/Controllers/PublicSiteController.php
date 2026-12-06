<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Services\SiteStatsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function __construct(private readonly SiteStatsService $statsService) {}

    public function home(Request $request): View
    {
        $openEvents = Event::with('direction')
            ->withSum(['registrations as confirmed_participants_sum' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed)], 'participants_count')
            ->where('status', EventStatus::RegistrationOpen)
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $upcomingEvents = $openEvents;

        if ($openEvents->count() < 3) {
            $needed = 3 - $openEvents->count();
            $closedFutureEvents = Event::with('direction')
                ->withSum(['registrations as confirmed_participants_sum' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed)], 'participants_count')
                ->where('status', EventStatus::RegistrationClosed)
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->limit($needed)
                ->get();

            $upcomingEvents = $openEvents->concat($closedFutureEvents);
        }

        $activeTeam = null;
        $nextTeamEvent = null;
        $user = $request->user();

        if ($user && ! $user->isAdmin()) {
            $activeTeam = $user->activeMembership?->team;
            if ($activeTeam) {
                $nextTeamEvent = Event::whereIn('status', [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed])
                    ->where('starts_at', '>', now())
                    ->whereHas('registrations', fn ($q) => $q
                        ->where('team_id', $activeTeam->id)
                        ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Waitlisted]))
                    ->orderBy('starts_at')
                    ->first();
            }
        }

        return view('home', [
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'upcomingEvents' => $upcomingEvents,
            'stats' => $this->statsService->getStats(),
            'activeTeam' => $activeTeam,
            'nextTeamEvent' => $nextTeamEvent,
        ]);
    }

    public function about(): View
    {
        $directions = ActivityDirection::withCount([
            'events as published_events_count' => fn ($q) => $q->where('status', '!=', EventStatus::Draft),
        ])->orderBy('sort_order')->get();

        return view('about', [
            'directions' => $directions,
            'stats' => $this->statsService->getStats(),
        ]);
    }

    public function sitemap(): Response
    {
        $events = Event::where('status', '!=', EventStatus::Draft)
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $xml = view('sitemap', [
            'events' => $events,
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
