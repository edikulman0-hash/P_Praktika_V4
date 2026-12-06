<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(private readonly UserAdminService $userAdminService) {}

    public function index(Request $request): View
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $query = User::with('activeMembership.team')->orderByDesc('created_at');

        if ($search = $request->string('q')->trim()->toString()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%");
            });
        }

        if ($role = $request->string('role')->trim()->toString()) {
            if (UserRole::tryFrom($role) !== null) {
                $query->where('role', $role);
            }
        }

        $status = $request->string('status')->trim()->toString();
        if ($status === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($status === 'active') {
            $query->where('is_blocked', false);
        }

        return view('admin.users.index', [
            'users' => $query->paginate(20)->withQueryString(),
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
        ]);
    }

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        $this->userAdminService->block(
            $request->user(),
            $user,
            (string) $request->validated('reason'),
            $request
        );

        return redirect()
            ->route('users.index')
            ->with('success', __('ecocity.messages.user_blocked', ['name' => $user->name]));
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        $this->userAdminService->unblock($request->user(), $user, $request);

        return redirect()
            ->route('users.index')
            ->with('success', __('ecocity.messages.user_unblocked', ['name' => $user->name]));
    }

    public function export(Request $request): StreamedResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        return $this->userAdminService->exportCsv(
            $request->string('q')->toString(),
            $request->string('role')->toString(),
            $request->string('status')->toString(),
            config('ecocity.display_timezone', 'Asia/Almaty')
        );
    }
}
