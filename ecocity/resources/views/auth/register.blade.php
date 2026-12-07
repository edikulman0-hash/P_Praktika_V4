@extends('layouts.app')

@section('title', 'Регистрация — EcoCity')

@section('content')
    <div class="card auth-box">
        <h1>Регистрация волонтёра</h1>
        <p class="text-muted">Создайте учётную запись, чтобы вступать в команды и участвовать в экологических акциях.</p>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Имя и фамилия</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control @error('name') is-invalid @enderror"
                    @error('name') aria-describedby="name_error" @enderror
                    required
                >
                @error('name')
                    <span id="name_error" class="form-error">{{ $message }}</span>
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
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="form-control @error('phone') is-invalid @enderror"
                    @error('phone') aria-describedby="phone_error" @enderror
                    required
                >
                <span class="form-hint">Поддерживаются форматы +7 (7XX) XXX-XX-XX, 87XXXXXXXXX или +77XXXXXXXXX</span>
                @error('phone')
                    <span id="phone_error" class="form-error">{{ $message }}</span>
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
                <span class="form-hint">Не менее 8 символов, минимум одна буква и одна цифра.</span>
                @error('password')
                    <span id="password_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Подтверждение пароля</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
        </form>

        <p class="text-muted mt-3 mb-0">
            Уже есть учётная запись? <a href="{{ route('login') }}">Войти</a>
        </p>
    </div>
@endsection
