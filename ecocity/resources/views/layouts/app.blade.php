<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EcoCity — Платформа экологических волонтёрских мероприятий')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Перейти к основному содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">EC</span>
                <span>EcoCity</span>
            </a>

            <input id="nav-toggle" class="nav-toggle-checkbox" type="checkbox">
            <label for="nav-toggle" class="nav-toggle-label">Меню</label>

            <nav class="main-nav" aria-label="Основная навигация">
                <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">Главная</a>

                @auth
                    @php
                        $currentUser = auth()->user();
                        $unreadCount = $currentUser->unreadNotifications()->count();
                        $activeTeam = $currentUser->activeMembership?->team;
                    @endphp
                    <a class="nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.show') }}">
                        Профиль
                        @if($activeTeam)
                            <span class="badge badge-muted">{{ $activeTeam->name }}</span>
                        @endif
                    </a>
                    <span class="nav-link">
                        Уведомления <span class="badge">{{ $unreadCount }}</span>
                    </span>
                @endauth
            </nav>

            <div class="header-actions">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Выйти</button>
                    </form>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ route('login') }}">Вход</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Регистрация</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="site-main">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">Пожалуйста, проверьте корректность заполнения формы.</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>EcoCity — волонтёрские экологические инициативы города. Все даты отображаются в часовом поясе Asia/Almaty (UTC+5).</div>
            <div class="footer-links">
                <a href="{{ route('home') }}">Главная</a>
                @guest
                    <a href="{{ route('login') }}">Вход</a>
                    <a href="{{ route('register') }}">Регистрация</a>
                @else
                    <a href="{{ route('profile.show') }}">Личный кабинет</a>
                @endguest
            </div>
        </div>
    </footer>
</body>
</html>
