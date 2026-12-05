@extends('layouts.app')

@section('title', 'Команды волонтёров — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Команды волонтёров</h1>
            <p class="text-muted mb-0">Находите единомышленников или создайте собственную команду для участия в акциях.</p>
        </div>

        @can('create', \App\Models\Team::class)
            <a href="{{ route('teams.create') }}" class="btn btn-primary">Создать команду</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
        <div class="form-group">
            <label class="form-label" for="q">Поиск по названию</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Название команды" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="sort">Сортировка</label>
            <select id="sort" name="sort" class="form-control">
                <option value="name" {{ request('sort', 'name') === 'name' ? 'selected' : '' }}>По названию</option>
                <option value="members" {{ request('sort') === 'members' ? 'selected' : '' }}>По численности</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="dir">Порядок</label>
            <select id="dir" name="dir" class="form-control">
                <option value="asc" {{ request('dir', 'asc') === 'asc' ? 'selected' : '' }}>По возрастанию</option>
                <option value="desc" {{ request('dir') === 'desc' ? 'selected' : '' }}>По убыванию</option>
            </select>
        </div>

        <div class="form-group">
            <label class="checkbox-row">
                <input type="checkbox" name="has_slots" value="1" {{ request()->boolean('has_slots') ? 'checked' : '' }}>
                <span>Есть свободные места</span>
            </label>
            @if($isAdmin)
                <label class="checkbox-row mt-1">
                    <input type="checkbox" name="include_disbanded" value="1" {{ request()->boolean('include_disbanded') ? 'checked' : '' }}>
                    <span>Показать расформированные</span>
                </label>
            @endif
        </div>

        <button type="submit" class="btn btn-primary">Применить</button>
        @if(request()->hasAny(['q', 'sort', 'dir', 'has_slots', 'include_disbanded']))
            <a href="{{ route('teams.index') }}" class="btn btn-ghost">Сбросить</a>
        @endif
    </form>

    <div class="grid-3">
        @forelse($teams as $team)
            <article class="card">
                <div class="section-header mb-1">
                    <h2 class="mb-0">{{ $team->name }}</h2>
                    @if($team->isDisbanded())
                        <span class="badge badge-muted">Расформирована</span>
                    @endif
                </div>
                <p class="text-muted mb-1">Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong></p>
                <p class="text-muted mb-1">Участников: <strong>{{ $team->active_members_count }} из {{ $maxTeamSize }}</strong></p>
                <p class="text-muted">Участий в мероприятиях: <strong>{{ $team->confirmed_events_count }}</strong></p>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-outline btn-sm">Открыть команду</a>
            </article>
        @empty
            <div class="card">
                <p class="mb-0">По заданным параметрам команд не найдено.</p>
            </div>
        @endforelse
    </div>

    @if(method_exists($teams, 'links'))
        <div class="pagination-wrap">
            {{ $teams->links() }}
        </div>
    @endif
@endsection
