@extends('layouts.app')

@section('title', 'Как стать волонтёром — EcoCity')
@section('meta_description', 'Пошаговая инструкция и форма предварительной заявки волонтёра платформы EcoCity.')

@section('content')
    <div class="card mb-3">
        <div class="hero-grid">
            <div>
                <h1>Как стать волонтёром EcoCity</h1>
                <p>
                    Стать частью экологического движения может каждый житель города старше 16 лет. Вы можете участвовать
                    индивидуально или вместе с друзьями, коллегами и одногруппниками в составе команды.
                </p>
                <div class="grid-2 mt-2">
                    <div>
                        <h3>1. Подайте заявку</h3>
                        <p class="text-muted mb-0">Заполните анкету волонтёра или зарегистрируйте учётную запись на сайте.</p>
                    </div>
                    <div>
                        <h3>2. Выберите команду</h3>
                        <p class="text-muted mb-0">Вступите в существующую команду или создайте собственную от 2 человек.</p>
                    </div>
                </div>
            </div>
            <div>
                <img src="{{ asset('assets/images/volunteer.jpg') }}" alt="Волонтёр EcoCity" class="hero-image">
            </div>
        </div>
    </div>

    @guest
        <div class="card auth-box">
            <h2>Предварительная заявка волонтёра</h2>
            <p class="text-muted mb-2">
                После одобрения заявки администратором на вашу электронную почту придёт письмо с данными для входа.
            </p>

            <form method="POST" action="{{ route('volunteer.store') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label class="form-label" for="full_name">ФИО</label>
                    <input
                        id="full_name"
                        type="text"
                        name="full_name"
                        value="{{ old('full_name') }}"
                        class="form-control @error('full_name') is-invalid @enderror"
                        @error('full_name') aria-describedby="full_name_error" @enderror
                        required
                    >
                    @error('full_name')
                        <span id="full_name_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Электронная почта</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        @error('email') aria-describedby="email_error" @enderror
                        required
                    >
                    @error('email')
                        <span id="email_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Телефон</label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        placeholder="+7 (701) 123-45-67"
                        class="form-control @error('phone') is-invalid @enderror"
                        @error('phone') aria-describedby="phone_error" @enderror
                        required
                    >
                    @error('phone')
                        <span id="phone_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="participation_format">Формат участия</label>
                    <select
                        id="participation_format"
                        name="participation_format"
                        class="form-control @error('participation_format') is-invalid @enderror"
                        @error('participation_format') aria-describedby="format_error" @enderror
                        required
                    >
                        @foreach($formats as $format)
                            <option value="{{ $format->value }}" {{ old('participation_format', 'individual') === $format->value ? 'selected' : '' }}>
                                {{ $format->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('participation_format')
                        <span id="format_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="team_name">Название команды (если выбран формат «В составе команды»)</label>
                    <input
                        id="team_name"
                        type="text"
                        name="team_name"
                        value="{{ old('team_name') }}"
                        class="form-control @error('team_name') is-invalid @enderror"
                        @error('team_name') aria-describedby="team_name_error" @enderror
                    >
                    @error('team_name')
                        <span id="team_name_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="direction_id">Предпочитаемое направление деятельности</label>
                    <select
                        id="direction_id"
                        name="direction_id"
                        class="form-control @error('direction_id') is-invalid @enderror"
                        @error('direction_id') aria-describedby="direction_error" @enderror
                        required
                    >
                        <option value="">Выберите направление</option>
                        @foreach($directions as $direction)
                            <option value="{{ $direction->id }}" {{ (string) old('direction_id') === (string) $direction->id ? 'selected' : '' }}>
                                {{ $direction->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('direction_id')
                        <span id="direction_error" class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="preferred_time">Удобное время участия (необязательно)</label>
                    <select id="preferred_time" name="preferred_time" class="form-control">
                        <option value="">Не важно</option>
                        @foreach($preferredTimes as $time)
                            <option value="{{ $time->value }}" {{ old('preferred_time') === $time->value ? 'selected' : '' }}>
                                {{ $time->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input
                            id="personal_data_agreed"
                            type="checkbox"
                            name="personal_data_agreed"
                            value="1"
                            {{ old('personal_data_agreed') ? 'checked' : '' }}
                            required
                        >
                        <span>Я согласен на обработку персональных данных</span>
                    </label>
                    @error('personal_data_agreed')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">Отправить заявку</button>
            </form>
        </div>
    @else
        <div class="card">
            <h2>Вы уже авторизованы в системе</h2>
            <p class="text-muted">
                Форма предварительной заявки предназначена для новых участников без учётной записи.
                Вы можете сразу перейти к просмотру мероприятий или в свой профиль.
            </p>
            <div class="section-header mb-0">
                <a class="btn btn-primary" href="{{ route('events.index') }}">Перейти к мероприятиям</a>
                <a class="btn btn-outline" href="{{ route('profile.show') }}">Мой профиль</a>
            </div>
        </div>
    @endguest
@endsection
