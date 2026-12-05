@extends('layouts.app')

@section('title', $team->name . ' — Команда EcoCity')

@section('content')
    <div class="mb-2">
        <a href="{{ route('teams.index') }}" class="btn btn-ghost btn-sm">← К списку команд</a>
    </div>

    @if(session('generated_invite_url'))
        <div class="alert alert-success" role="status">
            <div><strong>Пригласительная ссылка создана (показывается только один раз):</strong></div>
            <div class="mt-1"><code>{{ session('generated_invite_url') }}</code></div>
        </div>
    @endif

    <section class="card mb-3">
        <div class="section-header">
            <div>
                <div class="text-muted">
                    Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong> ·
                    Участников: <strong>{{ $team->activeMembers->count() }} из {{ $maxTeamSize }}</strong>
                    @if($team->isDisbanded())
                        · <span class="badge badge-muted">Расформирована {{ $team->disbanded_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</span>
                    @endif
                </div>
                <h1 class="mb-0 mt-1">{{ $team->name }}</h1>
            </div>

            <div class="hero-actions">
                @if($isCaptain)
                    <a href="{{ route('teams.edit', $team) }}" class="btn btn-outline btn-sm">Редактировать</a>
                    <form method="POST" action="{{ route('teams.disband', $team) }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Расформировать команду</button>
                    </form>
                @endif

                @can('leave', $team)
                    <form method="POST" action="{{ route('teams.leave', $team) }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Выйти из команды</button>
                    </form>
                @endcan
            </div>
        </div>

        @if($team->description)
            <div class="mt-2">{!! nl2br(e($team->description)) !!}</div>
        @else
            <p class="text-muted mt-2 mb-0">Описание команды пока не заполнено.</p>
        @endif

        @if(! $isCaptain && ! $isAdmin && ! $team->isDisbanded())
            <div class="mt-3">
                @if($userPendingRequest)
                    <div class="alert alert-warning mb-0">
                        <div>Ваша заявка на вступление отправлена ({{ $userPendingRequest->created_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}) и ожидает решения капитана.</div>
                        <form method="POST" action="{{ route('join-requests.withdraw', $userPendingRequest) }}" class="mt-1">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">Отозвать заявку</button>
                        </form>
                    </div>
                @elseif(auth()->user()->can('sendJoinRequest', $team))
                    <form method="POST" action="{{ route('teams.join-requests.store', $team) }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="message">Сопроводительное сообщение капитану (необязательно)</label>
                            <textarea
                                id="message"
                                name="message"
                                rows="2"
                                maxlength="500"
                                class="form-control @error('message') is-invalid @enderror"
                                @error('message') aria-describedby="message_error" @enderror
                            >{{ old('message') }}</textarea>
                            @error('message')
                                <span id="message_error" class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Подать заявку на вступление</button>
                    </form>
                @endif
            </div>
        @endif
    </section>

    @include('teams.partials.members')

    @if($isCaptain)
        @include('teams.partials.captain-controls')
    @endif

    @include('teams.partials.registrations')

    @if($isAdmin)
        @include('teams.partials.admin-history')
    @endif
@endsection
