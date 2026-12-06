@extends('layouts.app')

@section('title', 'Управление пользователями — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Пользователи системы</h1>
            <p class="text-muted mb-0">Поиск учётных записей, блокировка и восстановление доступа.</p>
        </div>
        <div>
            <a href="{{ route('users.export', request()->query()) }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
        </div>
    </div>
    </div>

    @error('user')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @error('reason')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
        <div class="form-group">
            <label class="form-label" for="q">Поиск (имя, email, телефон)</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="role">Роль</label>
            <select id="role" name="role" class="form-control">
                <option value="">Все роли</option>
                <option value="user" @selected(request('role') === 'user')>Пользователь</option>
                <option value="admin" @selected(request('role') === 'admin')>Администратор</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="status">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все</option>
                <option value="active" @selected(request('status') === 'active')>Активные</option>
                <option value="blocked" @selected(request('status') === 'blocked')>Заблокированные</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Применить</button>
        @if(request()->hasAny(['q', 'role', 'status']))
            <a href="{{ route('users.index') }}" class="btn btn-ghost">Сбросить</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Контакты</th>
                        <th>Роль / Команда</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $item)
                        <tr>
                            <td>{{ $item->id }}</td>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                <div class="form-hint">Регистрация: {{ $item->created_at->timezone($timezone)->format('d.m.Y') }}</div>
                            </td>
                            <td>
                                <div>{{ $item->email }}</div>
                                <div class="form-hint">{{ $item->formattedPhone() }}</div>
                            </td>
                            <td>
                                <div>{{ $item->role->label() }}</div>
                                @if($item->activeMembership?->team)
                                    <div class="form-hint">
                                        Команда: <a href="{{ route('teams.show', $item->activeMembership->team) }}">{{ $item->activeMembership->team->name }}</a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($item->is_blocked)
                                    <span class="badge badge-muted">Заблокирован</span>
                                    @if($item->blocked_reason)
                                        <div class="form-hint">{{ $item->blocked_reason }}</div>
                                    @endif
                                @else
                                    <span class="badge">Активен</span>
                                @endif
                            </td>
                            <td>
                                @if($item->id === auth()->id())
                                    <span class="text-muted">Текущий администратор</span>
                                @elseif($item->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $item) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">Разблокировать</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.block', $item) }}">
                                        @csrf
                                        <input type="text" name="reason" minlength="5" maxlength="500" placeholder="Причина блокировки" required class="form-control mb-1">
                                        <button type="submit" class="btn btn-ghost btn-sm">Заблокировать</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Пользователи не найдены.</td>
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
