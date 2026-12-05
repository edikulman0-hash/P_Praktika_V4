<section class="card mb-3">
    <h2>История членства (администратор)</h2>
    @if($memberHistory->isEmpty())
        <p class="text-muted mb-0">Записей об участниках нет.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Пользователь</th>
                        <th>Роль</th>
                        <th>Вступил</th>
                        <th>Вышел</th>
                        <th>Причина</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($memberHistory as $item)
                        <tr>
                            <td>{{ $item->user?->name ?? '—' }}</td>
                            <td>{{ $item->is_captain ? 'Капитан' : 'Участник' }}</td>
                            <td>{{ $item->joined_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                            <td>{{ $item->left_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') ?? 'Активен' }}</td>
                            <td>{{ $item->leave_reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
