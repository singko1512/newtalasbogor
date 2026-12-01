<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $tickets = Ticket::query()
            ->with(['category', 'subcategory', 'assignedTechnician.user', 'rating'])
            ->forUser($user->id)
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.trim((string) $request->string('search')).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('ticket_number', 'like', $term)
                        ->orWhere('title', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($request->filled('category_id'), fn (Builder $q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->active()->orderBy('sort_order')->get();

        return view('pegawai.tickets.index', compact('tickets', 'categories'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $categories = Category::query()->active()->with(['subcategories' => fn ($q) => $q->active()->orderBy('name')])->orderBy('sort_order')->get();
        $departments = Department::query()->active()->orderBy('name')->get();

        $preselectedCategory = null;
        if ($request->filled('category')) {
            $preselectedCategory = $categories->firstWhere('slug', $request->string('category')->toString());
        }
        $preselectedType = in_array($request->string('type')->toString(), [Ticket::TYPE_SERVICE_REQUEST, Ticket::TYPE_INCIDENT], true)
            ? $request->string('type')->toString()
            : Ticket::TYPE_SERVICE_REQUEST;

        return view('pegawai.tickets.create', compact(
            'user',
            'categories',
            'departments',
            'preselectedCategory',
            'preselectedType'
        ));
    }

    public function store(StoreTicketRequest $request, TicketWorkflowService $workflow): RedirectResponse
    {
        $ticket = $workflow->createTicket(
            $request->user(),
            $request->validated(),
            $request->file('attachments', []),
            $request->ip()
        );

        return redirect()
            ->route('pegawai.tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_number} berhasil dibuat dan dikirim ke antrean Helpdesk Kominfo.");
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'requester',
            'department',
            'category',
            'subcategory',
            'assignedTechnician.user',
            'verifier',
            'closer',
            'initialAttachments',
            'rating',
            'assignments.technician.user',
            'assignments.assigner',
            'publicReplies' => fn ($q) => $q->with(['author.role', 'attachments'])->orderBy('created_at'),
            'histories' => fn ($q) => $q->with('actor')->where('action', '!=', 'internal_note_added')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        return view('pegawai.tickets.show', compact('ticket'));
    }

    public function closeAndRate(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('rate', $ticket);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback' => ['nullable', 'string', 'max:1000'],
            'confirm_close' => ['nullable', 'boolean'],
        ], [
            'score.required' => 'Silakan pilih rating bintang (1–5).',
        ]);

        $confirmClose = $request->boolean('confirm_close', true);

        $workflow->submitRating(
            $ticket,
            $request->user(),
            (int) $validated['score'],
            $validated['feedback'] ?? null,
            $confirmClose,
            $request->ip()
        );

        return redirect()
            ->route('pegawai.tickets.show', $ticket)
            ->with('success', 'Terima kasih! Penilaian layanan telah disimpan'.($confirmClose && $ticket->status === Ticket::STATUS_RESOLVED ? ' dan tiket resmi ditutup.' : '.'));
    }

    public function confirmClose(Request $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('closeByRequester', $ticket);

        $workflow->updateStatus(
            $ticket,
            $request->user(),
            Ticket::STATUS_CLOSED,
            'Dikonfirmasi selesai oleh pegawai pelapor.',
            $request->ip()
        );

        return redirect()
            ->route('pegawai.tickets.show', $ticket)
            ->with('success', 'Tiket berhasil dikonfirmasi selesai dan berstatus Closed.');
    }
}
