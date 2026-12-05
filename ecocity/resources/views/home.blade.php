@extends('layouts.app')

@section('title', 'EcoCity — Экологические субботники и волонтёрское движение')

@section('content')
    <section class="hero">
        <h1>Сделаем наш город чище и зеленее вместе</h1>
        <p>EcoCity объединяет активных жителей и волонтёрские команды для уборки парков, берегов рек, городских улиц и озеленения территорий.</p>
        <div class="hero-actions">
            @guest
                <a class="btn btn-hero-white" href="{{ route('register') }}">Стать волонтёром</a>
                <a class="btn btn-outline" href="{{ route('login') }}">Войти в аккаунт</a>
            @else
                <a class="btn btn-hero-white" href="{{ route('profile.show') }}">Перейти в личный кабинет</a>
            @endguest
        </div>
    </section>

    <section class="grid-3 mb-3">
        <div class="card">
            <div class="stat-value">{{ $stats['volunteers'] }}</div>
            <div class="text-muted mt-1">Активных волонтёров</div>
        </div>
        <div class="card">
            <div class="stat-value">{{ $stats['teams'] }}</div>
            <div class="text-muted mt-1">Действующих команд</div>
        </div>
        <div class="card">
            <div class="stat-value">{{ $stats['events'] }}</div>
            <div class="text-muted mt-1">Проведённых и открытых акций</div>
        </div>
    </section>

    <section class="mb-3">
        <h2 class="mb-2">Направления деятельности</h2>
        <div class="grid-2">
            @foreach($directions as $direction)
                <article class="card">
                    <h3>{{ $direction->title }}</h3>
                    <p class="text-muted mt-1 mb-0">{{ $direction->description }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section>
        <h2 class="mb-2">Ближайшие мероприятия</h2>
        <div class="grid-3">
            @forelse($upcomingEvents as $event)
                <article class="card">
                    <span class="badge badge-muted mb-1">{{ $event->direction?->title }}</span>
                    <h3>{{ $event->title }}</h3>
                    <p class="text-muted mb-1">{{ $event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</p>
                    <p class="text-muted mb-1">{{ $event->location }}</p>
                    <p class="text-muted mb-0">Лимит: {{ $event->max_participants }} чел.</p>
                </article>
            @empty
                <div class="card">
                    <p class="text-muted mb-0">Открытых мероприятий пока нет.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection
