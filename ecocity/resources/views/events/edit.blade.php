@extends('layouts.app')

@section('title', 'Редактирование мероприятия — EcoCity')
@section('meta_description', 'Редактирование экологического мероприятия EcoCity.')

@section('content')
<div class="mb-2">
    <a class="btn btn-ghost btn-sm" href="{{ route('events.show', $event) }}">← Вернуться к мероприятию</a>
</div>

<div class="card">
    <div class="card-header">
        <h1>Редактировать мероприятие</h1>
        <span class="badge {{ $event->statusBadgeClass() }}">{{ $event->status->label() }}</span>
    </div>

    @if ($isClosed)
        <div class="alert alert-warning mb-2">
            Регистрация на мероприятие закрыта: изменение даты и времени проведения, а также максимального количества участников недоступно.
        </div>
    @endif

    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $event->version) }}">

        @error('version')
            <div class="alert alert-danger mb-2">{{ $message }}</div>
        @enderror

        <div class="form-group">
            <label class="form-label" for="title">Название мероприятия *</label>
            <input
                id="title"
                name="title"
                type="text"
                class="form-control @error('title') is-invalid @enderror"
                value="{{ old('title', $event->title) }}"
                minlength="5"
                maxlength="150"
                required
                @error('title') aria-describedby="title-error" @enderror
            >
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
                @foreach ($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) old('direction_id', $event->direction_id) === (string) $direction->id)>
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
            >{{ old('description', $event->description) }}</textarea>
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
                    value="{{ old('starts_at', $startsAtLocal) }}"
                    @disabled($isClosed)
                    @required(! $isClosed)
                >
                @error('starts_at')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="ends_at">Дата и время окончания ({{ $timezone }}) *</label>
                <input
                    id="ends_at"
                    name="ends_at"
                    type="datetime-local"
                    class="form-control @error('ends_at') is-invalid @enderror"
                    value="{{ old('ends_at', $endsAtLocal) }}"
                    @disabled($isClosed)
                    @required(! $isClosed)
                >
                @error('ends_at')
                    <span class="form-error">{{ $message }}</span>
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
                    value="{{ old('location', $event->location) }}"
                    maxlength="255"
                    required
                >
                @error('location')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_participants">Максимум участников *</label>
                <input
                    id="max_participants"
                    name="max_participants"
                    type="number"
                    class="form-control @error('max_participants') is-invalid @enderror"
                    value="{{ old('max_participants', $event->max_participants) }}"
                    min="{{ $minTeamSize }}"
                    max="1000"
                    @disabled($isClosed)
                    @required(! $isClosed)
                >
                @error('max_participants')
                    <span class="form-error">{{ $message }}</span>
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
                    value="{{ old('registration_starts_at', $regStartsAtLocal) }}"
                    required
                >
                @error('registration_starts_at')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="registration_ends_at">Окончание регистрации ({{ $timezone }}) *</label>
                <input
                    id="registration_ends_at"
                    name="registration_ends_at"
                    type="datetime-local"
                    class="form-control @error('registration_ends_at') is-invalid @enderror"
                    value="{{ old('registration_ends_at', $regEndsAtLocal) }}"
                    required
                >
                @error('registration_ends_at')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="image">Изображение мероприятия</label>
            @if ($event->image_path)
                <div class="mb-1">
                    <img src="{{ \App\Services\EventImageService::previewUrl($event) }}" alt="Текущая обложка" class="event-preview-img">
                </div>
                <label class="checkbox-label mb-1">
                    <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                    <span>Удалить изображение</span>
                </label>
            @endif
            <input
                id="image"
                name="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="form-control @error('image') is-invalid @enderror"
            >
            <span class="form-hint">JPEG, PNG или WebP, не более 2 МБ, минимум 800×450 px (обрезается до 16:9).</span>
            @error('image')
                <span class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection
