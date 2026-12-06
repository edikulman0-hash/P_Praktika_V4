@extends('layouts.app')

@section('title', 'Журнал аудита — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Журнал аудита действий</h1>
            <p class="text-muted mb-0">Неизменяемая история критически важных операций пользователей и администраторов.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
        <div class="form-group">
            <label class="form-label" for="user_id">Пользователь</label>
            <select id="user_id" name="user_id" class="form-control">
                <option value="">Все пользователи</option>
                @foreach($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
                        {{ $actor->name }} ({{ $actor->email }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="action">Действие</label>
            <input id="action" type="text" name="action" value="{{ request('action') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="date_from">Дата с</label>
            <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="date_to">Дата по</label>
            <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Применить</button>
        @if(request()->hasAny(['user_id', 'action', 'date_from', 'date_to']))
            <a href="{{ route('audit.index') }}" class="btn btn-ghost">Сбросить</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата и время ({{ $timezone }})</th>
                        <th>Пользователь</th>
                        <th>Действие</th>
                        <th>Объект</th>
                        <th>Детали</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->timezone($timezone)->format('d.m.Y H:i:s') }}</td>
                            <td>{{ $log->user ? $log->user->name : 'Система' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                            <td>
                                @if($log->new_values)
                                    <code class="audit-json">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Записей в журнале аудита не найдено.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
