<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $defaultPageTitle)</title>
    <meta name="description" content="@yield('meta_description', $defaultPageDescription)">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:title" content="@yield('title', $defaultPageTitle)">
    <meta property="og:description" content="@yield('meta_description', $defaultPageDescription)">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <a href="#main-content" class="skip-link">Перейти к основному содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('assets/images/ecocity-logo.svg') }}" alt="EcoCity" class="brand-logo">
            </a>

            <input type="checkbox" id="nav-toggle" class="nav-toggle-checkbox" aria-hidden="true">
            <label for="nav-toggle" class="nav-toggle-label">Меню</label>

            <nav class="main-nav" aria-label="Основная навигация">
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">Главная</a>
                <a href="{{ route('events.index') }}" class="nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}">Мероприятия</a>
                <a href="{{ route('volunteer.show') }}" class="nav-link {{ request()->routeIs('volunteer.*') ? 'is-active' : '' }}">Стать волонтёром</a>
                <a href="{{ route('about') }}" class="nav-link {{ request()->routeIs('about') ? 'is-active' : '' }}">О проекте</a>

                @auth
                    <a href="{{ route('teams.index') }}" class="nav-link {{ request()->routeIs('teams.*', 'invites.*') ? 'is-active' : '' }}">Команды</a>
                    <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}">
                        Уведомления
                        @if($unreadNotificationsCount > 0)
                            <span class="badge">{{ $unreadNotificationsCount }}</span>
                        @endif
                    </a>

                    @if($currentUser->isAdmin())
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">Пользователи</a>
                        <a href="{{ route('applications.index') }}" class="nav-link {{ request()->routeIs('applications.*') ? 'is-active' : '' }}">Заявки</a>
                        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}">Отчёты</a>
                        <a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">Аудит</a>
                    @endif
                @endauth
            </nav>

            <div class="header-actions">
                @auth
                    <a href="{{ route('profile.show') }}" class="btn btn-ghost btn-sm">{{ $currentUser->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Выйти</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Войти</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Регистрация</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="container site-main">
        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>© {{ date('Y') }} EcoCity — Платформа экологических волонтёрских инициатив</span>
            <nav class="footer-links" aria-label="Навигация в подвале">
                <a href="{{ route('about') }}">О компании</a>
                <a href="{{ route('events.index') }}">Мероприятия</a>
                <a href="{{ route('volunteer.show') }}">Стать волонтёром</a>
            </nav>
        </div>
    </footer>

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
</body>
</html>
