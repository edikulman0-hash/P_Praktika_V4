<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    public function __construct(private readonly UserAdminService $userAdminService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $search = trim((string) $request->input('search', ''));
        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');

        $query = User::query()
            ->with('activeMembership.team')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($role, [UserRole::User->value, UserRole::Admin->value], true)) {
            $query->where('role', $role);
        }

        if ($status === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($status === 'active') {
            $query->where('is_blocked', false);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'roles' => UserRole::cases(),
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $role = $request->filled('role') ? (string) $request->input('role') : null;
        $status = $request->filled('status') ? (string) $request->input('status') : null;
        $timezone = (string) config('ecocity.display_timezone', 'Asia/Almaty');

        return $this->userAdminService->exportCsv($search, $role, $status, $timezone);
    }

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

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
        abort_unless($request->user()?->isAdmin(), 403);

        $this->userAdminService->unblock($request->user(), $user, $request);

        return redirect()
            ->route('users.index')
            ->with('success', __('ecocity.messages.user_unblocked', ['name' => $user->name]));
    }
}
