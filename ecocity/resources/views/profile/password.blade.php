@extends('layouts.app')

@section('title', 'Смена пароля — EcoCity')

@section('content')
    <div class="card auth-box">
        <h1>Смена пароля</h1>
        <p class="text-muted">Укажите текущий пароль и задайте новый надёжный пароль.</p>

        <form method="POST" action="{{ route('profile.password.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="current_password">Текущий пароль</label>
                <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                @error('current_password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Новый пароль</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                <span class="form-hint">Не менее 8 символов, минимум одна буква и одна цифра.</span>
                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Подтверждение нового пароля</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
            </div>

            <div class="hero-actions">
                <button type="submit" class="btn btn-primary">Обновить пароль</button>
                @unless(auth()->user()->must_change_password)
                    <a href="{{ route('profile.show') }}" class="btn btn-ghost">Отмена</a>
                @endunless
            </div>
        </form>
    </div>
@endsection
