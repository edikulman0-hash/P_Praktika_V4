@extends('layouts.app')

@section('title', 'Экологические мероприятия — EcoCity')
@section('meta_description', 'Расписание городских субботников, акций по очистке берегов рек и озеленению территорий EcoCity.')

@section('content')
    <section class="mb-3">
        <h1>Экологические мероприятия</h1>
        <p class="text-muted">Выберите направление или найдите мероприятие по названию и месту проведения.</p>

        <form method="GET" action="{{ route('events.index') }}" class="filter-bar">
            <div class="form-group">
                <label class="form-label" for="q">Поиск</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Название или локация"
                    class="form-control"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="direction">Направление</label>
                <select id="direction" name="direction" class="form-control">
                    <option value="">Все направления</option>
                    @foreach($directions as $direction)
                        <option value="{{ $direction->slug }}" {{ request('direction') === $direction->slug ? 'selected' : '' }}>
                            {{ $direction->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Применить</button>

            @if(request()->hasAny(['q', 'direction']))
                <a href="{{ route('events.index') }}" class="btn btn-ghost">Сбросить</a>
            @endif
        </form>

        <div class="grid-2">
            @forelse($events as $event)
                @php
                    $occupied = (int) ($event->confirmed_participants_sum ?? 0);
                    $free = max(0, $event->max_participants - $occupied);
                @endphp
                <article class="card">
                    @if($event->image_path)
                        <img src="{{ asset($event->image_path) }}" alt="{{ $event->title }}" class="card-image">
                    @endif
                    <div class="text-muted">{{ $event->direction?->title }} · {{ $event->status->label() }}</div>
                    <h2>{{ $event->title }}</h2>
                    <p class="text-muted">
                        {{ $event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }} · {{ $event->location }}
                    </p>
                    <p>Свободно мест: {{ $free }} из {{ $event->max_participants }}</p>
                    <a class="btn btn-outline btn-sm" href="{{ route('events.show', $event) }}">Открыть карточку</a>
                </article>
            @empty
                <div class="card">
                    <p class="mb-0">По выбранным параметрам мероприятий не найдено.</p>
                </div>
            @endforelse
        </div>

        @if(method_exists($events, 'links'))
            <div class="pagination-wrap">
                {{ $events->links() }}
            </div>
        @endif
    </section>
@endsection
