<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Services\AdminDatabaseService;
use App\Services\NotificationService;
use App\Services\SlaCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        SlaCalculatorService $sla,
        NotificationService $notifications,
        AdminDatabaseService $adminDb
    ): View {
        // Periodically trigger SLA approaching/breach notifications automatically without external cron.
        Cache::remember('etiket_sla_alert_check', 300, function () use ($sla, $notifications): int {
            return $sla->checkAndDispatchSlaAlerts($notifications);
        });

        $warningThreshold = $sla->getGlobalWarningThreshold();

        $stats = [
            'total' => Ticket::query()->count(),
            'open' => Ticket::query()->where('status', Ticket::STATUS_OPEN)->count(),
            'in_progress' => Ticket::query()->whereIn('status', [
                Ticket::STATUS_ASSIGNED,
                Ticket::STATUS_IN_PROGRESS,
                Ticket::STATUS_PENDING,
            ])->count(),
            'resolved' => Ticket::query()->whereIn('status', Ticket::COMPLETED_STATUSES)->count(),
            'high_priority' => Ticket::query()->active()->whereIn('priority', [
                Ticket::PRIORITY_HIGH,
                Ticket::PRIORITY_CRITICAL,
            ])->count(),
        ];

        $activeSlaTickets = Ticket::query()
            ->with(['requester', 'category', 'assignedTechnician.user'])
            ->active()
            ->whereNotNull('resolution_due_at')
            ->orderBy('resolution_due_at')
            ->get();

        $slaWarningTickets = $activeSlaTickets
            ->filter(fn (Ticket $t) => in_array($t->slaState($warningThreshold), ['warning', 'breached'], true))
            ->values();

        $stats['sla_alert_count'] = $slaWarningTickets->count();

        $statusChartData = collect(Ticket::STATUSES)->map(function (string $label, string $status): array {
            return [
                'label' => $label,
                'count' => Ticket::query()->where('status', $status)->count(),
            ];
        })->values();

        $categoryChartData = Category::query()
            ->withCount('tickets')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Category $cat): array => [
                'label' => $cat->name,
                'count' => $cat->tickets_count,
            ])
            ->values();

        $latestTickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'assignedTechnician.user'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $highPriorityTickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'assignedTechnician.user'])
            ->active()
            ->whereIn('priority', [Ticket::PRIORITY_CRITICAL, Ticket::PRIORITY_HIGH])
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 ELSE 3 END")
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $recentActivities = TicketHistory::query()
            ->with(['ticket', 'actor'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $adminSummary = $adminDb->getDashboardOverviewSummary();

        return view('staff.dashboard', compact(
            'stats',
            'warningThreshold',
            'statusChartData',
            'categoryChartData',
            'latestTickets',
            'highPriorityTickets',
            'slaWarningTickets',
            'recentActivities',
            'adminSummary'
        ));
    }
}
