<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $user->load([
            'activeMembership.team',
            'memberships' => fn ($q) => $q->with('team')->orderByDesc('joined_at'),
            'registrationMemberships' => fn ($q) => $q->with(['registration.event.direction', 'registration.team']),
        ]);

        $completedAttendances = $user->registrationMemberships
            ->filter(fn ($m) => $m->registration?->event?->status?->value === 'completed');

        $attendedCount = $completedAttendances->where('attended', true)->count();
        $totalCompletedCount = $completedAttendances->count();

        return view('profile.show', [
            'user' => $user,
            'attendedCount' => $attendedCount,
            'totalCompletedCount' => $totalCompletedCount,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->authService->updateProfile($request->user(), $request->validated(), $request);

        return redirect()
            ->route('profile.show')
            ->with('success', __('ecocity.messages.profile_updated'));
    }

    public function editPassword(): View
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->authService->updatePassword(
            $request->user(),
            $request->validated('password'),
            $request
        );

        return redirect()
            ->route('profile.show')
            ->with('success', __('ecocity.messages.password_changed'));
    }
}
