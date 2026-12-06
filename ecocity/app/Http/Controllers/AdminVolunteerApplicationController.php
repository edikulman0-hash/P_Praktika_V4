<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Admin\ApproveVolunteerApplicationRequest;
use App\Http\Requests\Admin\RejectVolunteerApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\Admin\VolunteerApplicationReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVolunteerApplicationController extends Controller
{
    public function __construct(private readonly VolunteerApplicationReviewService $reviewService) {}

    public function index(Request $request): View
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $query = VolunteerApplication::with(['direction', 'reviewer', 'createdUser'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if ($statusFilter = $request->string('status')->trim()->toString()) {
            $statusEnum = VolunteerApplicationStatus::tryFrom($statusFilter);
            if ($statusEnum !== null) {
                $query->where('status', $statusEnum->value);
            }
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('full_name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%");
            });
        }

        return view('admin.applications.index', [
            'applications' => $query->paginate(20)->withQueryString(),
            'statuses' => VolunteerApplicationStatus::cases(),
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
        ]);
    }

    public function approve(ApproveVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        $result = $this->reviewService->approve($request->user(), $application, $request);

        return redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.messages.application_approved'))
            ->with('created_volunteer_credentials', [
                'email' => $result['user']->email,
                'password' => $result['temporary_password'],
            ]);
    }

    public function reject(RejectVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        $this->reviewService->reject(
            $request->user(),
            $application,
            (string) $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.messages.application_rejected'));
    }
}
