<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        $ticket = $attachment->ticket;
        $this->authorize('view', $ticket);

        // Prevent Pegawai from viewing attachments attached to internal staff notes.
        if ($attachment->ticket_reply_id && ! $request->user()->isStaff()) {
            $reply = $attachment->reply;
            if ($reply && $reply->is_internal_note) {
                abort(403, 'Anda tidak berhak mengakses lampiran ini.');
            }
        }

        if (! Storage::disk('local')->exists($attachment->stored_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        $disposition = $request->boolean('preview') && ($attachment->isImage() || $attachment->mime_type === 'application/pdf')
            ? 'inline'
            : 'attachment';

        return Storage::disk('local')->response($attachment->stored_path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => $disposition.'; filename="'.addslashes($attachment->original_name).'"',
        ]);
    }
}
