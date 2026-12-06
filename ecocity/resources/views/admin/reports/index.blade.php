@extends('layouts.app')

@section('title', 'Отчёты — EcoCity')

@section('content')
<div class="section-header">
    <div>
        <h1>Отчёты и аналитика</h1>
        <p class="form-hint">Сводка по мероприятиям, командам, направлениям и посещаемости.</p>
    </div>
    <div>
        <a href="{{ route('reports.export', array_merge(request()->query(), ['type' => 'events'])) }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
        <div class="form-group">
            <label for="direction_id" class="form-label">Направление</label>
            <select id="direction_id" name="direction_id" class="form-control">
                <option value="">Все направления</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) ($filters['direction_id'] ?? '') === (string) $direction->id)>
                        {{ $direction->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="date_from" class="form-label">Дата с</label>
            <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
        </div>

        <div class="form-group">
            <label for="date_to" class="form-label">Дата по</label>
            <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-sm">Применить</button>
            <a href="{{ route('reports.index') }}" class="btn btn-ghost btn-sm">Сбросить</a>
        </div>
    </form>
</div>

<div class="card">
    <h2>1. Сводка по мероприятиям</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Мероприятие</th>
                    <th>Направление</th>
                    <th>Дата</th>
                    <th>Статус</th>
                    <th>Команд</th>
                    <th>Участников</th>
                    <th>Отчёт</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $eventItem)
                    <tr>
                        <td>{{ $eventItem->title }}</td>
                        <td>{{ $eventItem->direction?->title ?? '—' }}</td>
                        <td>{{ $eventItem->starts_at?->timezone($timezone)->format('d.m.Y H:i') ?? '—' }}</td>
                        <td><span class="badge badge-muted">{{ $eventItem->status?->label() ?? $eventItem->status }}</span></td>
                        <td>{{ (int) ($eventItem->confirmed_registrations_count ?? 0) }}</td>
                        <td>{{ (int) ($eventItem->confirmed_participants_sum ?? 0) }}</td>
                        <td>
                            <a href="{{ route('reports.events.export', $eventItem) }}" class="btn btn-outline btn-sm">CSV по мероприятию</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Нет данных по мероприятиям за выбранный период.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>2. Активность команд</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Команда</th>
                    <th>Статус</th>
                    <th>Участников</th>
                    <th>Мероприятий с присутствием</th>
                </tr>
            </thead>
            <tbody>
                @forelse($teams as $teamItem)
                    <tr>
                        <td>{{ $teamItem->name }}</td>
                        <td>{{ $teamItem->disbanded_at ? 'Расформирована' : 'Активна' }}</td>
                        <td>{{ (int) ($teamItem->active_members_count ?? 0) }}</td>
                        <td>{{ (int) ($teamItem->attended_events_count ?? 0) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Нет команд для отображения.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
