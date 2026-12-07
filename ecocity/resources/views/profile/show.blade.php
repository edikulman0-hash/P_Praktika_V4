@extends('layouts.app')

@section('title', 'Личный профиль — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Личный профиль</h1>
            <p class="text-muted mb-0">
                Роль: {{ $user->role->label() }} ·
                Дата регистрации: {{ $user->created_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}
            </p>
        </div>
    </div>

    <div class="grid-2 mb-3">
        <div class="card">
            <h2>Контактные данные</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="name">Имя</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="form-control @error('name') is-invalid @enderror"
                        @error('name') aria-describedby="name_error" @enderror
                    >
                    @error('name')
                        <div id="name_error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Электронная почта</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        class="form-control @error('email') is-invalid @enderror"
                        @error('email') aria-describedby="email_error" @enderror
                    >
                    @error('email')
                        <div id="email_error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Телефон</label>
                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        required
                        class="form-control @error('phone') is-invalid @enderror"
                        @error('phone') aria-describedby="phone_error" @enderror
                    >
                    <div class="form-hint">Сохранённый формат: {{ $user->formattedPhone() }}</div>
                    @error('phone')
                        <div id="phone_error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="hero-actions">
                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    <a href="{{ route('profile.password') }}" class="btn btn-outline">Сменить пароль</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Команда и статистика участия</h2>
            <p>
                Текущая команда:
                @if($user->activeMembership && $user->activeMembership->team)
                    <a href="{{ route('teams.show', $user->activeMembership->team) }}">{{ $user->activeMembership->team->name }}</a>
                @else
                    <span class="text-muted">не состоит в команде</span>
                @endif
            </p>
            <p class="mb-0">
                Посещено завершённых мероприятий: <strong>{{ $attendedCount }} из {{ $totalCompletedCount }}</strong>
            </p>
        </div>
    </div>

    <div class="card mb-3">
        <h2>История членства в командах</h2>
        @if($user->memberships->isEmpty())
            <p class="text-muted mb-0">История участия в командах пока пуста.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Команда</th>
                            <th>Роль</th>
                            <th>Вступление</th>
                            <th>Выход</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->memberships as $membership)
                            <tr>
                                <td>
                                    @if($membership->team)
                                        <a href="{{ route('teams.show', $membership->team) }}">{{ $membership->team->name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $membership->is_captain ? 'Капитан' : 'Участник' }}</td>
                                <td>{{ $membership->joined_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') ?? '—' }}</td>
                                <td>
                                    @if($membership->left_at)
                                        {{ $membership->left_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}
                                        @if($membership->leave_reason)
                                            <div class="form-hint">{{ $membership->leave_reason }}</div>
                                        @endif
                                    @else
                                        <span class="badge">Активен</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Мои мероприятия</h2>
        @if($user->registrationMemberships->isEmpty())
            <p class="text-muted mb-0">Вы ещё не участвовали в мероприятиях в составе команд.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Мероприятие</th>
                            <th>Дата (Asia/Almaty)</th>
                            <th>Команда</th>
                            <th>Статус регистрации</th>
                            <th>Присутствие</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->registrationMemberships as $regMember)
                            @if($regMember->registration?->event)
                                <tr>
                                    <td>
                                        <a href="{{ route('events.show', $regMember->registration->event) }}">{{ $regMember->registration->event->title }}</a>
                                    </td>
                                    <td>{{ $regMember->registration->event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                                    <td>{{ $regMember->registration->team?->name ?? '—' }}</td>
                                    <td>{{ $regMember->registration->status->label() }}</td>
                                    <td>
                                        @if($regMember->attended === true)
                                            <span class="badge">Присутствовал</span>
                                        @elseif($regMember->attended === false)
                                            <span class="badge badge-muted">Отсутствовал</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
