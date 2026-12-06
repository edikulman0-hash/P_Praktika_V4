<?php

namespace App\Services\Admin;

use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function buildReportData(?int $directionId, ?string $dateFrom, ?string $dateTo, string $timezone = 'Asia/Almaty'): array
    {
        $eventsQuery = Event::query()
            ->with(['direction'])
            ->withCount([
                'registrations as confirmed_registrations_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
                'registrations as waitlisted_registrations_count' => fn ($q) => $q->where('status', RegistrationStatus::Waitlisted->value),
            ])
            ->withSum([
                'registrations as confirmed_participants_sum' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ], 'participants_count')
            ->orderByDesc('starts_at');

        if ($directionId !== null && $directionId > 0) {
            $eventsQuery->where('direction_id', $directionId);
        }

        if ($dateFrom !== null && $dateFrom !== '') {
            $fromUtc = Carbon::parse($dateFrom, $timezone)->startOfDay()->utc();
            $eventsQuery->where('starts_at', '>=', $fromUtc);
        }

        if ($dateTo !== null && $dateTo !== '') {
            $toUtc = Carbon::parse($dateTo, $timezone)->endOfDay()->utc();
            $eventsQuery->where('starts_at', '<=', $toUtc);
        }

        $events = $eventsQuery->get();

        $teams = Team::query()
            ->withCount('activeMembers')
            ->withCount([
                'registrations as attended_events_count' => function ($q): void {
                    $q->whereHas('members', fn ($m) => $m->where('attended', true));
                },
            ])
            ->orderBy('name')
            ->get();

        $directions = ActivityDirection::query()
            ->withCount('events')
            ->orderBy('sort_order')
            ->get();

        return [
            'events' => $events,
            'teams' => $teams,
            'directions' => $directions,
            'totals' => [
                'events_count' => $events->count(),
                'confirmed_participants' => (int) $events->sum('confirmed_participants_sum'),
                'active_teams_count' => $teams->whereNull('disbanded_at')->count(),
            ],
        ];
    }

    public function exportCsv(string $type, ?int $directionId, ?string $dateFrom, ?string $dateTo, string $timezone = 'Asia/Almaty'): StreamedResponse
    {
        $report = $this->buildReportData($directionId, $dateFrom, $dateTo, $timezone);
        $filename = 'ecocity_report_'.$type.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($type, $report, $timezone): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            if ($type === 'teams') {
                $headers = ['ID команды', 'Название', 'Статус', 'Активных участников', 'Участий с отметкой присутствия'];
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';');

                /** @var Team $team */
                foreach ($report['teams'] as $team) {
                    $row = [
                        $team->id,
                        $team->name,
                        $team->disbanded_at ? 'Расформирована' : 'Активна',
                        (int) $team->active_members_count,
                        (int) $team->attended_events_count,
                    ];
                    fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');
                }
            } elseif ($type === 'directions') {
                $headers = ['ID направления', 'Название', 'Slug', 'Мероприятий'];
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';');

                /** @var ActivityDirection $direction */
                foreach ($report['directions'] as $direction) {
                    $row = [
                        $direction->id,
                        $direction->title,
                        $direction->slug,
                        (int) $direction->events_count,
                    ];
                    fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');
                }
            } else {
                $headers = ['ID мероприятия', 'Название', 'Направление', 'Дата начала', 'Статус', 'Подтверждённых команд', 'Участников'];
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';');

                /** @var Event $event */
                foreach ($report['events'] as $event) {
                    $row = [
                        $event->id,
                        $event->title,
                        $event->direction?->title ?? '',
                        $event->starts_at?->timezone($timezone)->format('d.m.Y H:i') ?? '',
                        $event->status?->label() ?? (string) $event->status,
                        (int) ($event->confirmed_registrations_count ?? 0),
                        (int) ($event->confirmed_participants_sum ?? 0),
                    ];
                    fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportEventCsv(Event $event, string $timezone = 'Asia/Almaty'): StreamedResponse
    {
        $event->load([
            'direction',
            'registrations.team',
            'registrations.members.user',
        ]);

        /** @var Collection<int, EventRegistration> $registrations */
        $registrations = $event->registrations->sortBy('id')->values();
        $filename = 'ecocity_event_'.$event->id.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($event, $registrations, $timezone): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            $headers = [
                'ID мероприятия',
                'Мероприятие',
                'Направление',
                'Дата проведения',
                'Статус мероприятия',
                'ID регистрации',
                'Команда',
                'Статус регистрации',
                'Участник (ФИО)',
                'Email участника',
                'Присутствовал',
            ];
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';');

            $eventDate = $event->starts_at?->timezone($timezone)->format('d.m.Y H:i') ?? '';
            $eventTitle = $event->title;
            $directionTitle = $event->direction?->title ?? '';
            $eventStatus = $event->status?->label() ?? (string) $event->status;

            $totalRegisteredMembers = 0;
            $totalAttendedMembers = 0;

            foreach ($registrations as $registration) {
                $teamName = $registration->team?->name ?? '—';
                $regStatus = $registration->status?->label() ?? (string) $registration->status;
                $members = $registration->members;

                if ($members->isEmpty()) {
                    $row = [
                        $event->id,
                        $eventTitle,
                        $directionTitle,
                        $eventDate,
                        $eventStatus,
                        $registration->id,
                        $teamName,
                        $regStatus,
                        '—',
                        '',
                        'Нет',
                    ];
                    fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');

                    continue;
                }

                foreach ($members as $member) {
                    $totalRegisteredMembers++;
                    $attended = (bool) $member->attended;
                    if ($attended) {
                        $totalAttendedMembers++;
                    }

                    $row = [
                        $event->id,
                        $eventTitle,
                        $directionTitle,
                        $eventDate,
                        $eventStatus,
                        $registration->id,
                        $teamName,
                        $regStatus,
                        $member->user?->name ?? '—',
                        $member->user?->email ?? '',
                        $attended ? 'Да' : 'Нет',
                    ];
                    fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';');
                }
            }

            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], [
                'ИТОГО',
                $eventTitle,
                '',
                '',
                '',
                'Регистраций: '.$registrations->count(),
                'Участников в снимке: '.$totalRegisteredMembers,
                'Присутствовало: '.$totalAttendedMembers,
                '',
                '',
                '',
            ]), ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}
