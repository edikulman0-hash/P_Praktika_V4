<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\RejectJoinRequestRequest;
use App\Http\Requests\Team\StoreJoinRequestRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamJoinRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamJoinRequestController extends Controller
{
    public function __construct(private readonly TeamJoinRequestService $joinRequestService) {}

    public function store(StoreJoinRequestRequest $request, Team $team): RedirectResponse
    {
        $this->joinRequestService->send(
            $request->user(),
            $team,
            $request->validated('message'),
            $request
        );

        return redirect()
            ->route('teams.show', $team)
            ->with('success', __('ecocity.messages.join_request_sent'));
    }

    public function approve(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('manageMembers', $joinRequest->team);

        $applicantName = $joinRequest->user?->name ?? '';
        $this->joinRequestService->approve($request->user(), $joinRequest, $request);

        return redirect()
            ->route('teams.show', $joinRequest->team_id)
            ->with('success', __('ecocity.messages.join_request_approved', ['name' => $applicantName]));
    }

    public function reject(RejectJoinRequestRequest $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        $applicantName = $joinRequest->user?->name ?? '';
        $this->joinRequestService->reject(
            $request->user(),
            $joinRequest,
            $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('teams.show', $joinRequest->team_id)
            ->with('success', __('ecocity.messages.join_request_rejected', ['name' => $applicantName]));
    }

    public function withdraw(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        if ($joinRequest->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->joinRequestService->withdraw($request->user(), $joinRequest, $request);

        return redirect()
            ->route('teams.show', $joinRequest->team_id)
            ->with('success', __('ecocity.messages.join_request_withdrawn'));
    }
}
