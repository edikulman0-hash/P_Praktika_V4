@extends('layouts.app')

@section('title', 'Личный профиль — EcoCity')

@section('content')
    <div class="grid-2 mb-3">
        <div class="card">
            <h1>Личный профиль</h1>
            <p class="text-muted">
                Роль: {{ $user->role->label() }} ·
                Дата регистрации: {{ $user->created_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}
            </p>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="name">Имя</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Электронная почта</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Телефон</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>
                    <span class="form-hint">Сохранённый формат: {{ $user->formattedPhone() }}</span>
                    @error('phone')
                        <span class="form-error">{{ $message }}</span>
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
                    <strong>{{ $user->activeMembership->team->name }}</strong>
                    <span class="badge badge-muted">{{ $user->activeMembership->is_captain ? 'Капитан' : 'Участник' }}</span>
                @else
                    <span class="text-muted">Вы не состоите в команде</span>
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
                            <th>Статус</th>
                            <th>Вступление</th>
                            <th>Выход</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->memberships as $membership)
                            <tr>
                                <td>{{ $membership->team?->name ?? '—' }}</td>
                                <td>{{ $membership->is_captain ? 'Капитан' : 'Участник' }}</td>
                                <td>{{ $membership->joined_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                                <td>
                                    @if($membership->left_at)
                                        {{ $membership->left_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}
                                        @if($membership->leave_reason)
                                            <div class="form-hint">{{ $membership->leave_reason }}</div>
                                        @endif
                                    @else
                                        <span class="text-muted">Активен</span>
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
                            @php
                                $reg = $regMember->registration;
                                $event = $reg?->event;
                            @endphp
                            @if($event)
                                <tr>
                                    <td>{{ $event->title }}</td>
                                    <td>{{ $event->starts_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                                    <td>{{ $reg->team?->name ?? '—' }}</td>
                                    <td>{{ $reg->status->label() }}</td>
                                    <td>
                                        @if($regMember->attended === true)
                                            <span class="badge">Посетил</span>
                                        @elseif($regMember->attended === false)
                                            <span class="badge badge-muted">Не был</span>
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
