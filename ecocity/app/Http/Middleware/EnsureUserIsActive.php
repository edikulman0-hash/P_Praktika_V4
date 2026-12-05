<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->is_blocked) {
            $reason = $user->blocked_reason ?: 'не указана';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => __('ecocity.messages.blocked_user', ['reason' => $reason])]);
        }

        if ($user->must_change_password && ! $request->routeIs('profile.password', 'profile.password.update', 'logout')) {
            return redirect()
                ->route('profile.password')
                ->with('warning', __('ecocity.messages.must_change_password'));
        }

        return $next($request);
    }
}
