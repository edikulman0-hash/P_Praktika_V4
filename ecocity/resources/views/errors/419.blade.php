@extends('layouts.app')

@section('title', 'Сессия формы истекла (419) — EcoCity')

@section('content')
    <div class="card error-box">
        <div class="error-code">419</div>
        <h1>Срок действия формы истёк</h1>
        <p class="text-muted">Сессия устарела из-за длительного ожидания. Пожалуйста, обновите страницу и отправьте форму повторно.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">На главную страницу</a>
    </div>
@endsection
