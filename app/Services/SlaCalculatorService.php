<?php

namespace App\Services;

use App\Models\SlaPolicy;
use App\Models\Ticket;
use Carbon\Carbon;

class SlaCalculatorService
{
    public const DEFAULT_TARGETS = [
        Ticket::PRIORITY_CRITICAL => ['response' => 15, 'resolution' => 240, 'threshold' => 80],
        Ticket::PRIORITY_HIGH => ['response' => 30, 'resolution' => 480, 'threshold' => 80],
        Ticket::PRIORITY_MEDIUM => ['response' => 120, 'resolution' => 1440, 'threshold' => 80],
        Ticket::PRIORITY_LOW => ['response' => 240, 'resolution' => 2880, 'threshold' => 80],
    ];

    public function getPolicyForPriority(string $priority): array
    {
        $policy = SlaPolicy::query()->where('priority', $priority)->where('is_active', true)->first();

        if ($policy) {
            return [
                'response_minutes' => $policy->response_time_minutes,
                'resolution_minutes' => $policy->resolution_time_minutes,
                'warning_threshold_percent' => $policy->warning_threshold_percent,
            ];
        }

        $fallback = self::DEFAULT_TARGETS[$priority] ?? self::DEFAULT_TARGETS[Ticket::PRIORITY_MEDIUM];

        return [
            'response_minutes' => $fallback['response'],
            'resolution_minutes' => $fallback['resolution'],
            'warning_threshold_percent' => $fallback['threshold'],
        ];
    }

    public function calculateDueDates(string $priority, Carbon $baseTime, int $pausedMinutes = 0): array
    {
        $targets = $this->getPolicyForPriority($priority);

        return [
            'response_due_at' => $baseTime->copy()->addMinutes($targets['response_minutes']),
            'resolution_due_at' => $baseTime->copy()->addMinutes($targets['resolution_minutes'] + $pausedMinutes),
        ];
    }

    public function getGlobalWarningThreshold(): int
    {
        $threshold = SlaPolicy::query()->where('is_active', true)->min('warning_threshold_percent');

        return $threshold ? (int) $threshold : 80;
    }

    public function checkAndDispatchSlaAlerts(NotificationService $notifications): int
    {
        $dispatched = 0;
        $policies = SlaPolicy::query()->get()->keyBy('priority');

        $activeTickets = Ticket::query()
            ->with(['assignedTechnician.user', 'category'])
            ->active()
            ->whereNotNull('resolution_due_at')
            ->get();

        foreach ($activeTickets as $ticket) {
            if ($ticket->status === Ticket::STATUS_PENDING) {
                continue;
            }

            $threshold = $policies->get($ticket->priority)?->warning_threshold_percent ?? 80;
            $state = $ticket->slaState($threshold);

            if ($state === 'breached' && is_null($ticket->sla_breach_notified_at)) {
                $ticket->update(['sla_breach_notified_at' => now()]);
                $url = route('staff.tickets.show', $ticket);
                $title = "SLA Terlewati: {$ticket->ticket_number}";
                $message = "Tiket \"{$ticket->title}\" telah melewati batas waktu penyelesaian SLA.";

                if ($ticket->assignedTechnician?->user) {
                    $notifications->notifyUser($ticket->assignedTechnician->user, 'sla_breached', $title, $message, $ticket, $url);
                }
                $notifications->notifyStaff('sla_breached', $title, $message, $ticket, $url, supervisorsOnly: true);
                $dispatched++;
            } elseif ($state === 'warning' && is_null($ticket->sla_warning_notified_at)) {
                $ticket->update(['sla_warning_notified_at' => now()]);
                $url = route('staff.tickets.show', $ticket);
                $title = "Mendekati Batas SLA: {$ticket->ticket_number}";
                $message = "Tiket \"{$ticket->title}\" telah mencapai {$ticket->slaProgressPercent()}% batas waktu SLA.";

                if ($ticket->assignedTechnician?->user) {
                    $notifications->notifyUser($ticket->assignedTechnician->user, 'sla_warning', $title, $message, $ticket, $url);
                }
                $notifications->notifyStaff('sla_warning', $title, $message, $ticket, $url, supervisorsOnly: true);
                $dispatched++;
            }
        }

        return $dispatched;
    }
}
