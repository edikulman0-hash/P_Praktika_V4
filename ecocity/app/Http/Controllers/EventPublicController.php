<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventPublicController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $directions = ActivityDirection::orderBy('sort_order')->get();
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        $query = Event::with('direction')
            ->withSum(['registrations as confirmed_participants_sum' => function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            }], 'participants_count');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft->value);
        }

        if ($request->filled('direction')) {
            $dirParam = (string) $request->query('direction');
            if (ctype_digit($dirParam)) {
                $query->where('direction_id', (int) $dirParam);
            } else {
                $query->whereHas('direction', fn ($q) => $q->where('slug', $dirParam));
            }
        }

        if ($statusFilter = $request->string('status')->trim()->toString()) {
            $statusEnum = EventStatus::tryFrom($statusFilter);
            if ($statusEnum !== null && ($isAdmin || $statusEnum !== EventStatus::Draft)) {
                $query->where('status', $statusEnum->value);
            }
        }

        if ($dateFrom = $request->string('date_from')->trim()->toString()) {
            try {
                $fromUtc = Carbon::parse($dateFrom, $tz)->startOfDay()->utc();
                $query->where('starts_at', '>=', $fromUtc);
            } catch (\Throwable) {
            }
        }

        if ($dateTo = $request->string('date_to')->trim()->toString()) {
            try {
                $toUtc = Carbon::parse($dateTo, $tz)->endOfDay()->utc();
                $query->where('starts_at', '<=', $toUtc);
            } catch (\Throwable) {
            }
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('location', 'like', "%{$escaped}%");
            });
        }

        $occupiedSubquery = 'COALESCE((SELECT SUM(participants_count) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status = ?), 0)';

        if ($request->boolean('available')) {
            $query->whereRaw("(events.max_participants - {$occupiedSubquery}) > 0", [RegistrationStatus::Confirmed->value]);
        }

        $sort = $request->string('sort')->toString();
        if ($sort === 'spots') {
            $query->orderByRaw("(events.max_participants - {$occupiedSubquery}) DESC", [RegistrationStatus::Confirmed->value])
                ->orderBy('starts_at');
        } else {
            $nowUtc = now()->utc()->toDateTimeString();
            $query->orderByRaw('CASE WHEN starts_at >= ? THEN 0 ELSE 1 END ASC', [$nowUtc])
                ->orderByRaw('CASE WHEN starts_at >= ? THEN starts_at END ASC', [$nowUtc])
                ->orderByRaw('CASE WHEN starts_at < ? THEN starts_at END DESC', [$nowUtc]);
        }

        $events = $query->paginate(9)->withQueryString();

        $captainRegistrations = collect();
        if ($user && ! $isAdmin) {
            $captainMembership = $user->activeMembership()
                ->where('is_captain', true)
                ->first();

            if ($captainMembership && $events->isNotEmpty()) {
                $captainRegistrations = EventRegistration::where('team_id', $captainMembership->team_id)
                    ->whereIn('event_id', $events->pluck('id'))
                    ->orderByDesc('id')
                    ->get()
                    ->unique('event_id')
                    ->keyBy('event_id');
            }
        }

        $availableStatuses = $isAdmin
            ? EventStatus::cases()
            : array_values(array_filter(EventStatus::cases(), fn (EventStatus $s): bool => $s !== EventStatus::Draft));

        return view('events.index', [
            'events' => $events,
            'directions' => $directions,
            'availableStatuses' => $availableStatuses,
            'captainRegistrations' => $captainRegistrations,
            'timezone' => $tz,
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');

        if ($event->status === EventStatus::Draft && ! $isAdmin) {
            abort(404);
        }

        $event->load([
            'direction',
            'confirmedRegistrations.team',
            'statusHistories.changer',
        ])->loadCount('waitlistedRegistrations');

        $allRegistrations = collect();
        if ($isAdmin) {
            $allRegistrations = EventRegistration::with(['team', 'members.user', 'cancelledBy'])
                ->where('event_id', $event->id)
                ->orderByRaw("CASE status WHEN 'confirmed' THEN 1 WHEN 'waitlisted' THEN 2 ELSE 3 END")
                ->orderBy('waitlist_position')
                ->orderBy('id')
                ->get();
        }

        $userTeamMembership = null;
        $teamActiveRegistration = null;
        $userInSnapshot = false;
        $teamActiveMembersCount = 0;

        if ($user && ! $isAdmin) {
            $userTeamMembership = $user->activeMembership()->with('team.activeMembers')->first();

            if ($userTeamMembership && $userTeamMembership->team) {
                $teamActiveMembersCount = $userTeamMembership->team->activeMembers->count();

                $teamActiveRegistration = EventRegistration::where('event_id', $event->id)
                    ->where('team_id', $userTeamMembership->team_id)
                    ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
                    ->first();

                if ($teamActiveRegistration && $teamActiveRegistration->status === RegistrationStatus::Confirmed) {
                    $userInSnapshot = DB::table('event_registration_members')
                        ->where('event_registration_id', $teamActiveRegistration->id)
                        ->where('user_id', $user->id)
                        ->exists();
                }
            }
        }

        $now = now();
        $isRegistrationWindowActive = $event->status === EventStatus::RegistrationOpen
            && $event->registration_starts_at->lte($now)
            && $event->registration_ends_at->gte($now);

        $canEditAttendance = $isAdmin
            && $event->status === EventStatus::Completed
            && $event->ends_at->addDays(7)->gte($now);

        return view('events.show', [
            'event' => $event,
            'timezone' => $tz,
            'isAdmin' => $isAdmin,
            'allowedTransitions' => $event->status->allowedTransitions(),
            'allRegistrations' => $allRegistrations,
            'userTeamMembership' => $userTeamMembership,
            'teamActiveRegistration' => $teamActiveRegistration,
            'teamActiveMembersCount' => $teamActiveMembersCount,
            'userInSnapshot' => $userInSnapshot,
            'isRegistrationWindowActive' => $isRegistrationWindowActive,
            'canEditAttendance' => $canEditAttendance,
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }
}
