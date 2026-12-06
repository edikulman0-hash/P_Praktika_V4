<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Admin\RejectVolunteerApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\Admin\VolunteerApplicationReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVolunteerApplicationController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationReviewService $reviewService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $status = (string) $request->input('status', '');
        $search = trim((string) $request->input('search', ''));

        $query = VolunteerApplication::query()
            ->with(['direction', 'reviewer', 'createdUser'])
            ->orderByDesc('id');

        if ($status !== '' && VolunteerApplicationStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('team_name', 'like', "%{$search}%");
            });
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'statuses' => VolunteerApplicationStatus::cases(),
            'status' => $status,
            'search' => $search,
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $result = $this->reviewService->approve($application, $request->user(), $request);

        $redirect = redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.messages.application_approved'));

        if (! empty($result['team_warning'])) {
            $redirect->with('warning', $result['team_warning']);
        }

        return $redirect;
    }

    public function reject(RejectVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $this->reviewService->reject(
            $application,
            $request->user(),
            (string) $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.messages.application_rejected'));
    }
}
