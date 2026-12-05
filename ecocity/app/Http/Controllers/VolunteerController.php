<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Enums\PreferredTime;
use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\ActivityDirection;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function __construct(private readonly VolunteerApplicationService $service) {}

    public function show(): View
    {
        return view('volunteer.show', [
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'formats' => ParticipationFormat::cases(),
            'preferredTimes' => PreferredTime::cases(),
        ]);
    }

    public function store(StoreVolunteerApplicationRequest $request): RedirectResponse
    {
        $this->service->submit($request->validated(), $request);

        return redirect()
            ->route('volunteer.show')
            ->with('success', __('ecocity.messages.volunteer_submitted'));
    }
}
