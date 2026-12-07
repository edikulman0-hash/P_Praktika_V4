<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\VolunteerApplication;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.default');
        Paginator::defaultSimpleView('vendor.pagination.default');

        View::composer('layouts.app', function (BladeView $view): void {
            $request = request();
            $canonicalQuery = $request->query();
            if (($canonicalQuery['page'] ?? null) === '1' || ($canonicalQuery['page'] ?? null) === 1) {
                unset($canonicalQuery['page']);
            }

            $user = $request->user();
            $isAdmin = $user?->isAdmin() ?? false;
            $userActiveTeam = ($user && ! $isAdmin)
                ? $user->activeMembership?->team
                : null;
            $pendingApplicationsCount = $isAdmin
                ? VolunteerApplication::where('status', VolunteerApplicationStatus::Pending->value)->count()
                : 0;

            $view->with([
                'canonicalUrl' => url()->current().($canonicalQuery !== [] ? '?'.http_build_query($canonicalQuery) : ''),
                'defaultPageTitle' => 'EcoCity — Платформа экологических волонтёрских мероприятий',
                'defaultPageDescription' => 'EcoCity — городские экологические субботники, волонтёрские команды и забота о природе.',
                'defaultOgImage' => asset('assets/images/hero.jpg'),
                'currentUser' => $user,
                'unreadNotificationsCount' => $user ? $user->unreadNotifications()->count() : 0,
                'userActiveTeam' => $userActiveTeam,
                'pendingApplicationsCount' => $pendingApplicationsCount,
            ]);
        });
    }
}
