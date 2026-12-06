@extends('layouts.app')

@section('title', 'Уведомления — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Уведомления</h1>
            <p class="text-muted mb-0">Непрочитанных уведомлений: <strong>{{ $unreadCount }}</strong></p>
        </div>

        <div class="hero-actions">
            <a href="{{ route('notifications.index') }}" class="btn {{ request('filter') !== 'unread' ? 'btn-primary' : 'btn-outline' }} btn-sm">Все</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn {{ request('filter') === 'unread' ? 'btn-primary' : 'btn-outline' }} btn-sm">Непрочитанные</a>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Отметить все как прочитанные</button>
                </form>
            @endif
        </div>
    </div>

    @if($notifications->isEmpty())
        <div class="card">
            <p class="mb-0 text-muted">Уведомлений нет.</p>
        </div>
    @else
        @foreach($notifications as $item)
            <article class="card mb-2">
                <div class="section-header mb-1">
                    <div>
                        @if($item['is_unread'])
                            <span class="badge">Новое</span>
                        @else
                            <span class="badge badge-muted">Прочитано</span>
                        @endif
                        <strong class="ml-1">{{ $item['title'] }}</strong>
                    </div>
                    <span class="text-muted">{{ $item['created_at_formatted'] }}</span>
                </div>

                <p class="mb-1">{{ $item['message'] }}</p>

                <div class="hero-actions">
                    @if($item['url'])
                        <a href="{{ $item['url'] }}" class="btn btn-outline btn-sm">Перейти</a>
                    @endif

                    @if($item['is_unread'])
                        <form method="POST" action="{{ route('notifications.read', $item['id']) }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">Отметить прочитанным</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach

        <div class="pagination-wrap">
            {{ $notifications->links() }}
        </div>
    @endif
@endsection
