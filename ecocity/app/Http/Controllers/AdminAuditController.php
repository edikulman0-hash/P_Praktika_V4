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
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $query = AuditLog::with('user')->orderByDesc('created_at')->orderByDesc('id');

        if ($request->filled('user_id') && ctype_digit((string) $request->query('user_id'))) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        if ($action = $request->string('action')->trim()->toString()) {
            $escaped = addcslashes($action, '%_\\');
            $query->where('action', 'like', "%{$escaped}%");
        }

        if ($dateFrom = $request->string('date_from')->trim()->toString()) {
            try {
                $query->where('created_at', '>=', Carbon::parse($dateFrom, $tz)->startOfDay()->utc());
            } catch (\Throwable) {
            }
        }

        if ($dateTo = $request->string('date_to')->trim()->toString()) {
            try {
                $query->where('created_at', '<=', Carbon::parse($dateTo, $tz)->endOfDay()->utc());
            } catch (\Throwable) {
            }
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'actors' => User::orderBy('name')->get(['id', 'name', 'email']),
            'timezone' => $tz,
        ]);
    }
}
