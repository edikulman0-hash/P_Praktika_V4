@extends('layouts.app')

@section('title', 'Страница не найдена (404) — EcoCity')

@section('content')
    <div class="card error-box">
        <div class="error-code">404</div>
        <h1>Страница не найдена</h1>
        <p class="text-muted">Запрашиваемая страница не существует, была перемещена или недоступна.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Вернуться на главную</a>
    </div>
@endsection
