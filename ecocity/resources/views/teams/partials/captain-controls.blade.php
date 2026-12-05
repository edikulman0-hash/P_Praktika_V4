<section class="grid-2 mb-3">
    <div class="card">
        <h2>Заявки на вступление ({{ $pendingRequests->count() }})</h2>
        @if($pendingRequests->isEmpty())
            <p class="text-muted mb-0">Новых заявок нет.</p>
        @else
            @foreach($pendingRequests as $req)
                <div class="mb-2">
                    <div><strong>{{ $req->user?->name }}</strong> · {{ $req->created_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</div>
                    @if($req->message)
                        <p class="text-muted mt-1 mb-1">{{ $req->message }}</p>
                    @endif
                    <div class="hero-actions mt-1">
                        <form method="POST" action="{{ route('join-requests.approve', $req) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                        </form>
                        <form method="POST" action="{{ route('join-requests.reject', $req) }}">
                            @csrf
                            <input type="text" name="reason" placeholder="Причина (необяз.)" maxlength="500" class="form-control">
                            <button type="submit" class="btn btn-ghost btn-sm mt-1">Отклонить</button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="card">
        <h2>Пригласительные ссылки</h2>
        <p class="text-muted">Создайте ссылку для быстрого вступления новых участников без одобрения заявки.</p>
        <form method="POST" action="{{ route('teams.invitations.store', $team) }}" class="mb-2">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">Создать пригласительную ссылку</button>
        </form>

        @if($invitations->isEmpty())
            <p class="text-muted mb-0">Пригласительных ссылок пока не создавалось.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Создано</th>
                            <th>Истекает</th>
                            <th>Использований</th>
                            <th>Статус</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invitations as $inv)
                            <tr>
                                <td>{{ $inv->created_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                                <td>{{ $inv->expires_at->timezone('Asia/Almaty')->format('d.m.Y H:i') }}</td>
                                <td>{{ $inv->uses_count }} / {{ $inv->max_uses }}</td>
                                <td>
                                    @if($inv->revoked_at)
                                        <span class="badge badge-muted">Отозвано</span>
                                    @elseif(! $inv->isValid())
                                        <span class="badge badge-muted">Неактивно</span>
                                    @else
                                        <span class="badge">Активно</span>
                                    @endif
                                </td>
                                <td>
                                    @if($inv->isValid())
                                        <form method="POST" action="{{ route('invitations.revoke', $inv) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-sm">Отозвать</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

@php
    $otherMembers = $team->activeMembers->where('is_captain', false);
@endphp
@if($otherMembers->isNotEmpty())
    <section class="card mb-3">
        <h2>Передача прав капитана</h2>
        <p class="text-muted">После передачи прав вы останетесь обычным участником команды. Требуется подтверждение паролем.</p>
        <form method="POST" action="{{ route('teams.transfer-captain', $team) }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="new_captain_id">Новый капитан</label>
                <select
                    id="new_captain_id"
                    name="new_captain_id"
                    class="form-control @error('new_captain_id') is-invalid @enderror"
                    @error('new_captain_id') aria-describedby="new_captain_id_error" @enderror
                >
                    @foreach($otherMembers as $m)
                        @if($m->user)
                            <option value="{{ $m->user->id }}" @selected((int) old('new_captain_id') === $m->user->id)>
                                {{ $m->user->name }}
                            </option>
                        @endif
                    @endforeach
                </select>
                @error('new_captain_id')
                    <span id="new_captain_id_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="current_password">Ваш текущий пароль</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    class="form-control @error('current_password') is-invalid @enderror"
                    @error('current_password') aria-describedby="current_password_error" @enderror
                >
                @error('current_password')
                    <span id="current_password_error" class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn btn-outline">Передать права капитана</button>
        </form>
    </section>
@endif
