<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Requests\Team\TransferCaptainRequest;
use App\Http\Requests\Team\UpdateTeamRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamService $teamService,
        private readonly TeamMembershipService $membershipService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Team::class);

        $isAdmin = $request->user()->isAdmin();
        $maxSize = (int) config('ecocity.max_team_size', 10);

        $query = Team::with('captain')
            ->withCount([
                'activeMembers as active_members_count',
                'registrations as confirmed_events_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed),
            ]);

        if (! $isAdmin || ! $request->boolean('include_disbanded')) {
            $query->whereNull('disbanded_at');
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($request->boolean('has_slots')) {
            $query->whereNull('disbanded_at')
                ->has('activeMembers', '<', $maxSize);
        }

        $sort = (string) $request->query('sort', 'name');
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'members') {
            $query->orderBy('active_members_count', $dir)->orderBy('name');
        } else {
            $query->orderBy('name', $dir);
        }

        $teams = $query->paginate(12)->withQueryString();

        return view('teams.index', [
            'teams' => $teams,
            'maxTeamSize' => $maxSize,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Team::class);

        return view('teams.create');
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $team = $this->teamService->createTeam($request->user(), $request->validated(), $request);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.team_created', ['name' => $team->name]));
    }

    public function show(Request $request, Team $team): View
    {
        Gate::authorize('view', $team);

        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $isCaptain = ! $team->isDisbanded() && $team->captain_id === $user->id;

        $team->load([
            'captain',
            'activeMembers.user',
            'registrations' => function ($q) use ($isAdmin): void {
                if (! $isAdmin) {
                    $q->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Waitlisted]);
                }
                $q->with('event.direction')->orderByDesc('created_at');
            },
        ]);

        $pendingRequests = collect();
        $invitations = collect();
        $memberHistory = collect();
        $userPendingRequest = null;

        if ($isCaptain) {
            $pendingRequests = $team->joinRequests()
                ->with('user')
                ->where('status', JoinRequestStatus::Pending)
                ->orderBy('created_at')
                ->get();

            $invitations = $team->invitations()
                ->orderByDesc('created_at')
                ->get();
        } elseif (! $isAdmin && ! $team->isDisbanded()) {
            $userPendingRequest = $team->joinRequests()
                ->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending)
                ->first();
        }

        if ($isAdmin) {
            $memberHistory = $team->members()
                ->with('user')
                ->orderByDesc('joined_at')
                ->get();
        }

        return view('teams.show', [
            'team' => $team,
            'isCaptain' => $isCaptain,
            'isAdmin' => $isAdmin,
            'pendingRequests' => $pendingRequests,
            'invitations' => $invitations,
            'memberHistory' => $memberHistory,
            'userPendingRequest' => $userPendingRequest,
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.edit', [
            'team' => $team,
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $this->teamService->updateTeam($request->user(), $team, $request->validated(), $request);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.team_updated'));
    }

    public function disband(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('disband', $team);

        $name = $team->name;
        $this->teamService->disbandTeam($request->user(), $team, $request);

        return redirect()
            ->route('teams.index')
            ->with('success', __('ecocity.messages.team_disbanded', ['name' => $name]));
    }

    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        $teamName = $team->name;
        $disbanded = $this->membershipService->leaveTeam($request->user(), $team, $request);

        if ($disbanded) {
            return redirect()
                ->route('teams.index')
                ->with('success', __('ecocity.messages.team_disbanded', ['name' => $teamName]));
        }

        return redirect()
            ->route('teams.index')
            ->with('success', __('ecocity.messages.member_left'));
    }

    public function kick(Request $request, Team $team, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $team);

        $this->membershipService->kickMember($request->user(), $team, $user, $request);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.member_kicked', ['name' => $user->name]));
    }

    public function transferCaptain(TransferCaptainRequest $request, Team $team): RedirectResponse
    {
        /** @var User $newCaptain */
        $newCaptain = User::findOrFail((int) $request->validated('new_captain_id'));

        $this->membershipService->transferCaptain($request->user(), $team, $newCaptain, $request);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.captain_transferred', ['name' => $newCaptain->name]));
    }
}
