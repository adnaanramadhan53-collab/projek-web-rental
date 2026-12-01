<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\SessionMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, SessionMonitor $monitor): View
    {
        $monitor->run();

        $filter = (string) $request->query('filter', 'all');

        if (! in_array($filter, ['all', 'unread', ...array_keys(AppNotification::TYPES)], true)) {
            $filter = 'all';
        }

        $query = AppNotification::with('unit')->latest()->latest('id');

        if ($filter === 'unread') {
            $query->unread();
        } elseif ($filter !== 'all') {
            $query->where('type', $filter);
        }

        return view('notifikasi.index', [
            'notifications' => $query->limit(100)->get(),
            'filter' => $filter,
            'unreadCount' => AppNotification::unread()->count(),
        ]);
    }

    public function markRead(AppNotification $notification): RedirectResponse
    {
        $notification->markAsRead();

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        AppNotification::unread()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
