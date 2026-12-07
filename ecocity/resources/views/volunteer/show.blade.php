@extends('layouts.app')

@section('title', 'Стать волонтёром — EcoCity')

@section('content')
<div class="section-header">
    <div>
        <h1>Стать волонтёром</h1>
        <p class="form-hint">Заполните анкету участника экологических инициатив EcoCity.</p>
    </div>
</div>

<div class="card">
    <form method="POST" action="{{ route('volunteer.store') }}" class="form-grid">
        @csrf

        <div class="sr-only" aria-hidden="true">
            <label for="website">Сайт</label>
            <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="form-group">
            <label for="full_name" class="form-label">Имя и фамилия</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                value="{{ old('full_name') }}"
                class="form-control @error('full_name') is-invalid @enderror"
                @error('full_name') aria-describedby="full_name_error" @enderror
                required
            >
            @error('full_name')
                <div id="full_name_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Электронная почта</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror"
                @error('email') aria-describedby="email_error" @enderror
                required
            >
            @error('email')
                <div id="email_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="phone" class="form-label">Телефон</label>
            <input
                type="text"
                id="phone"
                name="phone"
                value="{{ old('phone') }}"
                class="form-control @error('phone') is-invalid @enderror"
                @error('phone') aria-describedby="phone_error" @enderror
                placeholder="+77011234567"
                required
            >
            @error('phone')
                <div id="phone_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="direction_id" class="form-label">Направление деятельности</label>
            <select
                id="direction_id"
                name="direction_id"
                class="form-control @error('direction_id') is-invalid @enderror"
                @error('direction_id') aria-describedby="direction_id_error" @enderror
                required
            >
                <option value="">Выберите направление</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>
                        {{ $direction->title }}
                    </option>
                @endforeach
            </select>
            @error('direction_id')
                <div id="direction_id_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="participation_format" class="form-label">Формат участия</label>
            <select
                id="participation_format"
                name="participation_format"
                class="form-control @error('participation_format') is-invalid @enderror"
                @error('participation_format') aria-describedby="participation_format_error" @enderror
                required
            >
                @foreach(\App\Enums\ParticipationFormat::cases() as $format)
                    <option value="{{ $format->value }}" @selected(old('participation_format', \App\Enums\ParticipationFormat::Individual->value) === $format->value)>
                        {{ $format->label() }}
                    </option>
                @endforeach
            </select>
            @error('participation_format')
                <div id="participation_format_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="team_name" class="form-label">Название команды (если командный формат)</label>
            <input
                type="text"
                id="team_name"
                name="team_name"
                value="{{ old('team_name') }}"
                class="form-control @error('team_name') is-invalid @enderror"
                @error('team_name') aria-describedby="team_name_error" @enderror
            >
            @error('team_name')
                <div id="team_name_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="preferred_time" class="form-label">Предпочтительное время</label>
            <select
                id="preferred_time"
                name="preferred_time"
                class="form-control @error('preferred_time') is-invalid @enderror"
                @error('preferred_time') aria-describedby="preferred_time_error" @enderror
            >
                <option value="">Не указано</option>
                @foreach(\App\Enums\PreferredTime::cases() as $timeSlot)
                    <option value="{{ $timeSlot->value }}" @selected(old('preferred_time') === $timeSlot->value)>
                        {{ $timeSlot->label() }}
                    </option>
                @endforeach
            </select>
            @error('preferred_time')
                <div id="preferred_time_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-check">
                <input
                    type="checkbox"
                    name="personal_data_agreed"
                    value="1"
                    @checked(old('personal_data_agreed'))
                    @error('personal_data_agreed') aria-describedby="personal_data_agreed_error" @enderror
                    required
                >
                <span>Я согласен на обработку персональных данных</span>
            </label>
            @error('personal_data_agreed')
                <div id="personal_data_agreed_error" class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Отправить заявку</button>
        </div>
    </form>
</div>
@endsection
