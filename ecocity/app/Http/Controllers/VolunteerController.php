<?php

namespace App\Http\Controllers;

use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\ActivityDirection;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationService $applicationService,
    ) {}

    public function show(): View
    {
        $directions = ActivityDirection::orderBy('sort_order')->orderBy('title')->get();

        return view('volunteer.show', [
            'directions' => $directions,
        ]);
    }

    public function store(StoreVolunteerApplicationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['website'] ?? '')) {
            return redirect()
                ->route('volunteer.show')
                ->with('success', __('ecocity.messages.application_submitted'));
        }

        unset($validated['website']);
        $this->applicationService->submit($validated);

        return redirect()
            ->route('volunteer.show')
            ->with('success', __('ecocity.messages.application_submitted'));
    }
}
