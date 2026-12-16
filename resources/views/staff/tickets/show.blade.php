@extends('layouts.portal')

@section('title', 'Kelola E-Tiket ' . $ticket->ticket_number)
@section('header', $ticket->ticket_number . ' — Kelola Permohonan & Tanya Jawab')
@section('subheader', ($ticket->department?->name ?? 'OPD') . ' · ' . ($ticket->category?->name ?? 'Pertanyaan / Konsultasi'))

@section('content')
    @php
        $currentUser = auth()->user();
        $isSupervisor = $currentUser->isSupervisor();
        $myTechnician = $currentUser->technician;
        $attachmentBaseUrl = rtrim(request()->getBaseUrl(), '/');
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('staff.tickets.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50">
            &larr; Kembali ke Semua E-Tiket
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if ($ticket->is_verified)
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Terverifikasi</span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">Perlu Verifikasi</span>
            @endif
            <x-badge-priority :ticket="$ticket" />
            <x-badge-status :ticket="$ticket" />
            <x-badge-sla :ticket="$ticket" :threshold="$warningThreshold" />
            @include('staff.tickets.partials.delete-button', ['ticket' => $ticket, 'label' => 'Hapus E-Tiket'])
        </div>
    </div>

    <div class="mb-5">
        <x-ticket-timeline :ticket="$ticket" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Main Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Ticket Request Summary Card -->
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-l-4 border-l-[#1b4332] p-6">
                <div class="border-b border-slate-100 pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-[#10231b]">{{ $ticket->ticket_number }}</span>
                        <span class="rounded-md border border-[#d6ded7] bg-white px-2 py-0.5 text-[11px] font-semibold text-[#3f5249]">{{ $ticket->typeLabel() }}</span>
                        @if ($ticket->location_detail)
                            <span class="rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#143325]">{{ $ticket->location_detail }}</span>
                        @endif
                    </div>
                    <h2 class="mt-2.5 text-lg font-bold text-[#10231b]">{{ $ticket->title }}</h2>
                    <p class="mt-1.5 text-xs text-[#3f5249]">
                        Pemohon: <strong class="text-slate-800">{{ $ticket->requester?->name }}</strong> ({{ $ticket->department?->name }}) &middot; {{ $ticket->created_at?->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>

                <div class="mt-4 text-sm leading-relaxed text-slate-700 whitespace-pre-line">{{ $ticket->description }}</div>

                @if ($ticket->resolution_summary)
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                        <p class="text-xs font-bold text-emerald-900">Ringkasan Penyelesaian</p>
                        <p class="mt-1 text-xs leading-relaxed text-emerald-950 whitespace-pre-line">{{ $ticket->resolution_summary }}</p>
                    </div>
                @endif

                @if ($ticket->initialAttachments->isNotEmpty())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <p class="text-xs font-bold text-slate-700">Lampiran Pemohon ({{ $ticket->initialAttachments->count() }})</p>
                        <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($ticket->initialAttachments as $att)
                                <div class="group flex overflow-hidden rounded-xl border border-[#d6ded7] bg-[#f8faf8] transition hover:border-[#1b4332] hover:bg-white hover:shadow-xs">
                                    <a href="{{ $attachmentBaseUrl.route('staff.attachments.download', $att, false) }}"
                                       class="min-w-0 flex-1 overflow-hidden">
                                        @if ($att->isImage())
                                            <img src="{{ $attachmentBaseUrl.route('staff.attachments.download', ['attachment' => $att, 'preview' => 1], false) }}" alt="{{ $att->original_name }}" class="h-32 w-full border-b border-[#d6ded7] object-cover">
                                        @endif
                                        <div class="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                            <span class="truncate font-semibold text-slate-800">{{ $att->original_name }}</span>
                                            <span class="ml-2 shrink-0 rounded bg-slate-200/70 px-1.5 py-0.5 text-[10px] font-semibold text-[#3f5249] tabular-nums">{{ $att->humanFileSize() }}</span>
                                        </div>
                                    </a>
                                    <a href="{{ $attachmentBaseUrl.route('staff.attachments.download', $att, false) }}"
                                       download="{{ $att->original_name }}"
                                       class="inline-flex shrink-0 items-center border-l border-[#d6ded7] px-3 text-xs font-bold text-[#1b4332] hover:bg-white">
                                        Unduh
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Thread Layout (Public Replies + Internal Staff Notes) -->
            <div id="percakapan" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-[#10231b]">Tanya Jawab &amp; Catatan Internal Diskominfo</h3>
                        <p class="text-[11px] text-[#3f5249]">Catatan internal bertanda kuning bersifat rahasia dan tidak ditampilkan ke dinas pemohon</p>
                    </div>
                    <span class="rounded-full border border-[#d6ded7] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#3f5249] tabular-nums">
                        {{ $ticket->replies->count() }} pesan
                    </span>
                </div>

                <div class="divide-y divide-slate-200/80">
                    @forelse ($ticket->replies as $reply)
                        @php
                            $isInternal = $reply->is_internal_note;
                            $byStaff = $reply->author?->isStaff();
                        @endphp
                        <div class="p-5 sm:px-6 {{ $isInternal ? 'border-l-[3px] border-l-amber-500 bg-amber-50/45' : ($byStaff ? 'border-l-[3px] border-l-[#1b4332] bg-blue-50/25' : 'bg-white') }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold {{ $isInternal ? 'bg-amber-600 text-white' : ($byStaff ? 'bg-[#1b4332] text-white' : 'bg-slate-200 text-slate-700') }}">
                                        {{ $reply->author?->initials() }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">{{ $reply->author?->name }}</span>
                                        @if ($isInternal)
                                            <span class="rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-900">
                                                Catatan Internal (Khusus Diskominfo)
                                            </span>
                                        @else
                                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $byStaff ? 'border-[#b9c8be] bg-[#edf2ed] text-[#143325]' : 'border-[#d6ded7] bg-slate-100 text-[#3f5249]' }}">
                                                {{ $byStaff ? 'Pegawai Diskominfo' : 'Dinas Pemohon' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <span class="text-[11px] text-slate-400 tabular-nums">{{ $reply->created_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <div class="mt-3 pl-9 text-sm leading-relaxed text-slate-700 whitespace-pre-line">{{ $reply->message }}</div>
                            @if ($reply->attachments->isNotEmpty())
                                <div class="mt-3 pl-9 flex flex-wrap gap-2">
                                    @foreach ($reply->attachments as $att)
                                        <a href="{{ $attachmentBaseUrl.route('staff.attachments.download', $att, false) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] shadow-2xs hover:bg-slate-50">
                                            <span>{{ $att->original_name }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $att->humanFileSize() }})</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-xs text-[#3f5249]">Belum ada balasan atau catatan internal.</p>
                    @endforelse
                </div>

                <!-- Staff Reply / Internal Note Form -->
                <form id="staff-reply-box" method="POST" action="{{ route('staff.tickets.replies.store', $ticket) }}" enctype="multipart/form-data" class="border-t border-[#e5ebe6] bg-slate-50/60 p-5 sm:p-6 transition-colors">
                    @csrf
                    <div class="mb-3.5 flex flex-wrap items-center gap-2.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs has-[:checked]:border-[#1b4332] has-[:checked]:bg-[#edf2ed] has-[:checked]:text-[#10231b]">
                            <input type="radio" name="is_internal_note" value="0" checked class="text-[#1b4332]">
                            <span>Balas ke Dinas Pemohon</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-900">
                            <input type="radio" name="is_internal_note" value="1" class="text-amber-600">
                            <span>Catatan Internal (Khusus Diskominfo)</span>
                        </label>
                    </div>

                    <div id="internal-note-banner" class="mb-3 hidden rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-900">
                        Mode Catatan Internal Aktif: pesan hanya dapat dibaca oleh sesama pegawai Diskominfo.
                    </div>

                    <textarea name="message" rows="3" required placeholder="Tulis jawaban resmi untuk dinas pemohon atau catatan koordinasi internal..."
                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15"></textarea>

                    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"
                            class="text-xs text-[#3f5249] file:mr-3 file:rounded-lg file:border file:border-[#cfd9d2] file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 cursor-pointer">
                        <button id="staff-reply-submit" type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">
                            Kirim Jawaban ke Dinas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Management Sidebar -->
        <div class="space-y-5">
            <!-- Verification & Priority -->
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-emerald-600 p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Verifikasi &amp; Prioritas</h3>
                @if (! $ticket->is_verified)
                    <form method="POST" action="{{ route('staff.tickets.verify', $ticket) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-semibold text-[#3f5249]">Tetapkan Prioritas</label>
                            <select name="priority" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                                @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)
                                    <option value="{{ $key }}" @selected($ticket->priority === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="text" name="notes" placeholder="Catatan verifikasi (opsional)" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-800 cursor-pointer">
                            Verifikasi Permohonan
                        </button>
                    </form>
                @else
                    <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2.5 text-xs text-emerald-900">
                        <p class="font-bold">Diverifikasi oleh {{ $ticket->verifier?->name ?? 'Pegawai' }}</p>
                        <p class="text-[11px] text-emerald-700 tabular-nums">{{ $ticket->verified_at?->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <form method="POST" action="{{ route('staff.tickets.priority', $ticket) }}" class="mt-3 flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="priority" class="flex-1 rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs shadow-2xs">
                            @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)
                                <option value="{{ $key }}" @selected($ticket->priority === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Ubah
                        </button>
                    </form>
                @endif

                @php
                    $pct = $ticket->slaProgressPercent();
                @endphp
                <div class="mt-4 border-t border-slate-100 pt-3.5">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-medium text-[#3f5249]">Durasi SLA Berjalan</span>
                        <span class="font-bold tabular-nums text-[#10231b]">{{ $pct }}%</span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100 ring-1 ring-inset ring-slate-200/70">
                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-600' : ($pct >= $warningThreshold ? 'bg-amber-500' : 'bg-[#1b4332]') }}" style="width: {{ $pct }}%"></div>
                    </div>
                    <p class="mt-1.5 text-[11px] text-[#3f5249] tabular-nums">Target: {{ $ticket->resolution_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}</p>
                </div>
            </div>

            <!-- Technician Assignment & Handover -->
            @php
                $isCurrentAssignee = $myTechnician && $ticket->assigned_technician_id === $myTechnician->id;
                $canHandover = $isSupervisor || is_null($ticket->assigned_technician_id) || $isCurrentAssignee;
                $handoverTechnicians = $technicians->reject(
                    fn ($tech) => $tech->user_id === $currentUser->id || $tech->id === $ticket->assigned_technician_id
                );
            @endphp
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">
                    {{ $ticket->assignedTechnician ? 'Pengalihan / Handover Tugas' : 'Penugasan Pegawai Diskominfo' }}
                </h3>
                @if ($ticket->assignedTechnician)
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-[#d6ded7] bg-[#f8faf8] p-3 text-xs">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-xs font-bold text-white">
                            {{ $ticket->assignedTechnician->user->initials() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-bold text-[#10231b]">{{ $ticket->assignedTechnician->user->name }}</p>
                            <p class="truncate text-[#1b4332] font-semibold">{{ $ticket->assignedTechnician->specialty }}</p>
                            @if ($ticket->currentAssignment)
                                <p class="mt-0.5 text-[10px] text-slate-400 tabular-nums">{{ $ticket->currentAssignment->assigned_at?->translatedFormat('d M Y, H:i') }}</p>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canHandover && $handoverTechnicians->isNotEmpty())
                    <form method="POST" action="{{ route('staff.tickets.assign', $ticket) }}" class="mt-3 space-y-2.5">
                        @csrf
                        <select name="technician_id" required class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                            <option value="">-- {{ $ticket->assignedTechnician ? 'Alihkan ke Bidang Lain' : 'Pilih Bidang Tujuan' }} --</option>
                            @foreach ($handoverTechnicians as $tech)
                                <option value="{{ $tech->id }}">
                                    {{ $tech->user->name }} — {{ $tech->specialty }} ({{ $tech->active_tickets_count }})
                                </option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="{{ $ticket->assignedTechnician ? 'Alasan pengalihan tugas (opsional)' : 'Catatan penugasan (opsional)' }}" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                        <button type="submit" class="w-full rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">
                            {{ $ticket->assignedTechnician ? 'Alihkan Tugas' : 'Tugaskan Bidang' }}
                        </button>
                    </form>
                @endif

                @if ($myTechnician && $ticket->assigned_technician_id !== $myTechnician->id)
                    <form method="POST" action="{{ route('staff.tickets.assign', $ticket) }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="technician_id" value="{{ $myTechnician->id }}">
                        <button type="submit" class="w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold text-[#10231b] hover:bg-slate-50 cursor-pointer">
                            Ambil Alih ke Bidang Saya
                        </button>
                    </form>
                @endif

                @if ($ticket->assignments->isNotEmpty())
                    <div class="mt-4 border-t border-slate-100 pt-3 space-y-2">
                        <p class="text-[11px] font-bold text-slate-400">Riwayat Penanggung Jawab</p>
                        @foreach ($ticket->assignments as $assign)
                            <div class="text-[11px] text-[#3f5249]">
                                <span class="font-semibold text-slate-800">{{ $assign->technician?->user?->name }}</span>
                                &middot; {{ $assign->assignment_type === 'reassigned' ? 'Alih tugas' : ($assign->assignment_type === 'auto' ? 'Otomatis' : 'Awal') }}
                                <p class="text-slate-400 tabular-nums">{{ $assign->assigned_at?->translatedFormat('d M Y, H:i') }} ({{ $assign->assigner?->name }})</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Update Status -->
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Perbarui Progres Status</h3>
                <form method="POST" action="{{ route('staff.tickets.status', $ticket) }}" class="mt-3 space-y-2.5">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                        @foreach (\App\Models\Ticket::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($ticket->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <textarea name="resolution_summary" rows="3" placeholder="Ringkasan penyelesaian / keterangan domain aktif (wajib saat Selesai)..."
                        class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">{{ old('resolution_summary', $ticket->resolution_summary) }}</textarea>
                    <button type="submit" class="w-full rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">
                        Simpan Pembaruan Status
                    </button>
                </form>
            </div>

            <!-- Audit Trail -->
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Log Aktivitas</h3>
                <div class="mt-3 max-h-56 space-y-3 overflow-y-auto border-l-2 border-[#d6ded7] pl-3.5">
                    @foreach ($ticket->histories as $history)
                        <div class="relative">
                            <span class="absolute -left-[19px] top-1.5 h-2 w-2 rounded-full bg-slate-400"></span>
                            <p class="text-[11px] text-slate-700">{{ $history->description }}</p>
                            <p class="text-[10px] text-slate-400 tabular-nums">{{ $history->created_at?->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
