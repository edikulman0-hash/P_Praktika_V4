@extends('layouts.app')

@section('title', 'Внутренняя ошибка сервера (500) — EcoCity')

@section('content')
    <div class="card error-box">
        <div class="error-code">500</div>
        <h1>Внутренняя ошибка сервера</h1>
        <p class="text-muted">Произошла непредвиденная ошибка при обработке запроса. Попробуйте обновить страницу позже.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">На главную страницу</a>
    </div>
@endsection
