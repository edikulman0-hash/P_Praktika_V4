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
