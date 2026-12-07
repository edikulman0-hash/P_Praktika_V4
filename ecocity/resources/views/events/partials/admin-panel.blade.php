<section class="card mb-2">
    <h2>Управление статусом и аудит мероприятия</h2>

    @error('attendance')
        <div class="alert alert-danger mb-2">{{ $message }}</div>
    @enderror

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
        <div class="table-wrap">
            <table class="data-table mb-2">
                <thead>
                    <tr>
                        <th>Команда</th>
                        <th>Статус</th>
                        <th>Участники (снимок)</th>
                        <th>Примечание / Действия</th>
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
                            <td>
                                @if ($reg->status->isActive() && in_array($event->status, [\App\Enums\EventStatus::RegistrationOpen, \App\Enums\EventStatus::RegistrationClosed], true))
                                    <form method="POST" action="{{ route('registrations.exclude', $reg) }}" data-confirm="Исключить команду из мероприятия?">
                                        @csrf
                                        <div class="form-group">
                                            <input type="text" name="reason" class="form-control" minlength="10" maxlength="255" placeholder="Причина исключения (от 10 симв.)" required>
                                        </div>
                                        <button type="submit" class="btn btn-danger btn-sm">Исключить</button>
                                    </form>
                                @else
                                    {{ $reg->cancel_reason ?? '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($event->status === \App\Enums\EventStatus::Completed)
        <h3>Отметка присутствия участников</h3>
        @if (! $canEditAttendance)
            <div class="alert alert-info mb-2">
                Срок редактирования отметок присутствия (7 дней после окончания мероприятия) истёк. Доступен только просмотр.
            </div>
        @endif

        @foreach ($allRegistrations->where('status', \App\Enums\RegistrationStatus::Confirmed) as $confReg)
            <div class="card mb-2">
                <h4>Команда «{{ $confReg->team?->name ?? '—' }}» ({{ $confReg->members->count() }} чел.)</h4>
                <form method="POST" action="{{ route('events.registrations.attendance', [$event, $confReg]) }}">
                    @csrf
                    <ul class="list-unstyled mb-2">
                        @foreach ($confReg->members as $regMember)
                            <li>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        name="attended[]"
                                        value="{{ $regMember->id }}"
                                        @checked($regMember->attended)
                                        @disabled(! $canEditAttendance)
                                    >
                                    <span>{{ $regMember->user?->name ?? 'Участник #' . $regMember->user_id }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    @if ($canEditAttendance)
                        <button type="submit" class="btn btn-primary btn-sm">Сохранить отметки присутствия</button>
                    @endif
                </form>
            </div>
        @endforeach
    @endif

    <h3>История смены статусов</h3>
    <div class="table-wrap">
        <table class="data-table">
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
    </div>
</section>
