@extends('layouts.app')

@php
    $plainDescription = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $event->description)) ?? '');
    $metaDescription = \Illuminate\Support\Str::words($plainDescription, 22, '…');
    if (mb_strlen($metaDescription) > 160) {
        $metaDescription = mb_substr($metaDescription, 0, 157).'…';
    }
    $occupied = (int) $event->confirmedRegistrations->sum('participants_count');
    $free = max(0, $event->max_participants - $occupied);
@endphp

@section('title', $event->title . ' — EcoCity')
@section('meta_description', $metaDescription)
@if($event->image_path)
    @section('og_image', asset($event->image_path))
@endif

@section('content')
    <div class="mb-2">
        <a class="btn btn-ghost btn-sm" href="{{ route('events.index') }}">← Вернуться к списку мероприятий</a>
    </div>

    <article class="card mb-3">
        @if($event->image_path)
            <img src="{{ asset($event->image_path) }}" alt="{{ $event->title }}" class="card-image">
        @endif

        <div class="text-muted">{{ $event->direction?->title }} · {{ $event->status->label() }}</div>
        <h1>{{ $event->title }}</h1>

        @if($event->cancel_reason)
            <div class="alert alert-warning" role="status">
                Мероприятие отменено. Причина: {{ $event->cancel_reason }}
            </div>
        @endif

        <p><strong>Начало:</strong> {{ $event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</p>
        <p><strong>Окончание:</strong> {{ $event->ends_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</p>
        <p><strong>Место проведения:</strong> {{ $event->location }}</p>
        <p>
            <strong>Регистрация:</strong>
            {{ $event->registration_starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }} —
            {{ $event->registration_ends_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}
        </p>
        <p><strong>Свободно мест:</strong> {{ $free }} из {{ $event->max_participants }}</p>

        <h2>Описание мероприятия</h2>
        <div>{!! nl2br(e($event->description)) !!}</div>
    </article>

    <section class="grid-2 mb-3">
        <div class="card">
            <h2>Подтверждённые команды ({{ $event->confirmedRegistrations->count() }})</h2>
            @if($event->confirmedRegistrations->isEmpty())
                <p class="text-muted mb-0">Пока ни одна команда не зарегистрирована.</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>Команда</th>
                            <th>Участников</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($event->confirmedRegistrations as $reg)
                            <tr>
                                <td>{{ $reg->team?->name ?? '—' }}</td>
                                <td>{{ $reg->participants_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card">
            <h2>Лист ожидания ({{ $event->waitlistedRegistrations->count() }})</h2>
            @if($event->waitlistedRegistrations->isEmpty())
                <p class="text-muted mb-0">Лист ожидания пуст.</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>Позиция</th>
                            <th>Команда</th>
                            <th>Участников</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($event->waitlistedRegistrations as $reg)
                            <tr>
                                <td>#{{ $reg->waitlist_position }}</td>
                                <td>{{ $reg->team?->name ?? '—' }}</td>
                                <td>{{ $reg->participants_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
