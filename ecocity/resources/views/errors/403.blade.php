@extends('layouts.app')

@section('title', 'Доступ запрещён (403) — EcoCity')

@section('content')
    <div class="card error-box">
        <div class="error-code">403</div>
        <h1>Доступ запрещён</h1>
        <p class="text-muted">У вашей учётной записи недостаточно прав для просмотра этой страницы или выполнения действия.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Вернуться на главную</a>
    </div>
@endsection
