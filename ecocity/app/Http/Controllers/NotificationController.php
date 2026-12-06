<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tz = config('ecocity.display_timezone', 'Asia/Almaty');
        $query = $user->notifications()->orderByDesc('created_at');

        if ($request->string('filter')->toString() === 'unread') {
            $query->whereNull('read_at');
        }

        $paginator = $query->paginate(20)->withQueryString();
        $paginator->through(function (DatabaseNotification $notification) use ($tz): array {
            $data = $notification->data ?? [];

            return [
                'id' => $notification->id,
                'title' => (string) ($data['title'] ?? 'Уведомление'),
                'message' => (string) ($data['message'] ?? ''),
                'url' => ! empty($data['url']) ? url((string) $data['url']) : null,
                'is_unread' => $notification->read_at === null,
                'created_at_formatted' => $notification->created_at->timezone($tz)->format('d.m.Y H:i'),
            ];
        });

        return view('notifications.index', [
            'notifications' => $paginator,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return redirect()
            ->route('notifications.index')
            ->with('success', __('ecocity.messages.notification_read'));
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('success', __('ecocity.messages.notifications_all_read'));
    }
}
