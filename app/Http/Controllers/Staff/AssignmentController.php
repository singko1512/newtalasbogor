<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Services\TicketWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $specialtyFilter = $request->string('specialty')->toString();

        $queueTickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'subcategory', 'assignedTechnician.user'])
            ->active()
            ->orderByRaw('CASE WHEN assigned_technician_id IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('created_at')
            ->paginate(10, ['*'], 'queue_page')
            ->withQueryString();

        $technicians = Technician::query()
            ->with('user.department')
            ->withCount('activeTickets')
            ->when($specialtyFilter !== '', fn (Builder $q) => $q->where('specialty', $specialtyFilter))
            ->orderBy('specialty')
            ->get();

        $recentAssignments = TicketAssignment::query()
            ->with(['ticket', 'technician.user', 'assigner'])
            ->orderByDesc('assigned_at')
            ->limit(12)
            ->get();

        return view('staff.assignments.index', compact(
            'queueTickets',
            'technicians',
            'recentAssignments',
            'specialtyFilter'
        ));
    }

    public function assign(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'technician_id' => ['required', 'exists:technicians,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'technician_id.required' => 'Pilih teknisi yang akan ditugaskan.',
        ]);

        $technician = Technician::query()->with('user')->findOrFail($validated['technician_id']);

        if (! $technician->is_available || ! $technician->user->isActive()) {
            return back()->withErrors(['technician_id' => 'Teknisi yang dipilih sedang tidak tersedia atau nonaktif.']);
        }

        // Petugas can assign unassigned tickets or take over for themselves; full reassignment belongs to Supervisor.
        $isReassigningToOther = ! is_null($ticket->assigned_technician_id)
            && $ticket->assigned_technician_id !== $technician->id
            && $technician->user_id !== $user->id;

        if ($isReassigningToOther && ! $user->isSupervisor()) {
            abort(403, 'Hanya Supervisor Helpdesk yang dapat mengalihkan penugasan ke teknisi lain.');
        }

        $workflow->assignTechnician(
            $ticket,
            $technician,
            $user,
            $validated['notes'] ?? null,
            $request->ip()
        );

        return back()->with('success', "Tiket {$ticket->ticket_number} berhasil ditugaskan kepada {$technician->user->name}.");
    }
}
