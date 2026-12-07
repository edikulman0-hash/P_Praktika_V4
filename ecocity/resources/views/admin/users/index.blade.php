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
