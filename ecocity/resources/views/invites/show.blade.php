@extends('layouts.app')

@section('title', 'Приглашение в команду «' . $team->name . '» — EcoCity')

@section('content')
    <div class="card">
        <p class="text-muted mb-1">Приглашение в волонтёрскую команду</p>
        <h1>{{ $team->name }}</h1>
        <p class="text-muted">
            Капитан: {{ $team->captain?->name ?? '—' }} ·
            Участников: {{ $team->activeMembers->count() }} из {{ $maxTeamSize }}
        </p>

        @if($team->description)
            <p>{!! nl2br(e($team->description)) !!}</p>
        @endif

        @guest
            <div class="alert alert-info">
                Чтобы вступить в команду по пригласительной ссылке, войдите в систему или зарегистрируйтесь. После входа вы вернётесь на эту страницу.
            </div>
            <div class="hero-actions">
                <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                <a href="{{ route('register') }}" class="btn btn-outline">Зарегистрироваться</a>
            </div>
        @else
            @if($activeMembership && $activeMembership->team_id === $team->id)
                <div class="alert alert-info mb-2">Вы уже состоите в этой команде.</div>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-primary">Перейти на страницу команды</a>
            @elseif($activeMembership && $activeMembership->team)
                <div class="alert alert-warning mb-2">
                    Вы уже состоите в команде «{{ $activeMembership->team->name }}». Чтобы принять приглашение, сначала покиньте текущую команду.
                </div>
                <a href="{{ route('teams.show', $activeMembership->team) }}" class="btn btn-outline">Перейти в мою команду</a>
            @else
                <form method="POST" action="{{ route('invites.accept', ['token' => $token]) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Вступить в команду</button>
                </form>
            @endif
        @endguest
    </div>
@endsection
