@extends('layouts.app')

@section('title', 'Слишком много запросов (429) — EcoCity')

@section('content')
    <div class="card error-box">
        <div class="error-code">429</div>
        <h1>Слишком много запросов</h1>
        <p class="text-muted">Вы превысили допустимую частоту запросов. Пожалуйста, подождите немного и повторите попытку.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">На главную страницу</a>
    </div>
@endsection
