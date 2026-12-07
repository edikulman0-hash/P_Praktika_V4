@extends('layouts.app')

@section('title', 'Экологические мероприятия — EcoCity')
@section('meta_description', 'Актуальный календарь экологических акций и субботников EcoCity: поиск по названию и месту, фильтр по направлению, статусу и датам.')

@section('content')
<div class="page-header">
    <div>
        <h1>Экологические мероприятия</h1>
        <p class="text-muted">Выбирайте субботники и экологические акции в вашем районе. Участие в мероприятиях проходит в составе команд волонтёров.</p>
    </div>
    @can('create', \App\Models\Event::class)
        <a href="{{ route('events.create') }}" class="btn btn-primary">+ Создать мероприятие</a>
    @endcan
</div>

<form method="GET" action="{{ route('events.index') }}" class="card mb-2">
    <div class="grid grid-3">
        <div class="form-group">
            <label class="form-label" for="q">Поиск по названию или адресу</label>
            <input id="q" name="q" type="text" class="form-control" value="{{ request('q') }}" placeholder="Например, парк или набережная">
        </div>

        <div class="form-group">
            <label class="form-label" for="direction">Направление деятельности</label>
            <select id="direction" name="direction" class="form-control">
                <option value="">Все направления</option>
                @foreach ($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) request('direction') === (string) $direction->id)>
                        {{ $direction->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="status">Статус мероприятия</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                @foreach ($availableStatuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>
                        {{ $st->label() }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="form-group">
            <label class="form-label" for="date_from">Дата проведения с</label>
            <input id="date_from" name="date_from" type="date" class="form-control" value="{{ request('date_from') }}">
        </div>

        <div class="form-group">
            <label class="form-label" for="date_to">Дата проведения по</label>
            <input id="date_to" name="date_to" type="date" class="form-control" value="{{ request('date_to') }}">
        </div>

        <div class="form-group">
            <label class="form-label" for="sort">Сортировка</label>
            <select id="sort" name="sort" class="form-control">
                <option value="date" @selected(request('sort', 'date') === 'date')>По дате проведения</option>
                <option value="spots" @selected(request('sort') === 'spots')>По числу свободных мест</option>
            </select>
        </div>
    </div>

    <div class="form-actions">
        <label class="checkbox-label">
            <input type="checkbox" name="available" value="1" @checked(request()->boolean('available'))>
            <span>Только со свободными местами</span>
        </label>

        <button type="submit" class="btn btn-primary">Применить фильтры</button>
        <a href="{{ route('events.index') }}" class="btn btn-secondary">Сбросить</a>
    </div>
</form>

@if ($events->isEmpty())
    <div class="card">
        <h2>Мероприятия не найдены</h2>
        <p class="text-muted">Попробуйте изменить параметры поиска или сбросить фильтры.</p>
        <a href="{{ route('events.index') }}" class="btn btn-secondary">Показать все мероприятия</a>
    </div>
@else
    <div class="grid grid-3">
        @foreach ($events as $event)
            <article class="card">
                <img src="{{ \App\Services\EventImageService::previewUrl($event) }}" alt="{{ $event->title }}" class="card-image">

                <div class="card-header">
                    <span class="badge {{ $event->statusBadgeClass() }}">{{ $event->status->label() }}</span>
                    @if ($event->direction)
                        <span class="text-muted">{{ $event->direction->title }}</span>
                    @endif
                </div>

                @if ($captainRegistrations->has($event->id))
                    <div class="alert alert-info mb-1">
                        Ваша команда: {{ $captainRegistrations->get($event->id)->status->label() }}
                    </div>
                @endif

                <h2>{{ $event->title }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($event->description, 200) }}</p>

                <ul class="list-unstyled text-muted mb-2">
                    <li>• Дата и время: {{ $event->starts_at->timezone($timezone)->format('d.m.Y H:i') }}</li>
                    <li>• Место: {{ $event->location }}</li>
                    <li>• Места: занято {{ $event->occupiedSeatsCount() }} из {{ $event->max_participants }} (свободно {{ $event->freeSeatsCount() }})</li>
                </ul>

                <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Подробнее</a>
            </article>
        @endforeach
    </div>

    <div class="mt-2">
        {{ $events->links() }}
    </div>
@endif
@endsection
