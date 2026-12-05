<section class="card mb-3">
    <h2>Регистрации команды на мероприятия</h2>
    @if($team->registrations->isEmpty())
        <p class="text-muted mb-0">Команда пока не участвовала в мероприятиях.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Дата (Asia/Almaty)</th>
                        <th>Участников</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($team->registrations as $reg)
                        <tr>
                            <td>
                                @if($reg->event)
                                    <a href="{{ route('events.show', $reg->event) }}">{{ $reg->event->title }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $reg->event?->starts_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') ?? '—' }}</td>
                            <td>{{ $reg->participants_count }}</td>
                            <td>{{ $reg->status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
