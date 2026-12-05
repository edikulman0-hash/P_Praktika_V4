@php
    $canonicalQuery = request()->query();
    if (($canonicalQuery['page'] ?? null) === '1' || ($canonicalQuery['page'] ?? null) === 1) {
        unset($canonicalQuery['page']);
    }
    $canonicalUrl = url()->current().($canonicalQuery !== [] ? '?'.http_build_query($canonicalQuery) : '');
    $pageTitle = trim($__env->yieldContent('title', 'EcoCity — Платформа экологических волонтёрских мероприятий'));
    $pageDescription = trim($__env->yieldContent('meta_description', 'EcoCity — городские экологические субботники, волонтёрские команды и забота о природе.'));
    $ogImage = trim($__env->yieldContent('og_image', asset('assets/images/hero.jpg')));
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="EcoCity — На главную">
                <img src="{{ asset('assets/images/ecocity-logo.svg') }}" alt="EcoCity" class="brand-logo">
            </a>

            <input id="nav-toggle" class="nav-toggle-checkbox" type="checkbox" aria-label="Открыть меню">
            <label for="nav-toggle" class="nav-toggle-label">Меню</label>

            <nav class="main-nav" aria-label="Основная навигация">
                <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
                   href="{{ route('home') }}"
                   @if(request()->routeIs('home')) aria-current="page" @endif>Главная</a>

                <a class="nav-link {{ request()->routeIs('about') ? 'is-active' : '' }}"
                   href="{{ route('about') }}"
                   @if(request()->routeIs('about')) aria-current="page" @endif>О компании</a>

                <a class="nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}"
                   href="{{ route('events.index') }}"
                   @if(request()->routeIs('events.*')) aria-current="page" @endif>Мероприятия</a>

                @guest
                    <a class="nav-link {{ request()->routeIs('volunteer.*') ? 'is-active' : '' }}"
                       href="{{ route('volunteer.show') }}"
                       @if(request()->routeIs('volunteer.*')) aria-current="page" @endif>Как стать волонтёром</a>
                @else
                    @php
                        $currentUser = auth()->user();
                        $unreadCount = method_exists($currentUser, 'unreadNotifications')
                            ? $currentUser->unreadNotifications()->count()
                            : 0;
                        $activeTeam = $currentUser->activeMembership?->team;
                    @endphp

                    <a class="nav-link {{ request()->routeIs('teams.*') ? 'is-active' : '' }}"
                       href="{{ route('teams.index') }}"
                       @if(request()->routeIs('teams.*')) aria-current="page" @endif>Команды</a>

                    @if(method_exists($currentUser, 'isAdmin') && $currentUser->isAdmin())
                        @php
                            $pendingApplicationsCount = class_exists(\App\Models\VolunteerApplication::class)
                                ? \App\Models\VolunteerApplication::where('status', 'pending')->count()
                                : 0;
                        @endphp
                        <span class="nav-link">
                            Заявки волонтёров <span class="badge">{{ $pendingApplicationsCount }}</span>
                        </span>
                    @elseif($activeTeam)
                        <a class="nav-link" href="{{ route('teams.show', $activeTeam) }}" title="Ваша команда">
                            Моя команда: {{ $activeTeam->name }}
                        </a>
                    @endif

                    <span class="nav-link" title="Непрочитанные уведомления">
                        Уведомления <span class="badge">{{ $unreadCount }}</span>
                    </span>

                    <a class="nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                       href="{{ route('profile.show') }}"
                       @if(request()->routeIs('profile.*')) aria-current="page" @endif>Профиль</a>
                @endguest
            </nav>

            <div class="header-actions">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Выйти</button>
                    </form>
                @else
                    <a class="btn btn-outline btn-sm"
                       href="{{ route('login') }}"
                       @if(request()->routeIs('login')) aria-current="page" @endif>Вход</a>
                    <a class="btn btn-primary btn-sm"
                       href="{{ route('register') }}"
                       @if(request()->routeIs('register')) aria-current="page" @endif>Регистрация</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="site-main">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">Пожалуйста, проверьте корректность заполнения формы.</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <div><strong>EcoCity</strong> · г. Астана, пр. Мангилик Ел, 55 · Тел.: +7 (7172) 55-44-33 · Email: info@ecocity.wsk</div>
                <div class="text-muted mt-1">© {{ now()->timezone('Asia/Almaty')->year }} EcoCity. Все права защищены. Часовой пояс: Asia/Almaty (UTC+5).</div>
            </div>

            <nav class="footer-nav" aria-label="Навигация в подвале">
                <a class="nav-link" href="{{ route('home') }}">Главная</a>
                <a class="nav-link" href="{{ route('about') }}">О компании</a>
                <a class="nav-link" href="{{ route('events.index') }}">Мероприятия</a>
                <a class="nav-link" href="{{ route('volunteer.show') }}">Как стать волонтёром</a>
                @if(\Illuminate\Support\Facades\Route::has('sitemap'))
                    <a class="nav-link" href="{{ route('sitemap') }}">Карта сайта</a>
                @endif
            </nav>
        </div>
    </footer>
</body>
</html>
