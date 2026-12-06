<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\ActivityDirection;
use App\Services\Admin\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(ReportFilterRequest $request): View
    {
        $validated = $request->validated();
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $directionId = isset($validated['direction_id']) ? (int) $validated['direction_id'] : null;

        $baseExportQuery = array_filter([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'direction_id' => $directionId,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return view('admin.reports.index', [
            'report' => $this->reportService->build($dateFrom, $dateTo, $directionId),
            'directions' => ActivityDirection::orderBy('sort_order')->get(),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'directionId' => $directionId,
            'exportUrls' => [
                'events' => route('reports.export', array_merge($baseExportQuery, ['type' => 'events'])),
                'teams' => route('reports.export', array_merge($baseExportQuery, ['type' => 'teams'])),
                'volunteers' => route('reports.export', array_merge($baseExportQuery, ['type' => 'volunteers'])),
                'applications' => route('reports.export', array_merge($baseExportQuery, ['type' => 'applications'])),
            ],
            'timezone' => config('ecocity.display_timezone', 'Asia/Almaty'),
        ]);
    }

    public function export(ReportFilterRequest $request): StreamedResponse
    {
        $validated = $request->validated();
        $type = $validated['type'] ?? 'events';
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $directionId = isset($validated['direction_id']) ? (int) $validated['direction_id'] : null;

        return $this->reportService->exportCsv($type, $dateFrom, $dateTo, $directionId);
    }
}
