<?php

namespace App\Providers;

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
        View::composer('layouts.app', function (BladeView $view): void {
            $request = request();
            $canonicalQuery = $request->query();
            if (($canonicalQuery['page'] ?? null) === '1' || ($canonicalQuery['page'] ?? null) === 1) {
                unset($canonicalQuery['page']);
            }

            $user = $request->user();

            $view->with([
                'canonicalUrl' => url()->current().($canonicalQuery !== [] ? '?'.http_build_query($canonicalQuery) : ''),
                'defaultPageTitle' => 'EcoCity — Платформа экологических волонтёрских мероприятий',
                'defaultPageDescription' => 'EcoCity — городские экологические субботники, волонтёрские команды и забота о природе.',
                'defaultOgImage' => asset('assets/images/hero.jpg'),
                'currentUser' => $user,
                'unreadNotificationsCount' => $user ? $user->unreadNotifications()->count() : 0,
            ]);
        });
    }
}
