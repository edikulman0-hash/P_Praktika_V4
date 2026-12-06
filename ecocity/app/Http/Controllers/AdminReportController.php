<?php

namespace App\Http\Controllers;

use App\Models\ActivityDirection;
use App\Models\Event;
use App\Services\Admin\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $tz = (string) config('ecocity.display_timezone', 'Asia/Almaty');
        $directionId = $request->filled('direction_id') ? (int) $request->input('direction_id') : null;
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        $report = $this->reportService->buildReportData($directionId, $dateFrom, $dateTo, $tz);

        return view('admin.reports.index', [
            'events' => $report['events'],
            'teams' => $report['teams'],
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'totals' => $report['totals'],
            'timezone' => $tz,
            'filters' => [
                'direction_id' => $directionId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $tz = (string) config('ecocity.display_timezone', 'Asia/Almaty');
        $type = (string) $request->input('type', 'events');
        $directionId = $request->filled('direction_id') ? (int) $request->input('direction_id') : null;
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        return $this->reportService->exportCsv($type, $directionId, $dateFrom, $dateTo, $tz);
    }

    public function exportEvent(Request $request, Event $event): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $tz = (string) config('ecocity.display_timezone', 'Asia/Almaty');

        return $this->reportService->exportEventCsv($event, $tz);
    }
}
