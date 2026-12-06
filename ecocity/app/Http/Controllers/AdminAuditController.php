<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $tz = (string) config('ecocity.display_timezone', 'Asia/Almaty');
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $action = trim((string) $request->input('action', ''));
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        $query = AuditLog::query()
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', $userId);
        }

        if ($action !== '') {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($dateFrom !== null) {
            $fromUtc = Carbon::parse($dateFrom, $tz)->startOfDay()->utc();
            $query->where('created_at', '>=', $fromUtc);
        }

        if ($dateTo !== null) {
            $toUtc = Carbon::parse($dateTo, $tz)->endOfDay()->utc();
            $query->where('created_at', '<=', $toUtc);
        }

        $logs = $query->paginate(25)->withQueryString();

        $actorIds = AuditLog::query()
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        $actors = User::query()
            ->whereIn('id', $actorIds)
            ->orderBy('name')
            ->get();

        return view('admin.audit.index', [
            'logs' => $logs,
            'actors' => $actors,
            'timezone' => $tz,
            'filters' => [
                'user_id' => $userId,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
