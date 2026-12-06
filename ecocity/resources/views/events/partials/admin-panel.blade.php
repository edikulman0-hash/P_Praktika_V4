<section class="card mb-2">
    <h2>Управление статусом и аудит мероприятия</h2>

    @if (! empty($allowedTransitions))
        <form method="POST" action="{{ route('events.status', $event) }}" class="mb-2">
            @csrf
            <h3>Изменить статус мероприятия</h3>

            <div class="form-group">
                <label class="form-label" for="status">Новый статус *</label>
                <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                    <option value="">— Выберите новый статус —</option>
                    @foreach ($allowedTransitions as $nextStatus)
                        <option value="{{ $nextStatus->value }}" @selected(old('status') === $nextStatus->value)>
                            {{ $nextStatus->label() }}
                        </option>
                    @endforeach
                </select>
                @error('status')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="reason">Комментарий / причина (обязательно при отмене, от 10 символов)</label>
                <textarea id="reason" name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                @error('reason')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary">Применить статус</button>
        </form>
    @endif

    <h3>Все регистрации на мероприятие ({{ $allRegistrations->count() }})</h3>
    @if ($allRegistrations->isEmpty())
        <p class="text-muted">Регистраций пока нет.</p>
    @else
        <table class="table mb-2">
            <thead>
                <tr>
                    <th>Команда</th>
                    <th>Статус</th>
                    <th>Участники (снимок)</th>
                    <th>Примечание</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($allRegistrations as $reg)
                    <tr>
                        <td>
                            @if ($reg->team)
                                <a href="{{ route('teams.show', $reg->team) }}">{{ $reg->team->name }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            {{ $reg->status->label() }}
                            @if ($reg->status === \App\Enums\RegistrationStatus::Waitlisted && $reg->waitlist_position)
                                (#{{ $reg->waitlist_position }})
                            @endif
                        </td>
                        <td>{{ $reg->members->map(fn ($m) => $m->user?->name)->filter()->join(', ') ?: $reg->participants_count . ' чел.' }}</td>
                        <td>{{ $reg->cancel_reason ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h3>История смены статусов</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Дата и время ({{ $timezone }})</th>
                <th>Из статуса</th>
                <th>В статус</th>
                <th>Кем изменено</th>
                <th>Комментарий</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($event->statusHistories as $history)
                <tr>
                    <td>{{ $history->created_at->timezone($timezone)->format('d.m.Y H:i') }}</td>
                    <td>{{ $history->from_status ? (\App\Enums\EventStatus::tryFrom($history->from_status)?->label() ?? $history->from_status) : '—' }}</td>
                    <td>{{ \App\Enums\EventStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}</td>
                    <td>{{ $history->changer?->name ?? 'Система (планировщик)' }}</td>
                    <td>{{ $history->reason ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
