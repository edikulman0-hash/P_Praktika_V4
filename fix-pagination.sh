export PATH="/d/OSPanel/modules/PHP-8.4:$PATH"
cd ecocity || exit 1

mkdir -p lang/ru resources/views/vendor/pagination app/Providers resources/views/admin/users resources/views/admin/applications public/assets/css

cat <<'EOF' > lang/ru/pagination.php
<?php

return [
    'previous' => '← Назад',
    'next' => 'Вперёд →',
];
EOF

cat <<'EOF' > resources/views/vendor/pagination/default.blade.php
@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Навигация по страницам">
        <div class="pagination-summary text-muted">
            Показано с {{ $paginator->firstItem() }} по {{ $paginator->lastItem() }} из {{ $paginator->total() }} записей
        </div>

        <ul class="pagination-list">
            @if ($paginator->onFirstPage())
                <li class="page-item is-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    <span class="page-link" aria-hidden="true">{{ __('pagination.previous') }}</span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}">{{ __('pagination.previous') }}</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item is-disabled" aria-disabled="true">
                        <span class="page-link">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item is-active" aria-current="page">
                                <span class="page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}">{{ __('pagination.next') }}</a>
                </li>
            @else
                <li class="page-item is-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    <span class="page-link" aria-hidden="true">{{ __('pagination.next') }}</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
EOF

cat <<'EOF' > app/Providers/AppServiceProvider.php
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
EOF

cat <<'EOF' > resources/views/admin/users/index.blade.php
@extends('layouts.app')

@section('title', 'Пользователи — EcoCity')

@section('content')
<div class="section-header">
    <div>
        <h1>Пользователи</h1>
        <p class="form-hint">Управление учётными записями участников и администраторов платформы.</p>
    </div>
    <div>
        <a href="{{ route('users.export', request()->query()) }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
    </div>
</div>

<div class="card mb-2">
    <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
        <div class="form-group">
            <label for="search" class="form-label">Поиск</label>
            <input
                type="text"
                id="search"
                name="search"
                value="{{ $search ?? request('search') }}"
                class="form-control"
                placeholder="Имя, email или телефон"
            >
        </div>

        <div class="form-group">
            <label for="role" class="form-label">Роль</label>
            <select id="role" name="role" class="form-control">
                <option value="">Все роли</option>
                @foreach(($roles ?? \App\Enums\UserRole::cases()) as $roleItem)
                    <option value="{{ $roleItem->value }}" @selected(($role ?? request('role')) === $roleItem->value)>
                        {{ $roleItem->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="status" class="form-label">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                <option value="active" @selected(($status ?? request('status')) === 'active')>Активен</option>
                <option value="blocked" @selected(($status ?? request('status')) === 'blocked')>Заблокирован</option>
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-sm">Применить</button>
            <a href="{{ route('users.index') }}" class="btn btn-ghost btn-sm">Сбросить</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Имя</th>
                    <th>Контакты</th>
                    <th>Роль</th>
                    <th>Команда</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $userItem)
                    <tr>
                        <td>{{ $userItem->id }}</td>
                        <td>{{ $userItem->name }}</td>
                        <td>
                            <div>{{ $userItem->email }}</div>
                            <div class="form-hint">{{ $userItem->phone }}</div>
                        </td>
                        <td>
                            <span class="badge badge-muted">{{ $userItem->role?->label() ?? $userItem->role }}</span>
                        </td>
                        <td>
                            {{ $userItem->activeMembership?->team?->name ?? '—' }}
                        </td>
                        <td>
                            @if($userItem->is_blocked)
                                <span class="badge">Заблокирован</span>
                                @if($userItem->blocked_reason)
                                    <div class="form-hint">{{ $userItem->blocked_reason }}</div>
                                @endif
                            @else
                                <span class="badge badge-muted">Активен</span>
                            @endif
                        </td>
                        <td>
                            @if($userItem->id !== auth()->id())
                                @if($userItem->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $userItem) }}" class="inline-action-form">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">Разблокировать</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.block', $userItem) }}" class="inline-action-form">
                                        @csrf
                                        <input
                                            type="text"
                                            name="reason"
                                            class="form-control"
                                            placeholder="Причина блокировки"
                                            required
                                        >
                                        <button type="submit" class="btn btn-outline btn-sm">Заблокировать</button>
                                    </form>
                                @endif
                            @else
                                <span class="form-hint">Текущий профиль</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Пользователи не найдены.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $users->links() }}
    </div>
</div>
@endsection
EOF

cat <<'EOF' > resources/views/admin/applications/index.blade.php
@extends('layouts.app')

@section('title', 'Заявки волонтёров — EcoCity')

@section('content')
<div class="section-header">
    <div>
        <h1>Заявки волонтёров</h1>
        <p class="form-hint">Рассмотрение предварительных заявок на участие в волонтёрских акциях.</p>
    </div>
</div>

<div class="card mb-2">
    <form method="GET" action="{{ route('applications.index') }}" class="filter-bar">
        <div class="form-group">
            <label for="status" class="form-label">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                @foreach(($statuses ?? \App\Enums\VolunteerApplicationStatus::cases()) as $statusItem)
                    <option value="{{ $statusItem->value }}" @selected(($status ?? request('status')) === $statusItem->value)>
                        {{ $statusItem->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="search" class="form-label">Поиск</label>
            <input
                type="text"
                id="search"
                name="search"
                value="{{ $search ?? request('search') }}"
                class="form-control"
                placeholder="ФИО, email, телефон или команда"
            >
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-sm">Применить</button>
            <a href="{{ route('applications.index') }}" class="btn btn-ghost btn-sm">Сбросить</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Заявитель</th>
                    <th>Формат и команда</th>
                    <th>Направление</th>
                    <th>Время</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $app)
                    <tr>
                        <td>{{ $app->id }}</td>
                        <td>
                            <div><strong>{{ $app->full_name }}</strong></div>
                            <div class="form-hint">{{ $app->email }} · {{ $app->phone }}</div>
                        </td>
                        <td>
                            <div>{{ $app->participation_format?->label() ?? $app->participation_format }}</div>
                            @if($app->team_name)
                                <div class="form-hint">Команда: {{ $app->team_name }}</div>
                            @endif
                        </td>
                        <td>{{ $app->direction?->title ?? '—' }}</td>
                        <td>{{ $app->preferred_time?->label() ?? '—' }}</td>
                        <td>
                            <span class="badge badge-muted">{{ $app->status?->label() ?? $app->status }}</span>
                            @if($app->reject_reason)
                                <div class="form-hint">{{ $app->reject_reason }}</div>
                            @endif
                        </td>
                        <td>
                            @if($app->status === \App\Enums\VolunteerApplicationStatus::Pending)
                                <form method="POST" action="{{ route('applications.approve', $app) }}" class="inline-action-form">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                                </form>

                                <form method="POST" action="{{ route('applications.reject', $app) }}" class="inline-action-form">
                                    @csrf
                                    <input
                                        type="text"
                                        name="reason"
                                        class="form-control"
                                        placeholder="Причина отклонения"
                                        required
                                    >
                                    <button type="submit" class="btn btn-outline btn-sm">Отклонить</button>
                                </form>
                            @else
                                <span class="form-hint">Рассмотрена</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Заявки не найдены.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $applications->links() }}
    </div>
</div>
@endsection
EOF

cat <<'EOF' > public/assets/css/app.css
:root {
    --color-bg: #f6faf7;
    --color-surface: #ffffff;
    --color-surface-alt: #eef6f0;
    --color-primary: #1b6b3a;
    --color-primary-dark: #14522c;
    --color-accent: #2e9e5b;
    --color-text: #18261d;
    --color-text-muted: #52665a;
    --color-border: #d5e4da;
    --color-danger: #b91c1c;
    --color-danger-bg: #fef2f2;
    --color-warning: #92400e;
    --color-warning-bg: #fffbeb;
    --color-success: #166534;
    --color-success-bg: #ecfdf5;
    --radius-sm: 6px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --shadow-sm: 0 2px 8px rgba(20, 82, 44, 0.06);
    --shadow-md: 0 8px 24px rgba(20, 82, 44, 0.09);
    --container-max: 1180px;
}

*,
*::before,
*::after {
    box-sizing: border-box;
}

html {
    font-size: 16px;
    line-height: 1.55;
    color: var(--color-text);
    background-color: var(--color-bg);
    font-family: 'Nunito', 'Segoe UI', system-ui, -apple-system, sans-serif;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

h1, h2, h3, h4 {
    font-family: 'Montserrat', 'Segoe UI', system-ui, sans-serif;
    color: var(--color-text);
    line-height: 1.25;
    margin-top: 0;
}

a {
    color: var(--color-primary);
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}

img {
    max-width: 100%;
    height: auto;
    display: block;
}

.skip-link {
    position: absolute;
    left: -9999px;
    top: 0;
    background: var(--color-primary);
    color: #fff;
    padding: 0.65rem 1rem;
    z-index: 100;
}

.skip-link:focus {
    left: 1rem;
    top: 1rem;
}

.container {
    width: 100%;
    max-width: var(--container-max);
    margin: 0 auto;
    padding: 0 1.25rem;
}

.site-header {
    background: var(--color-surface);
    border-bottom: 1px solid var(--color-border);
    box-shadow: var(--shadow-sm);
    position: sticky;
    top: 0;
    z-index: 40;
}

.header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    min-height: 70px;
    flex-wrap: wrap;
}

.brand {
    display: inline-flex;
    align-items: center;
    gap: 0.65rem;
    font-family: 'Montserrat', sans-serif;
    font-weight: 800;
    font-size: 1.25rem;
    color: var(--color-primary);
    text-decoration: none;
}

.brand:hover {
    text-decoration: none;
}

.brand-mark {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1rem;
}

.nav-toggle-checkbox {
    display: none;
}

.nav-toggle-label {
    display: none;
    cursor: pointer;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-weight: 700;
    color: var(--color-text);
}

.main-nav {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: wrap;
}

.nav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.45rem 0.75rem;
    border-radius: var(--radius-sm);
    color: var(--color-text);
    font-weight: 600;
    font-size: 0.95rem;
}

.nav-link:hover,
.nav-link.is-active {
    background: var(--color-surface-alt);
    color: var(--color-primary);
    text-decoration: none;
}

.badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.12rem 0.5rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    background: var(--color-primary);
    color: #fff;
}

.badge-muted {
    background: var(--color-surface-alt);
    color: var(--color-primary);
    border: 1px solid var(--color-border);
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.site-main {
    flex: 1;
    padding: 2rem 0 3rem;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 0.6rem 1.15rem;
    border-radius: var(--radius-sm);
    border: 1px solid transparent;
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    font-size: 0.92rem;
    cursor: pointer;
    text-decoration: none;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}

.btn:hover {
    text-decoration: none;
}

.btn-primary {
    background: var(--color-primary);
    color: #fff;
}

.btn-primary:hover {
    background: var(--color-primary-dark);
}

.btn-outline {
    background: var(--color-surface);
    color: var(--color-primary);
    border-color: var(--color-primary);
}

.btn-outline:hover {
    background: var(--color-surface-alt);
}

.btn-ghost {
    background: transparent;
    color: var(--color-text-muted);
    border-color: var(--color-border);
}

.btn-ghost:hover {
    background: var(--color-surface-alt);
    color: var(--color-text);
}

.btn-sm {
    padding: 0.38rem 0.8rem;
    font-size: 0.85rem;
}

.card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: 1.5rem;
    box-shadow: var(--shadow-sm);
}

.grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.5rem;
}

.grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.5rem;
}

.alert {
    padding: 0.9rem 1.15rem;
    border-radius: var(--radius-sm);
    border: 1px solid;
    margin-bottom: 1.25rem;
    font-weight: 600;
}

.alert-success {
    background: var(--color-success-bg);
    border-color: #86efac;
    color: var(--color-success);
}

.alert-warning {
    background: var(--color-warning-bg);
    border-color: #fcd34d;
    color: var(--color-warning);
}

.alert-danger {
    background: var(--color-danger-bg);
    border-color: #fca5a5;
    color: var(--color-danger);
}

.auth-box {
    max-width: 480px;
    margin: 1rem auto;
}

.form-group {
    margin-bottom: 1.1rem;
}

.form-label {
    display: block;
    font-weight: 700;
    margin-bottom: 0.35rem;
    font-size: 0.92rem;
}

.form-control {
    width: 100%;
    padding: 0.62rem 0.85rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.98rem;
    font-family: inherit;
    color: var(--color-text);
    background: #fff;
}

.form-control:focus {
    outline: 2px solid rgba(27, 107, 58, 0.25);
    border-color: var(--color-primary);
}

.form-control.is-invalid {
    border-color: var(--color-danger);
}

.form-hint {
    display: block;
    margin-top: 0.3rem;
    font-size: 0.82rem;
    color: var(--color-text-muted);
}

.form-error {
    display: block;
    margin-top: 0.3rem;
    font-size: 0.85rem;
    color: var(--color-danger);
    font-weight: 600;
}

.checkbox-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.92rem;
}

.table-wrap {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.92rem;
}

.data-table th,
.data-table td {
    text-align: left;
    padding: 0.7rem 0.85rem;
    border-bottom: 1px solid var(--color-border);
}

.data-table th {
    background: var(--color-surface-alt);
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--color-text-muted);
}

.hero {
    background: linear-gradient(135deg, #165630 0%, #248049 100%);
    color: #fff;
    border-radius: var(--radius-lg);
    padding: 2.75rem 2.25rem;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-md);
}

.hero h1 {
    color: #fff;
    font-size: 2.1rem;
    margin-bottom: 0.75rem;
}

.hero p {
    max-width: 680px;
    font-size: 1.08rem;
    opacity: 0.95;
    margin-bottom: 1.5rem;
}

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.btn-hero-white {
    background: #fff;
    color: var(--color-primary);
}

.btn-hero-white:hover {
    background: var(--color-surface-alt);
}

.stat-value {
    font-family: 'Montserrat', sans-serif;
    font-size: 2rem;
    font-weight: 800;
    color: var(--color-primary);
}

.text-muted {
    color: var(--color-text-muted);
}

.mt-1 { margin-top: 0.5rem; }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.mb-1 { margin-bottom: 0.5rem; }
.mb-2 { margin-bottom: 1rem; }
.mb-3 { margin-bottom: 1.5rem; }

.site-footer {
    background: var(--color-surface);
    border-top: 1px solid var(--color-border);
    padding: 1.75rem 0;
    color: var(--color-text-muted);
    font-size: 0.9rem;
}

.footer-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.footer-links {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
}

@media (max-width: 900px) {
    .grid-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .nav-toggle-label {
        display: inline-flex;
        align-items: center;
    }

    .main-nav {
        display: none;
        width: 100%;
        flex-direction: column;
        align-items: stretch;
        padding: 0.75rem 0 1rem;
        border-top: 1px solid var(--color-border);
    }

    .nav-toggle-checkbox:checked ~ .main-nav {
        display: flex;
    }

    .grid-2,
    .grid-3 {
        grid-template-columns: 1fr;
    }

    .hero {
        padding: 1.75rem 1.25rem;
    }

    .hero h1 {
        font-size: 1.55rem;
    }
}

/* Public Site Extensions */
.grid-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1.25rem;
}

.brand-logo {
    height: 40px;
    width: auto;
}

.hero-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 2rem;
    align-items: center;
}

.hero-image {
    border-radius: var(--radius-md);
    width: 100%;
    height: 280px;
    object-fit: cover;
    box-shadow: var(--shadow-md);
}

.card-image {
    width: 100%;
    height: 185px;
    object-fit: cover;
    border-radius: var(--radius-sm);
    margin-bottom: 1rem;
}

.icon-box {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: var(--color-surface-alt);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.75rem;
}

.icon-box img {
    width: 26px;
    height: 26px;
}

.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    align-items: flex-end;
    margin-bottom: 1.5rem;
}

.filter-bar .form-group {
    margin-bottom: 0;
    min-width: 210px;
}

.cta-banner {
    background: var(--color-surface-alt);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.nav-link:focus-visible,
.btn:focus-visible,
a:focus-visible {
    outline: 3px solid var(--color-accent);
    outline-offset: 2px;
}

.error-box {
    max-width: 560px;
    margin: 2rem auto;
    text-align: center;
}

.error-code {
    font-family: 'Montserrat', sans-serif;
    font-size: 3.5rem;
    font-weight: 800;
    color: var(--color-primary);
    line-height: 1;
    margin-bottom: 0.5rem;
}

.pagination-wrap {
    margin-top: 1.5rem;
}

@media (max-width: 960px) {
    .grid-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .hero-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .grid-4 {
        grid-template-columns: 1fr;
    }
}

/* Точечное исправление полей форм и textarea */
.form-control {
    width: 100%;
    max-width: 100%;
    min-width: 0;
}

textarea.form-control {
    resize: vertical;
    min-height: 96px;
}

.card > form:not(.filter-bar) {
    max-width: 720px;
    width: 100%;
    min-width: 0;
}

.table-wrap form:not(.filter-bar) {
    max-width: 100%;
}

.footer-contacts {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem 1.25rem;
    align-items: center;
    font-size: 0.85rem;
    color: var(--color-text-muted);
}

.footer-socials {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem;
    align-items: center;
    font-size: 0.9rem;
}

/* Пагинация и формы действий в таблицах */
.pagination {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.pagination-summary {
    font-size: 0.9rem;
}

.pagination-list {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.35rem;
    list-style: none;
    margin: 0;
    padding: 0;
}

.page-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.25rem;
    padding: 0.4rem 0.75rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    background: var(--color-surface);
    color: var(--color-text);
    font-family: 'Montserrat', sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.page-link:hover {
    background: var(--color-surface-alt);
    border-color: var(--color-primary);
    color: var(--color-primary);
    text-decoration: none;
}

.page-item.is-active .page-link {
    background: var(--color-primary);
    border-color: var(--color-primary);
    color: #fff;
    cursor: default;
}

.page-item.is-disabled .page-link {
    background: var(--color-bg);
    border-color: var(--color-border);
    color: var(--color-text-muted);
    opacity: 0.65;
    cursor: not-allowed;
    pointer-events: none;
}

.inline-action-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}

.inline-action-form .form-control {
    flex: 1 1 180px;
    padding: 0.38rem 0.65rem;
    font-size: 0.88rem;
}
EOF

php artisan view:clear && php artisan cache:clear && vendor/bin/pint && php artisan test --compact --stop-on-failure