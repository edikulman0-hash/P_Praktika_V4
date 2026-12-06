@extends('layouts.app')

@section('title', $event->title . ' — EcoCity')
@section('meta_description', \Illuminate\Support\Str::limit($event->description, 160))
@section('og_type', 'article')
@section('og_image', \App\Services\EventImageService::fullUrl($event))

@section('content')
<div class="mb-2">
    <a class="btn btn-ghost btn-sm" href="{{ route('events.index') }}">← Вернуться к списку мероприятий</a>
</div>

<article class="card mb-2">
    <div class="card-header">
        <div>
            <span class="badge {{ $event->statusBadgeClass() }}">{{ $event->status->label() }}</span>
            @if ($event->direction)
                <span class="text-muted">{{ $event->direction->title }}</span>
            @endif
        </div>

        @if ($isAdmin)
            <div class="form-actions">
                @can('update', $event)
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary">Редактировать</a>
                @endcan
                @can('delete', $event)
                    <form method="POST" action="{{ route('events.destroy', $event) }}" data-confirm="Удалить этот черновик мероприятия?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Удалить черновик</button>
                    </form>
                @endcan
            </div>
        @endif
    </div>

    <h1>{{ $event->title }}</h1>

    @if ($event->status === \App\Enums\EventStatus::Cancelled && $event->cancel_reason)
        <div class="alert alert-danger mb-2">
            Мероприятие отменено. Причина: {{ $event->cancel_reason }}
        </div>
    @endif

    <div class="grid grid-2 mb-2">
        <div>
            <h2>Время и место проведения</h2>
            <ul class="list-unstyled">
                <li>• Начало: {{ $event->starts_at->timezone($timezone)->format('d.m.Y H:i') }} ({{ $timezone }})</li>
                <li>• Окончание: {{ $event->ends_at->timezone($timezone)->format('d.m.Y H:i') }}</li>
                <li>• Продолжительность: {{ $event->formattedDuration() }}</li>
                <li>• Место проведения: {{ $event->location }}</li>
            </ul>
        </div>

        <div>
            <h2>Регистрация и квота</h2>
            <ul class="list-unstyled">
                <li>• Начало регистрации: {{ $event->registration_starts_at->timezone($timezone)->format('d.m.Y H:i') }}</li>
                <li>• Окончание регистрации: {{ $event->registration_ends_at->timezone($timezone)->format('d.m.Y H:i') }}</li>
                <li>• Подтверждено участников: {{ $event->occupiedSeatsCount() }} из {{ $event->max_participants }} (свободно {{ $event->freeSeatsCount() }})</li>
                <li>• Команд в листе ожидания: {{ $event->waitlisted_registrations_count }}</li>
            </ul>
        </div>
    </div>

    <h2>Описание мероприятия</h2>
    <p class="event-description">{!! nl2br(e($event->description)) !!}</p>

    {{-- Блок действий для гостей / участников / капитанов --}}
    @guest
        <div class="alert alert-info mt-2">
            Чтобы зарегистрировать команду на мероприятие, войдите в систему или зарегистрируйтесь.
        </div>
    @else
        @if (! $isAdmin)
            @if ($event->status === \App\Enums\EventStatus::RegistrationOpen && $event->registration_starts_at->gt(now()))
                <div class="alert alert-info mt-2">
                    Регистрация начнётся {{ $event->registration_starts_at->timezone($timezone)->format('d.m.Y H:i') }}.
                </div>
            @elseif (! $userTeamMembership)
                <div class="alert alert-info mt-2">
                    Участие в мероприятиях доступно только в составе команды. Вы можете найти команду или создать свою.
                </div>
            @elseif (! $userTeamMembership->is_captain)
                @if ($teamActiveRegistration)
                    <div class="alert alert-info mt-2">
                        Ваша команда «{{ $userTeamMembership->team->name }}» зарегистрирована на это мероприятие
                        (статус: {{ $teamActiveRegistration->status->label() }}).
                        @if ($teamActiveRegistration->status === \App\Enums\RegistrationStatus::Confirmed)
                            {{ $userInSnapshot ? 'Вы включены в состав участников.' : 'Вы не включены в состав участников этой регистрации.' }}
                        @endif
                    </div>
                @else
                    <div class="alert alert-info mt-2">
                        Ваша команда «{{ $userTeamMembership->team->name }}» пока не зарегистрирована на это мероприятие. Подать заявку может капитан команды.
                    </div>
                @endif
            @else
                @if ($teamActiveRegistration)
                    <div class="alert alert-info mt-2">
                        Статус вашей команды «{{ $userTeamMembership->team->name }}»:
                        {{ $teamActiveRegistration->status->label() }}
                        @if ($teamActiveRegistration->status === \App\Enums\RegistrationStatus::Waitlisted && $teamActiveRegistration->waitlist_position)
                            (позиция в очереди: {{ $teamActiveRegistration->waitlist_position }})
                        @endif
                    </div>
                @endif
            @endif
        @endif
    @endguest
</article>

<section class="card mb-2">
    <h2>Зарегистрированные команды ({{ $event->confirmedRegistrations->count() }})</h2>
    @if ($event->confirmedRegistrations->isEmpty())
        <p class="text-muted">Пока нет команд с подтверждённой регистрацией.</p>
    @else
        <table class="table">
            <thead>
                <tr>
                    <th>Команда</th>
                    <th>Участников</th>
                    <th>Дата регистрации</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($event->confirmedRegistrations as $registration)
                    <tr>
                        <td>
                            @auth
                                @if ($registration->team)
                                    <a href="{{ route('teams.show', $registration->team) }}">{{ $registration->team->name }}</a>
                                @else
                                    Команда удалена
                                @endif
                            @else
                                {{ $registration->team?->name ?? 'Команда' }}
                            @endauth
                        </td>
                        <td>{{ $registration->participants_count }}</td>
                        <td>{{ $registration->created_at->timezone($timezone)->format('d.m.Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

@if ($isAdmin)
    @include('events.partials.admin-panel')
@endif
@endsection
