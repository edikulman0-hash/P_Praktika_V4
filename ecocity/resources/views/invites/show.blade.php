@extends('layouts.app')

@section('title', 'Приглашение в команду «' . $team->name . '» — EcoCity')

@section('content')
    <div class="card auth-box">
        <div class="text-muted">Приглашение в волонтёрскую команду</div>
        <h1 class="mt-1">{{ $team->name }}</h1>

        <p class="mb-1">Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong></p>
        <p class="mb-2">Участников: <strong>{{ $team->activeMembers->count() }} из {{ $maxTeamSize }}</strong></p>

        @if($team->description)
            <div class="mb-3">{!! nl2br(e($team->description)) !!}</div>
        @endif

        @guest
            <div class="alert alert-warning" role="status">
                Чтобы вступить в команду по пригласительной ссылке, войдите в систему или зарегистрируйтесь. После входа вы вернётесь на эту страницу.
            </div>
            <div class="hero-actions">
                <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
                <a href="{{ route('register') }}" class="btn btn-outline">Зарегистрироваться</a>
            </div>
        @else
            @php
                $activeMembership = auth()->user()->activeMembership;
            @endphp

            @if($activeMembership && $activeMembership->team_id === $team->id)
                <div class="alert alert-success" role="status">Вы уже состоите в этой команде.</div>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-primary">Перейти на страницу команды</a>
            @elseif($activeMembership && $activeMembership->team)
                <div class="alert alert-danger" role="alert">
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
