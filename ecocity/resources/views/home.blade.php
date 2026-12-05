@extends('layouts.app')

@section('title', 'EcoCity — Экологические субботники и волонтёрское движение')
@section('meta_description', 'EcoCity объединяет волонтёров и команды для уборки парков, берегов рек, улиц и озеленения города.')

@section('content')
    <section class="card mb-3">
        <div class="hero-grid">
            <div>
                <h1>Сделаем наш город чище и зеленее вместе</h1>
                <p>
                    EcoCity организует городские субботники, очистку берегов водоёмов и высадку деревьев.
                    Присоединяйтесь индивидуально или создайте свою волонтёрскую команду!
                </p>
                <div class="section-header">
                    @guest
                        <a class="btn btn-primary" href="{{ route('volunteer.show') }}">Стать волонтёром</a>
                        <a class="btn btn-outline" href="{{ route('events.index') }}">Смотреть мероприятия</a>
                    @else
                        @php
                            $currentUser = auth()->user();
                            $activeTeam = $currentUser->activeMembership?->team;
                        @endphp

                        @if(method_exists($currentUser, 'isAdmin') && $currentUser->isAdmin())
                            <a class="btn btn-primary" href="{{ route('events.index') }}">Управление мероприятиями</a>
                        @elseif(! $activeTeam)
                            <a class="btn btn-primary" href="{{ route('teams.index') }}">Найти команду</a>
                            <a class="btn btn-outline" href="{{ route('events.index') }}">Смотреть мероприятия</a>
                        @elseif(!empty($nextTeamEvent))
                            <a class="btn btn-primary" href="{{ route('events.show', $nextTeamEvent) }}">
                                Ближайшее мероприятие команды: {{ $nextTeamEvent->title }}
                            </a>
                        @else
                            <a class="btn btn-primary" href="{{ route('events.index') }}">Выбрать мероприятие для команды</a>
                        @endif
                    @endguest
                </div>
            </div>
            <div>
                <img src="{{ asset('assets/images/hero.jpg') }}" alt="Волонтёры EcoCity на городском субботнике" class="hero-image">
            </div>
        </div>
    </section>

    <section class="grid-2 mb-3">
        <div class="card">
            <h2>Наша миссия</h2>
            <p class="mb-0">
                Мы формируем культуру бережного отношения к городской среде и помогаем жителям объединяться в дружные
                команды для реальных экологических дел с прозрачной организацией и поддержкой инвентарём.
            </p>
        </div>
        <div class="card">
            <h2>Преимущества участия</h2>
            <p class="mb-0">
                Готовый инвентарь и координация на площадке, командный рейтинг и подтверждённая история участия в
                мероприятиях, вклад в чистоту парков, рек и дворов родного города.
            </p>
        </div>
    </section>

    @if(isset($stats))
        <x-stats-block :stats="$stats" />
    @endif

    <section class="mb-3">
        <div class="section-header">
            <h2 class="mb-0">Направления деятельности</h2>
            <a class="btn btn-ghost btn-sm" href="{{ route('about') }}">Подробнее о компании →</a>
        </div>

        <div class="grid-2">
            @foreach($directions as $direction)
                <div class="card">
                    <div class="icon-box">
                        <img src="{{ asset('assets/images/' . $direction->icon . '.svg') }}" alt="">
                    </div>
                    <h3>{{ $direction->title }}</h3>
                    <p>{{ $direction->description }}</p>
                    <a class="btn btn-outline btn-sm" href="{{ route('events.index', ['direction' => $direction->slug]) }}">
                        Мероприятия направления →
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mb-3">
        <div class="section-header">
            <h2 class="mb-0">Экологические мероприятия</h2>
            <a class="btn btn-outline btn-sm" href="{{ route('events.index') }}">Все мероприятия</a>
        </div>

        <div class="grid-2">
            @forelse($upcomingEvents as $event)
                @php
                    $occupied = (int) ($event->confirmed_participants_sum ?? 0);
                    $free = max(0, $event->max_participants - $occupied);
                @endphp
                <article class="card">
                    @if($event->image_path)
                        <img src="{{ asset($event->image_path) }}" alt="{{ $event->title }}" class="card-image">
                    @endif
                    <div class="text-muted">{{ $event->direction?->title }} · {{ $event->status->label() }}</div>
                    <h3>{{ $event->title }}</h3>
                    <p class="text-muted">
                        {{ $event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }} · {{ $event->location }}
                    </p>
                    <p>Свободно мест: {{ $free }} из {{ $event->max_participants }}</p>
                    <a class="btn btn-primary btn-sm" href="{{ route('events.show', $event) }}">Подробнее</a>
                </article>
            @empty
                <div class="card">
                    <p class="mb-0">В ближайшее время новых открытых мероприятий не запланировано.</p>
                </div>
            @endforelse
        </div>
    </section>

    @guest
        <section class="cta-banner">
            <div>
                <h2>Хотите присоединиться к движению EcoCity?</h2>
                <p class="text-muted mb-0">
                    Оставьте заявку волонтёра или создайте учётную запись прямо сейчас.
                </p>
            </div>
            <div class="section-header mb-0">
                <a class="btn btn-primary" href="{{ route('volunteer.show') }}">Стать волонтёром</a>
                <a class="btn btn-outline" href="{{ route('register') }}">Быстрая регистрация</a>
            </div>
        </section>
    @endguest
@endsection
