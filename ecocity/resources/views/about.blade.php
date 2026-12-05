@extends('layouts.app')

@section('title', 'О компании EcoCity — Миссия и направления работы')
@section('meta_description', 'Узнайте о миссии, принципах и экологических направлениях движения EcoCity.')

@section('content')
    <section class="card mb-3">
        <h1>О компании EcoCity</h1>
        <p>
            <strong>EcoCity</strong> — городская экологическая платформа, объединяющая неравнодушных жителей,
            студенческие отряды и корпоративные волонтёрские команды для системной заботы о природе города.
        </p>
        <p class="mb-0">
            Мы берём на себя согласование площадок с городскими службами, обеспечение перчатками, мешками и
            инвентарём, организацию раздельного сбора вторсырья и учёт волонтёрского вклада каждого участника.
        </p>
    </section>

    <section class="grid-2 mb-3">
        <div class="card">
            <h2>Открытость и прозрачность</h2>
            <p class="mb-0">
                Понятные правила регистрации команд, открытая статистика мест и честный лист ожидания.
            </p>
        </div>
        <div class="card">
            <h2>Командный дух</h2>
            <p class="mb-0">
                Вместе легче убирать большие парки и набережные, поддерживать друг друга и делиться опытом.
            </p>
        </div>
        <div class="card">
            <h2>Ответственность за результат</h2>
            <p class="mb-0">
                Собранные отходы сортируются, а вторсырьё отправляется на специализированную переработку.
            </p>
        </div>
    </section>

    @if(isset($stats))
        <x-stats-block :stats="$stats" />
    @endif

    <section class="mb-3">
        <h2>Направления экологической деятельности</h2>
        <div class="grid-2">
            @foreach($directions as $direction)
                <div class="card">
                    <div class="icon-box">
                        <img src="{{ asset('assets/images/icons/' . $direction->icon . '.svg') }}" alt="">
                    </div>
                    <h3>{{ $direction->title }}</h3>
                    <p>{{ $direction->description }}</p>
                    <p class="text-muted">Опубликованных мероприятий: {{ $direction->published_events_count ?? 0 }}</p>
                    <a class="btn btn-outline btn-sm" href="{{ route('events.index', ['direction' => $direction->slug]) }}">
                        Показать мероприятия направления
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endsection
