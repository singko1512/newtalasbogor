<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('department');

        $baseQuery = Ticket::query()->forUser($user->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'new' => (clone $baseQuery)->where('status', Ticket::STATUS_OPEN)->count(),
            'in_progress' => (clone $baseQuery)->whereIn('status', [
                Ticket::STATUS_ASSIGNED,
                Ticket::STATUS_IN_PROGRESS,
                Ticket::STATUS_PENDING,
            ])->count(),
            'completed' => (clone $baseQuery)->whereIn('status', Ticket::COMPLETED_STATUSES)->count(),
        ];

        $recentTickets = Ticket::query()
            ->with(['category', 'assignedTechnician.user'])
            ->forUser($user->id)
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $recentActivities = TicketHistory::query()
            ->with(['ticket', 'actor'])
            ->whereHas('ticket', fn ($q) => $q->where('user_id', $user->id))
            ->where('action', '!=', 'internal_note_added')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $pendingConfirmations = Ticket::query()
            ->with('category')
            ->forUser($user->id)
            ->where('status', Ticket::STATUS_RESOLVED)
            ->get();

        $recentNotifications = $user->appNotifications()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('pegawai.dashboard', compact(
            'user',
            'stats',
            'recentTickets',
            'recentActivities',
            'pendingConfirmations',
            'recentNotifications'
        ));
    }
}
