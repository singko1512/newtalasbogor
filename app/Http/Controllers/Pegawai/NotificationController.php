<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->appNotifications()
            ->with('ticket')
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('pegawai.notifications.index', compact('notifications'));
    }

    public function read(Request $request, Notification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->markAsRead();

        if ($notification->action_url) {
            return redirect()->to($notification->action_url);
        }

        return redirect()->route('pegawai.notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadAppNotifications()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'Seluruh notifikasi telah ditandai sudah dibaca.');
    }
}
