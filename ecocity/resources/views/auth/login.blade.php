@extends('layouts.app')

@section('title', 'Вход в систему — EcoCity')

@section('content')
    <div class="card auth-box">
        <h1>Вход в систему</h1>
        <p class="text-muted">Введите электронную почту и пароль для доступа к личному кабинету.</p>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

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
                <label class="form-label" for="password">Пароль</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    @error('password') aria-describedby="password_error" @enderror
                    required
                >
                @error('password')
                    <span id="password_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group checkbox-row">
                <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <label for="remember">Запомнить меня</label>
            </div>

            <button type="submit" class="btn btn-primary">Войти</button>
        </form>

        <p class="text-muted mt-3 mb-0">
            Ещё нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a>
        </p>
    </div>
@endsection
