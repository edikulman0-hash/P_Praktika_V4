@extends('layouts.app')

@section('title', 'Редактирование команды — EcoCity')

@section('content')
    <div class="mb-2">
        <a href="{{ route('teams.show', $team) }}" class="btn btn-ghost btn-sm">← Вернуться к команде</a>
    </div>

    <div class="card auth-box">
        <h1>Редактирование команды</h1>
        <p class="text-muted">Измените название или описание вашей команды.</p>

        <form method="POST" action="{{ route('teams.update', $team) }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">Название команды</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $team->name) }}"
                    minlength="3"
                    maxlength="50"
                    class="form-control @error('name') is-invalid @enderror"
                    @error('name') aria-describedby="name_error" @enderror
                    required
                >
                @error('name')
                    <span id="name_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Описание команды</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    class="form-control @error('description') is-invalid @enderror"
                    @error('description') aria-describedby="description_error" @enderror
                >{{ old('description', $team->description) }}</textarea>
                @error('description')
                    <span id="description_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="hero-actions">
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                <a href="{{ route('teams.show', $team) }}" class="btn btn-ghost">Отмена</a>
            </div>
        </form>
    </div>
@endsection
