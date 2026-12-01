<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Department;
use App\Models\Technician;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportAnalyticsService
{
    public function __construct(
        private readonly SlaCalculatorService $slaCalculator,
    ) {}

    /**
     * @param  array{start_date?: ?string, end_date?: ?string, department_id?: ?int, category_id?: ?int}  $filters
     * @return array<string, mixed>
     */
    public function buildReport(array $filters): array
    {
        $startDate = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])->startOfDay()
            : now()->subDays(29)->startOfDay();

        $endDate = ! empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'])->endOfDay()
            : now()->endOfDay();

        $departmentId = ! empty($filters['department_id']) ? (int) $filters['department_id'] : null;
        $categoryId = ! empty($filters['category_id']) ? (int) $filters['category_id'] : null;

        $tickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'subcategory', 'assignedTechnician.user', 'rating'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId))
            ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->orderByDesc('created_at')
            ->get();

        $warningThreshold = $this->slaCalculator->getGlobalWarningThreshold();

        $totalTickets = $tickets->count();
        $completedTickets = $tickets->filter(fn (Ticket $t) => $t->isCompleted());

        $responseMinutesList = $tickets
            ->filter(fn (Ticket $t) => ! is_null($t->first_response_at))
            ->map(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->first_response_at)));

        $resolutionMinutesList = $completedTickets
            ->filter(fn (Ticket $t) => ! is_null($t->resolved_at ?? $t->closed_at))
            ->map(function (Ticket $t): int {
                $doneAt = $t->resolved_at ?? $t->closed_at;
                $gross = max(0, $t->created_at->diffInMinutes($doneAt));

                return max(0, $gross - $t->sla_paused_minutes);
            });

        $slaMetCount = $tickets->filter(fn (Ticket $t) => $t->slaState($warningThreshold) === 'met')->count();
        $slaBreachedTickets = $tickets->filter(fn (Ticket $t) => $t->slaState($warningThreshold) === 'breached')->values();

        $slaEvaluatedCount = $slaMetCount + $slaBreachedTickets->count();
        $slaComplianceRate = $slaEvaluatedCount > 0 ? round(($slaMetCount / $slaEvaluatedCount) * 100, 1) : 100.0;

        $statusBreakdown = collect(Ticket::STATUSES)->map(function (string $label, string $key) use ($tickets): array {
            return [
                'status' => $key,
                'label' => $label,
                'count' => $tickets->where('status', $key)->count(),
            ];
        })->values();

        $categoryBreakdown = Category::query()->orderBy('sort_order')->get()->map(function (Category $cat) use ($tickets): array {
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'count' => $tickets->where('category_id', $cat->id)->count(),
            ];
        })->filter(fn (array $row) => $row['count'] > 0)->values();

        $departmentBreakdown = Department::query()->orderBy('name')->get()->map(function (Department $dept) use ($tickets): array {
            return [
                'id' => $dept->id,
                'code' => $dept->code,
                'name' => $dept->name,
                'count' => $tickets->where('department_id', $dept->id)->count(),
            ];
        })->filter(fn (array $row) => $row['count'] > 0)->values();

        $technicianPerformance = Technician::query()
            ->with('user')
            ->get()
            ->map(function (Technician $tech) use ($tickets, $warningThreshold): array {
                $techTickets = $tickets->where('assigned_technician_id', $tech->id);
                $resolved = $techTickets->filter(fn (Ticket $t) => $t->isCompleted());
                $avgResMinutes = $resolved->count() > 0
                    ? $resolved->avg(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->resolved_at ?? $t->closed_at) - $t->sla_paused_minutes))
                    : null;

                $met = $resolved->filter(fn (Ticket $t) => $t->slaState($warningThreshold) === 'met')->count();
                $rated = $techTickets->filter(fn (Ticket $t) => ! is_null($t->rating));

                return [
                    'technician_id' => $tech->id,
                    'name' => $tech->user->name,
                    'specialty' => $tech->specialty,
                    'assigned_count' => $techTickets->count(),
                    'resolved_count' => $resolved->count(),
                    'avg_resolution_hours' => $avgResMinutes !== null ? round($avgResMinutes / 60, 1) : null,
                    'sla_compliance' => $resolved->count() > 0 ? round(($met / $resolved->count()) * 100, 1) : null,
                    'avg_rating' => $rated->count() > 0 ? round($rated->avg(fn (Ticket $t) => $t->rating->score), 2) : null,
                ];
            })
            ->sortByDesc('assigned_count')
            ->values();

        return [
            'filters' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'department_id' => $departmentId,
                'category_id' => $categoryId,
            ],
            'summary' => [
                'total_tickets' => $totalTickets,
                'completed_tickets' => $completedTickets->count(),
                'active_tickets' => $totalTickets - $completedTickets->count(),
                'avg_response_minutes' => $responseMinutesList->count() > 0 ? (int) round($responseMinutesList->avg()) : 0,
                'avg_resolution_hours' => $resolutionMinutesList->count() > 0 ? round($resolutionMinutesList->avg() / 60, 1) : 0.0,
                'sla_met_count' => $slaMetCount,
                'sla_breached_count' => $slaBreachedTickets->count(),
                'sla_compliance_rate' => $slaComplianceRate,
                'avg_rating' => $tickets->filter(fn (Ticket $t) => ! is_null($t->rating))->avg(fn (Ticket $t) => $t->rating->score),
            ],
            'status_breakdown' => $statusBreakdown,
            'category_breakdown' => $categoryBreakdown,
            'department_breakdown' => $departmentBreakdown,
            'technician_performance' => $technicianPerformance,
            'sla_breached_tickets' => $slaBreachedTickets,
            'tickets' => $tickets,
        ];
    }
}
