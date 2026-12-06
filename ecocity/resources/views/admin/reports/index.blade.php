@extends('layouts.app')

@section('title', 'Аналитические отчёты — EcoCity')

@section('content')
    <div class="section-header">
        <div>
            <h1>Отчётность платформы EcoCity</h1>
            <p class="text-muted mb-0">Сводная статистика по мероприятиям, командам, волонтёрам и заявкам с выгрузкой в CSV.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
        <div class="form-group">
            <label class="form-label" for="date_from">Период с</label>
            <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="date_to">Период по</label>
            <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="direction_id">Направление</label>
            <select id="direction_id" name="direction_id" class="form-control">
                <option value="">Все направления</option>
                @foreach($directions as $dir)
                    <option value="{{ $dir->id }}" @selected($directionId === $dir->id)>{{ $dir->title }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Сформировать отчёт</button>
        @if($dateFrom || $dateTo || $directionId)
            <a href="{{ route('reports.index') }}" class="btn btn-ghost">Сбросить</a>
        @endif
    </form>

    <section class="card mb-2">
        <div class="section-header">
            <h2>1. Сводка по мероприятиям</h2>
            <a href="{{ $exportUrls['events'] }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
        </div>

        <div class="grid grid-4 mb-2">
            <div class="stat-box">
                <strong>{{ $report['events_summary']['total_events'] }}</strong>
                <span>Всего мероприятий</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['events_summary']['completed_events'] }}</strong>
                <span>Завершённых</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['events_summary']['confirmed_seats'] }}</strong>
                <span>Подтверждено мест</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['events_summary']['avg_fill_percent'] }}%</strong>
                <span>Заполняемость квоты</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Мероприятие</th>
                        <th>Направление</th>
                        <th>Дата ({{ $timezone }})</th>
                        <th>Статус</th>
                        <th>Команд</th>
                        <th>Места (занято / макс.)</th>
                        <th>Посетили</th>
                        <th>Заполняемость</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['events_rows'] as $row)
                        <tr>
                            <td>{{ $row['title'] }}</td>
                            <td>{{ $row['direction'] }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $row['teams_count'] }}</td>
                            <td>{{ $row['confirmed_seats'] }} / {{ $row['max_participants'] }}</td>
                            <td>{{ $row['attended_count'] }}</td>
                            <td>{{ $row['fill_percent'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-muted">Нет мероприятий за выбранный период.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mb-2">
        <div class="section-header">
            <h2>2. Активность команд</h2>
            <a href="{{ $exportUrls['teams'] }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Команда</th>
                        <th>Капитан</th>
                        <th>Участников сейчас</th>
                        <th>Подтверждённых акций</th>
                        <th>Средний состав</th>
                        <th>Всего посещений</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['teams_rows'] as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['captain'] }}</td>
                            <td>{{ $row['active_members'] }}</td>
                            <td>{{ $row['confirmed_events'] }}</td>
                            <td>{{ $row['avg_participants'] }}</td>
                            <td>{{ $row['attended_total'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Нет действующих команд.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mb-2">
        <div class="section-header">
            <h2>3. Активность волонтёров</h2>
            <a href="{{ $exportUrls['volunteers'] }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Волонтёр</th>
                        <th>Email</th>
                        <th>Команда</th>
                        <th>Подтверждённых регистраций</th>
                        <th>Посещено мероприятий</th>
                        <th>Посещаемость</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['volunteers_rows'] as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['email'] }}</td>
                            <td>{{ $row['team'] }}</td>
                            <td>{{ $row['confirmed_registrations'] }}</td>
                            <td>{{ $row['attended_events'] }}</td>
                            <td>{{ $row['attendance_rate'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Нет данных по волонтёрам.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mb-2">
        <div class="section-header">
            <h2>4. Динамика предварительных заявок волонтёров</h2>
            <a href="{{ $exportUrls['applications'] }}" class="btn btn-outline btn-sm">Экспорт CSV</a>
        </div>

        <div class="grid grid-4 mb-2">
            <div class="stat-box">
                <strong>{{ $report['applications_summary']['total'] }}</strong>
                <span>Всего заявок</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['applications_summary']['pending'] }}</strong>
                <span>На рассмотрении</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['applications_summary']['approved'] }}</strong>
                <span>Одобрено</span>
            </div>
            <div class="stat-box">
                <strong>{{ $report['applications_summary']['rejected'] }}</strong>
                <span>Отклонено</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ФИО</th>
                        <th>Email</th>
                        <th>Телефон</th>
                        <th>Формат</th>
                        <th>Направление</th>
                        <th>Статус</th>
                        <th>Дата подачи</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['applications_rows'] as $row)
                        <tr>
                            <td>{{ $row['full_name'] }}</td>
                            <td>{{ $row['email'] }}</td>
                            <td>{{ $row['phone'] }}</td>
                            <td>{{ $row['format'] }}</td>
                            <td>{{ $row['direction'] }}</td>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $row['created_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted">Заявок за выбранный период нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
