@extends('layouts.app')

@section('title', 'Создание мероприятия — EcoCity')
@section('meta_description', 'Создание нового экологического мероприятия EcoCity.')

@section('content')
<div class="mb-2">
    <a class="btn btn-ghost btn-sm" href="{{ route('events.index') }}">← Вернуться к списку мероприятий</a>
</div>

<div class="card">
    <h1>Создать мероприятие</h1>
    <p class="text-muted">После создания мероприятие сохраняется в статусе «Черновик» и не отображается обычным пользователям до публикации.</p>

    <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="form-group">
            <label class="form-label" for="title">Название мероприятия *</label>
            <input
                id="title"
                name="title"
                type="text"
                class="form-control @error('title') is-invalid @enderror"
                value="{{ old('title') }}"
                minlength="5"
                maxlength="150"
                required
                @error('title') aria-describedby="title-error" @enderror
            >
            <span class="form-hint">От 5 до 150 символов.</span>
            @error('title')
                <span id="title-error" class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="direction_id">Направление деятельности *</label>
            <select
                id="direction_id"
                name="direction_id"
                class="form-control @error('direction_id') is-invalid @enderror"
                required
                @error('direction_id') aria-describedby="direction-error" @enderror
            >
                <option value="">— Выберите направление —</option>
                @foreach ($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>
                        {{ $direction->title }}
                    </option>
                @endforeach
            </select>
            @error('direction_id')
                <span id="direction-error" class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Описание мероприятия *</label>
            <textarea
                id="description"
                name="description"
                rows="6"
                class="form-control @error('description') is-invalid @enderror"
                minlength="50"
                maxlength="10000"
                required
                @error('description') aria-describedby="description-error" @enderror
            >{{ old('description') }}</textarea>
            <span class="form-hint">Подробно опишите задачи волонтёров, место сбора и необходимый инвентарь (от 50 до 10 000 символов).</span>
            @error('description')
                <span id="description-error" class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="starts_at">Дата и время начала ({{ $timezone }}) *</label>
                <input
                    id="starts_at"
                    name="starts_at"
                    type="datetime-local"
                    class="form-control @error('starts_at') is-invalid @enderror"
                    value="{{ old('starts_at') }}"
                    required
                    @error('starts_at') aria-describedby="starts_at-error" @enderror
                >
                @error('starts_at')
                    <span id="starts_at-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="ends_at">Дата и время окончания ({{ $timezone }}) *</label>
                <input
                    id="ends_at"
                    name="ends_at"
                    type="datetime-local"
                    class="form-control @error('ends_at') is-invalid @enderror"
                    value="{{ old('ends_at') }}"
                    required
                    @error('ends_at') aria-describedby="ends_at-error" @enderror
                >
                <span class="form-hint">Позже начала, длительность не более 12 часов.</span>
                @error('ends_at')
                    <span id="ends_at-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="location">Адрес места проведения *</label>
                <input
                    id="location"
                    name="location"
                    type="text"
                    class="form-control @error('location') is-invalid @enderror"
                    value="{{ old('location') }}"
                    maxlength="255"
                    required
                    @error('location') aria-describedby="location-error" @enderror
                >
                @error('location')
                    <span id="location-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_participants">Максимум участников *</label>
                <input
                    id="max_participants"
                    name="max_participants"
                    type="number"
                    class="form-control @error('max_participants') is-invalid @enderror"
                    value="{{ old('max_participants', 30) }}"
                    min="{{ $minTeamSize }}"
                    max="1000"
                    required
                    @error('max_participants') aria-describedby="max_participants-error" @enderror
                >
                <span class="form-hint">От {{ $minTeamSize }} до 1000 человек.</span>
                @error('max_participants')
                    <span id="max_participants-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="registration_starts_at">Начало регистрации ({{ $timezone }}) *</label>
                <input
                    id="registration_starts_at"
                    name="registration_starts_at"
                    type="datetime-local"
                    class="form-control @error('registration_starts_at') is-invalid @enderror"
                    value="{{ old('registration_starts_at') }}"
                    required
                    @error('registration_starts_at') aria-describedby="registration_starts_at-error" @enderror
                >
                @error('registration_starts_at')
                    <span id="registration_starts_at-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_ends_at">Окончание регистрации ({{ $timezone }}) *</label>
                <input
                    id="registration_ends_at"
                    name="registration_ends_at"
                    type="datetime-local"
                    class="form-control @error('registration_ends_at') is-invalid @enderror"
                    value="{{ old('registration_ends_at') }}"
                    required
                    @error('registration_ends_at') aria-describedby="registration_ends_at-error" @enderror
                >
                <span class="form-hint">Не раньше начала регистрации и не позже начала мероприятия.</span>
                @error('registration_ends_at')
                    <span id="registration_ends_at-error" class="form-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="image">Обложка мероприятия (необязательно)</label>
            <input
                id="image"
                name="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="form-control @error('image') is-invalid @enderror"
                @error('image') aria-describedby="image-error" @enderror
            >
            <span class="form-hint">JPEG, PNG или WebP, не более 2 МБ, минимум 800×450 px (обрезается до 16:9).</span>
            @error('image')
                <span id="image-error" class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Сохранить черновик</button>
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection
