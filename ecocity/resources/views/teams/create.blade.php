@extends('layouts.app')

@section('title', 'Создание команды — EcoCity')

@section('content')
    <div class="mb-2">
        <a href="{{ route('teams.index') }}" class="btn btn-ghost btn-sm">← Назад к списку команд</a>
    </div>

    <div class="card auth-box">
        <h1>Создание новой команды</h1>
        <p class="text-muted">После создания команды вы автоматически станете её капитаном.</p>

        <form method="POST" action="{{ route('teams.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Название команды</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    minlength="3"
                    maxlength="50"
                    class="form-control @error('name') is-invalid @enderror"
                    @error('name') aria-describedby="name_error" @enderror
                    required
                >
                <span class="form-hint">От 3 до 50 символов. Уникально среди действующих команд.</span>
                @error('name')
                    <span id="name_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Описание команды (необязательно)</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    class="form-control @error('description') is-invalid @enderror"
                    @error('description') aria-describedby="description_error" @enderror
                >{{ old('description') }}</textarea>
                @error('description')
                    <span id="description_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="hero-actions">
                <button type="submit" class="btn btn-primary">Создать команду</button>
                <a href="{{ route('teams.index') }}" class="btn btn-ghost">Отмена</a>
            </div>
        </form>
    </div>
@endsection
