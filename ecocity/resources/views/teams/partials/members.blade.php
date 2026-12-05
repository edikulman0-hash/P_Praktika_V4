<section class="card mb-3">
    <h2>Состав команды ({{ $team->activeMembers->count() }})</h2>
    @if($team->activeMembers->isEmpty())
        <p class="text-muted mb-0">В команде нет активных участников.</p>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Участник</th>
                        <th>Роль</th>
                        <th>Дата вступления</th>
                        @if($isCaptain)
                            <th>Действия</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($team->activeMembers as $member)
                        <tr>
                            <td>{{ $member->user?->name ?? '—' }}</td>
                            <td>
                                @if($member->is_captain)
                                    <span class="badge">Капитан</span>
                                @else
                                    Участник
                                @endif
                            </td>
                            <td>{{ $member->joined_at?->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                            @if($isCaptain)
                                <td>
                                    @if(! $member->is_captain && $member->user)
                                        <form method="POST" action="{{ route('teams.members.kick', [$team, $member->user]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-sm">Исключить</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
