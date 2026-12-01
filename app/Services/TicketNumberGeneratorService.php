<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class TicketNumberGeneratorService
{
    /**
     * Generate a sequential ticket number formatted as HD-YYYY-00001.
     */
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $year = now()->format('Y');
            $prefix = "HD-{$year}-";

            $latestNumber = Ticket::query()
                ->where('ticket_number', 'like', $prefix.'%')
                ->orderByDesc('ticket_number')
                ->lockForUpdate()
                ->value('ticket_number');

            $nextSequence = 1;
            if ($latestNumber) {
                $parts = explode('-', $latestNumber);
                $lastSeq = (int) end($parts);
                $nextSequence = $lastSeq + 1;
            }

            return $prefix.str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
        });
    }
}
