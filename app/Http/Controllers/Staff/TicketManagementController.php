<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Models\Technician;
use App\Models\Ticket;
use App\Services\AdminDatabaseService;
use App\Services\SlaCalculatorService;
use App\Services\TicketWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketManagementController extends Controller
{
    public function incoming(Request $request, SlaCalculatorService $sla): View
    {
        $tickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'subcategory', 'assignedTechnician.user'])
            ->where(function (Builder $q): void {
                $q->where('status', Ticket::STATUS_OPEN)
                    ->orWhere('is_verified', false);
            })
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.trim((string) $request->string('search')).'%';
                $q->where(fn (Builder $sub) => $sub->where('ticket_number', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('created_at')
            ->paginate(12)
            ->withQueryString();

        $warningThreshold = $sla->getGlobalWarningThreshold();

        return view('staff.tickets.incoming', compact('tickets', 'warningThreshold'));
    }

    public function index(Request $request, SlaCalculatorService $sla): View
    {
        $tickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'assignedTechnician.user'])
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.trim((string) $request->string('search')).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('ticket_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhereHas('requester', fn (Builder $u) => $u->where('name', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn (Builder $q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('category_id'), fn (Builder $q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('department_id'), fn (Builder $q) => $q->where('department_id', $request->integer('department_id')))
            ->when($request->filled('technician_id'), fn (Builder $q) => $q->where('assigned_technician_id', $request->integer('technician_id')))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()->orderBy('sort_order')->get();
        $departments = Department::query()->orderBy('name')->get();
        $technicians = Technician::query()->with('user')->get();
        $warningThreshold = $sla->getGlobalWarningThreshold();

        return view('staff.tickets.index', compact(
            'tickets',
            'categories',
            'departments',
            'technicians',
            'warningThreshold'
        ));
    }

    public function myTickets(Request $request, SlaCalculatorService $sla): View
    {
        $technician = $request->user()->technician;

        $tickets = Ticket::query()
            ->with(['requester', 'department', 'category', 'assignedTechnician.user'])
            ->when(
                $technician,
                fn (Builder $q) => $q->where('assigned_technician_id', $technician->id),
                fn (Builder $q) => $q->whereRaw('1 = 0')
            )
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $warningThreshold = $sla->getGlobalWarningThreshold();

        return view('staff.tickets.my', compact('tickets', 'technician', 'warningThreshold'));
    }

    public function offtask(Request $request, AdminDatabaseService $adminDb): View
    {
        $dataset = $adminDb->queryOfftaskTickets([
            'search' => (string) $request->string('search'),
            'status' => (string) $request->string('status'),
            'instansi_id' => $request->integer('instansi_id'),
            'jenis' => (string) $request->string('jenis'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return view('staff.tickets.offtask', [
            'dataset' => $dataset,
        ]);
    }

    public function show(Ticket $ticket, SlaCalculatorService $sla): View
    {
        $ticket->load([
            'requester.department',
            'department',
            'category',
            'subcategory',
            'assignedTechnician.user',
            'verifier',
            'closer',
            'initialAttachments',
            'rating',
            'assignments' => fn ($q) => $q->with(['technician.user', 'assigner'])->orderByDesc('assigned_at'),
            'replies' => fn ($q) => $q->with(['author.role', 'attachments'])->orderBy('created_at'),
            'histories' => fn ($q) => $q->with('actor')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        $technicians = Technician::query()
            ->with('user')
            ->withCount(['activeTickets'])
            ->available()
            ->orderBy('specialty')
            ->get();

        $warningThreshold = $sla->getGlobalWarningThreshold();

        return view('staff.tickets.show', compact('ticket', 'technicians', 'warningThreshold'));
    }

    public function verify(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $workflow->verifyTicket(
            $ticket,
            $request->user(),
            $validated['priority'] ?? null,
            $validated['notes'] ?? null,
            $request->ip()
        );

        return back()->with('success', "Tiket {$ticket->ticket_number} berhasil diverifikasi.");
    }

    public function updatePriority(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
        ]);

        $workflow->updatePriority($ticket, $request->user(), $validated['priority'], $request->ip());

        return back()->with('success', 'Prioritas tiket berhasil diperbarui dan SLA disesuaikan.');
    }

    public function updateStatus(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::STATUSES))],
            'resolution_summary' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === Ticket::STATUS_RESOLVED && empty(trim((string) ($validated['resolution_summary'] ?? '')))) {
            return back()->withErrors(['resolution_summary' => 'Mohon isi ringkasan penyelesaian saat mengubah status menjadi Resolved.']);
        }

        $workflow->updateStatus(
            $ticket,
            $request->user(),
            $validated['status'],
            $validated['resolution_summary'] ?? null,
            $request->ip()
        );

        return back()->with('success', 'Status tiket berhasil diperbarui menjadi '.(Ticket::STATUSES[$validated['status']] ?? $validated['status']).'.');
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('manage', $ticket);

        $ticketNumber = $ticket->ticket_number;
        $storedPaths = $ticket->attachments()
            ->pluck('stored_path')
            ->filter(fn (mixed $path): bool => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        DB::transaction(function () use ($ticket): void {
            $ticket->delete();
        });

        if ($storedPaths !== []) {
            Storage::disk('local')->delete($storedPaths);
        }

        return redirect()
            ->to($this->resolveDeleteRedirectTarget($request))
            ->with('success', "E-tiket {$ticketNumber} berhasil dihapus permanen dari database.");
    }

    private function resolveDeleteRedirectTarget(Request $request): string
    {
        $fallback = route('staff.tickets.index');
        $rawRedirect = trim((string) $request->input('_redirect', ''));

        if ($rawRedirect === '') {
            return $fallback;
        }

        $parsed = parse_url($rawRedirect);
        if (! is_array($parsed)) {
            return $fallback;
        }

        $requestHost = $request->getHost();
        if (isset($parsed['host']) && strcasecmp((string) $parsed['host'], $requestHost) !== 0) {
            return $fallback;
        }

        $path = $parsed['path'] ?? '';
        $allowedPaths = [
            parse_url(route('staff.tickets.index'), PHP_URL_PATH),
            parse_url(route('staff.tickets.incoming'), PHP_URL_PATH),
            parse_url(route('staff.tickets.my'), PHP_URL_PATH),
        ];

        if (! in_array($path, $allowedPaths, true)) {
            return $fallback;
        }

        return isset($parsed['query']) && $parsed['query'] !== ''
            ? $path.'?'.$parsed['query']
            : $path;
    }
}
