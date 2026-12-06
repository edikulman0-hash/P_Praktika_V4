<?php

namespace App\Services\Admin;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Формирует все 4 аналитических блока отчёта с учётом фильтра дат и направления.
     *
     * @return array{
     *   events_summary: array<string, int|float>,
     *   events_rows: Collection<int, array<string, mixed>>,
     *   teams_rows: Collection<int, array<string, mixed>>,
     *   volunteers_rows: Collection<int, array<string, mixed>>,
     *   applications_summary: array<string, int>,
     *   applications_rows: Collection<int, array<string, mixed>>
     * }
     */
    public function build(?string $dateFrom, ?string $dateTo, ?int $directionId): array
    {
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $fromUtc = $dateFrom ? Carbon::parse($dateFrom, $tz)->startOfDay()->utc() : null;
        $toUtc = $dateTo ? Carbon::parse($dateTo, $tz)->endOfDay()->utc() : null;

        // 1. Мероприятия
        $eventsQuery = Event::with(['direction', 'confirmedRegistrations.members'])
            ->where('status', '!=', EventStatus::Draft->value)
            ->orderByDesc('starts_at');

        if ($directionId !== null) {
            $eventsQuery->where('direction_id', $directionId);
        }
        if ($fromUtc !== null) {
            $eventsQuery->where('starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $eventsQuery->where('starts_at', '<=', $toUtc);
        }

        $events = $eventsQuery->get();
        $eventIds = $events->pluck('id')->all();

        $eventsRows = $events->map(function (Event $event) use ($tz): array {
            $confirmedSeats = $event->confirmedRegistrations->sum('participants_count');
            $attendedCount = $event->confirmedRegistrations->sum(
                fn (EventRegistration $r): int => $r->members->where('attended', true)->count()
            );
            $fillPercent = $event->max_participants > 0
                ? round(($confirmedSeats / $event->max_participants) * 100, 1)
                : 0.0;

            return [
                'id' => $event->id,
                'title' => $event->title,
                'direction' => $event->direction?->title ?? '—',
                'date' => $event->starts_at->timezone($tz)->format('d.m.Y H:i'),
                'status' => $event->status->label(),
                'teams_count' => $event->confirmedRegistrations->count(),
                'confirmed_seats' => $confirmedSeats,
                'max_participants' => $event->max_participants,
                'attended_count' => $attendedCount,
                'fill_percent' => $fillPercent,
            ];
        });

        $completedEvents = $events->where('status', EventStatus::Completed);
        $totalMax = $events->sum('max_participants');
        $totalConfirmed = $eventsRows->sum('confirmed_seats');

        $eventsSummary = [
            'total_events' => $events->count(),
            'completed_events' => $completedEvents->count(),
            'confirmed_seats' => $totalConfirmed,
            'attended_count' => $eventsRows->sum('attended_count'),
            'avg_fill_percent' => $totalMax > 0 ? round(($totalConfirmed / $totalMax) * 100, 1) : 0.0,
        ];

        // 2. Активность команд
        $teams = Team::with(['captain', 'activeMembers'])
            ->whereNull('disbanded_at')
            ->orderBy('name')
            ->get();

        $teamsRows = $teams->map(function (Team $team) use ($eventIds): array {
            $regsQuery = EventRegistration::with('members')
                ->where('team_id', $team->id)
                ->where('status', RegistrationStatus::Confirmed->value);

            if ($eventIds !== []) {
                $regsQuery->whereIn('event_id', $eventIds);
            } else {
                $regsQuery->whereRaw('1 = 0');
            }

            $regs = $regsQuery->get();
            $eventsCount = $regs->count();
            $avgSize = $eventsCount > 0 ? round($regs->avg('participants_count'), 1) : 0.0;
            $attendedTotal = $regs->sum(
                fn (EventRegistration $r): int => $r->members->where('attended', true)->count()
            );

            return [
                'id' => $team->id,
                'name' => $team->name,
                'captain' => $team->captain?->name ?? '—',
                'active_members' => $team->activeMembers->count(),
                'confirmed_events' => $eventsCount,
                'avg_participants' => $avgSize,
                'attended_total' => $attendedTotal,
            ];
        });

        // 3. Активность волонтёров
        $volunteers = User::with('activeMembership.team')
            ->where('role', UserRole::User->value)
            ->orderBy('name')
            ->get();

        $volunteersRows = $volunteers->map(function (User $user) use ($eventIds): array {
            $snapQuery = EventRegistrationMember::with('registration.event')
                ->where('user_id', $user->id)
                ->whereHas('registration', function ($q) use ($eventIds): void {
                    $q->where('status', RegistrationStatus::Confirmed->value);
                    if ($eventIds !== []) {
                        $q->whereIn('event_id', $eventIds);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                });

            $snapshots = $snapQuery->get();
            $confirmedCount = $snapshots->count();
            $completedSnapshots = $snapshots->filter(
                fn (EventRegistrationMember $m): bool => $m->registration?->event?->status === EventStatus::Completed
            );
            $attendedCount = $completedSnapshots->where('attended', true)->count();
            $attendanceRate = $completedSnapshots->count() > 0
                ? round(($attendedCount / $completedSnapshots->count()) * 100, 1)
                : 0.0;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'team' => $user->activeMembership?->team?->name ?? 'Без команды',
                'confirmed_registrations' => $confirmedCount,
                'attended_events' => $attendedCount,
                'attendance_rate' => $attendanceRate,
            ];
        });

        // 4. Динамика заявок волонтёров
        $appsQuery = VolunteerApplication::with('direction')->orderByDesc('created_at');
        if ($directionId !== null) {
            $appsQuery->where('direction_id', $directionId);
        }
        if ($fromUtc !== null) {
            $appsQuery->where('created_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $appsQuery->where('created_at', '<=', $toUtc);
        }

        $applications = $appsQuery->get();
        $applicationsSummary = [
            'total' => $applications->count(),
            'pending' => $applications->where('status', VolunteerApplicationStatus::Pending)->count(),
            'approved' => $applications->where('status', VolunteerApplicationStatus::Approved)->count(),
            'rejected' => $applications->where('status', VolunteerApplicationStatus::Rejected)->count(),
        ];

        $applicationsRows = $applications->map(fn (VolunteerApplication $app): array => [
            'id' => $app->id,
            'full_name' => $app->full_name,
            'email' => $app->email,
            'phone' => $app->phone,
            'format' => $app->participation_format->label(),
            'direction' => $app->direction?->title ?? '—',
            'status' => $app->status->label(),
            'created_at' => $app->created_at->timezone($tz)->format('d.m.Y H:i'),
        ]);

        return [
            'events_summary' => $eventsSummary,
            'events_rows' => $eventsRows,
            'teams_rows' => $teamsRows,
            'volunteers_rows' => $volunteersRows,
            'applications_summary' => $applicationsSummary,
            'applications_rows' => $applicationsRows,
        ];
    }

    /**
     * Потоковый экспорт выбранного раздела отчёта в CSV (UTF-8 BOM, разделитель ';', экранирование формул).
     */
    public function exportCsv(string $type, ?string $dateFrom, ?string $dateTo, ?int $directionId): StreamedResponse
    {
        $report = $this->build($dateFrom, $dateTo, $directionId);
        $filename = "ecocity_report_{$type}_".now()->format('Ymd_His').'.csv';

        [$headers, $rows] = match ($type) {
            'teams' => [
                ['ID', 'Команда', 'Капитан', 'Активных участников', 'Подтверждённых мероприятий', 'Средний состав', 'Всего посещений'],
                $report['teams_rows']->map(fn (array $r): array => [
                    $r['id'], $r['name'], $r['captain'], $r['active_members'], $r['confirmed_events'], $r['avg_participants'], $r['attended_total'],
                ])->all(),
            ],
            'volunteers' => [
                ['ID', 'ФИО', 'Email', 'Текущая команда', 'Подтверждённых регистраций', 'Посещено мероприятий', 'Посещаемость (%)'],
                $report['volunteers_rows']->map(fn (array $r): array => [
                    $r['id'], $r['name'], $r['email'], $r['team'], $r['confirmed_registrations'], $r['attended_events'], $r['attendance_rate'],
                ])->all(),
            ],
            'applications' => [
                ['ID', 'ФИО', 'Email', 'Телефон', 'Формат участия', 'Направление', 'Статус', 'Дата подачи'],
                $report['applications_rows']->map(fn (array $r): array => [
                    $r['id'], $r['full_name'], $r['email'], $r['phone'], $r['format'], $r['direction'], $r['status'], $r['created_at'],
                ])->all(),
            ],
            default => [
                ['ID', 'Мероприятие', 'Направление', 'Дата проведения', 'Статус', 'Команд', 'Подтверждено мест', 'Макс. мест', 'Посетили', 'Заполняемость (%)'],
                $report['events_rows']->map(fn (array $r): array => [
                    $r['id'], $r['title'], $r['direction'], $r['date'], $r['status'], $r['teams_count'], $r['confirmed_seats'], $r['max_participants'], $r['attended_count'], $r['fill_percent'],
                ])->all(),
            ],
        };

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM для корректного открытия кириллицы в Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([$this, 'sanitizeCell'], $headers), ';');
            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCell'], $row), ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}
