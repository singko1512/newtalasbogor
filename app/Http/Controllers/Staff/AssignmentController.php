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

        if ($ticket->assigned_technician_id === $technician->id) {
            return back()->withErrors(['technician_id' => 'Tiket saat ini sudah ditugaskan ke bidang tersebut.']);
        }

        // Pengalihan tugas diperbolehkan untuk Supervisor, admin bidang yang sedang menangani tiket (handover salah kategori),
        // tiket yang belum ditugaskan, atau saat admin mengambil alih tugas untuk bidangnya sendiri.
        $isCurrentAssignee = $user->technician && $ticket->assigned_technician_id === $user->technician->id;
        $isTakingOverForSelf = $technician->user_id === $user->id;
        $canAssign = $user->isSupervisor()
            || is_null($ticket->assigned_technician_id)
            || $isCurrentAssignee
            || $isTakingOverForSelf;

        if (! $canAssign) {
            abort(403, 'Anda tidak memiliki akses untuk mengalihkan tiket milik bidang lain.');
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
