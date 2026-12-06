<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Services\TeamInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamInvitationController extends Controller
{
    public function __construct(private readonly TeamInvitationService $invitationService) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('manageInvitations', $team);
        $result = $this->invitationService->createInvitation($request->user(), $team, $request);
        $inviteUrl = route('invites.show', ['token' => $result['plain_token']]);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.invite_created'))
            ->with('generated_invite_url', $inviteUrl);
    }

    public function revoke(Request $request, TeamInvitation $invitation): RedirectResponse
    {
        Gate::authorize('manageInvitations', $invitation->team);
        $this->invitationService->revokeInvitation($request->user(), $invitation, $request);

        return redirect()
            ->route('teams.show', $invitation->team_id)
            ->with('success', __('ecocity.messages.invite_revoked'));
    }

    public function show(Request $request, string $token): View
    {
        $user = $request->user();
        if ($user?->isAdmin()) {
            abort(403);
        }

        $invitation = $this->invitationService->findValidByToken($token);
        if (! $invitation) {
            abort(404, __('ecocity.messages.invite_invalid'));
        }

        if (! $user) {
            $request->session()->put('url.intended', route('invites.show', ['token' => $token]));
        }

        return view('invites.show', [
            'invitation' => $invitation,
            'team' => $invitation->team,
            'token' => $token,
            'activeMembership' => $user?->activeMembership()->with('team')->first(),
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $team = $this->invitationService->acceptInvitation($request->user(), $token, $request);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.invite_accepted', ['team' => $team->name]));
    }
}
