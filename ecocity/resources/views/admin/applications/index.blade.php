@extends('layouts.app')

@section('title', 'Заявки волонтёров — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Предварительные заявки волонтёров</h1>
            <p class="text-muted mb-0">Рассмотрение анкет кандидатов, создание учётных записей и отправка временного пароля.</p>
        </div>
    </div>

    @if(session('created_volunteer_credentials'))
        <div class="alert alert-success" role="status">
            <div><strong>Учётная запись волонтёра создана и отправлена на почту:</strong></div>
            <div class="mt-1">
                Логин: <code>{{ session('created_volunteer_credentials')['email'] }}</code> ·
                Временный пароль: <code>{{ session('created_volunteer_credentials')['password'] }}</code>
            </div>
        </div>
    @endif

    @error('application')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @error('reason')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <form method="GET" action="{{ route('applications.index') }}" class="filter-bar">
        <div class="form-group">
            <label class="form-label" for="q">Поиск (ФИО, email, телефон)</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="status">Статус заявки</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Применить</button>
        @if(request()->hasAny(['q', 'status']))
            <a href="{{ route('applications.index') }}" class="btn btn-ghost">Сбросить</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Заявитель</th>
                        <th>Формат и направление</th>
                        <th>Дата подачи</th>
                        <th>Статус</th>
                        <th>Решение</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td>{{ $app->id }}</td>
                            <td>
                                <strong>{{ $app->full_name }}</strong>
                                <div class="form-hint">{{ $app->email }} · {{ $app->phone }}</div>
                                @if($app->team_name)
                                    <div class="form-hint">Команда: {{ $app->team_name }}</div>
                                @endif
                                @if($app->preferred_time)
                                    <div class="form-hint">Удобное время: {{ $app->preferred_time->label() }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $app->participation_format->label() }}</div>
                                <div class="form-hint">{{ $app->direction?->title ?? '—' }}</div>
                            </td>
                            <td>{{ $app->created_at->timezone($timezone)->format('d.m.Y H:i') }}</td>
                            <td>
                                <span class="badge {{ $app->status === \App\Enums\VolunteerApplicationStatus::Pending ? '' : 'badge-muted' }}">
                                    {{ $app->status->label() }}
                                </span>
                                @if($app->reviewer)
                                    <div class="form-hint">Проверил: {{ $app->reviewer->name }}</div>
                                @endif
                            </td>
                            <td>
                                @if($app->status === \App\Enums\VolunteerApplicationStatus::Pending)
                                    <form method="POST" action="{{ route('applications.approve', $app) }}" class="mb-1">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Одобрить и создать аккаунт</button>
                                    </form>
                                    <form method="POST" action="{{ route('applications.reject', $app) }}">
                                        @csrf
                                        <input type="text" name="reason" minlength="5" maxlength="500" placeholder="Причина отклонения" required class="form-control mb-1">
                                        <button type="submit" class="btn btn-ghost btn-sm">Отклонить</button>
                                    </form>
                                @else
                                    {{ $app->reject_reason ?? ($app->createdUser ? 'Аккаунт #' . $app->createdUser->id : '—') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Заявок не найдено.</td>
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
