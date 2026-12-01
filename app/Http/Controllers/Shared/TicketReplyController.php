<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReplyRequest;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;

class TicketReplyController extends Controller
{
    public function store(StoreReplyRequest $request, Ticket $ticket, TicketWorkflowService $workflow): RedirectResponse
    {
        $user = $request->user();
        $isInternal = $user->isStaff() && $request->boolean('is_internal_note');

        $workflow->addReply(
            $ticket,
            $user,
            $request->validated('message'),
            $isInternal,
            $request->file('attachments', []),
            $request->ip()
        );

        $redirectRoute = $user->isStaff()
            ? route('staff.tickets.show', $ticket)
            : route('pegawai.tickets.show', $ticket);

        $flashMessage = $isInternal
            ? 'Catatan internal berhasil ditambahkan (hanya terlihat oleh tim Helpdesk).'
            : 'Tanggapan berhasil dikirim.';

        return redirect($redirectRoute.'#percakapan')->with('success', $flashMessage);
    }
}
