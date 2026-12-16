@extends('layouts.portal')

@section('title', 'Detail E-Tiket ' . $ticket->ticket_number)
@section('header', $ticket->ticket_number . ' — Detail & Tanya Pegawai Diskominfo')
@section('subheader', ($ticket->category?->name ?? 'Pertanyaan / Konsultasi') . ' · ' . ($ticket->department?->name ?? ''))

@section('content')
    @php
        $attachmentBaseUrl = rtrim(request()->getBaseUrl(), '/');
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('pegawai.tickets.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50">
            &larr; Kembali ke Daftar E-Tiket
        </a>
        <div class="flex items-center gap-2">
            <x-badge-priority :ticket="$ticket" />
            <x-badge-status :ticket="$ticket" />
        </div>
    </div>

    <div class="mb-5">
        <x-ticket-timeline :ticket="$ticket" />
    </div>

    @if ($ticket->status === \App\Models\Ticket::STATUS_RESOLVED || ($ticket->status === \App\Models\Ticket::STATUS_CLOSED && ! $ticket->rating))
        <div class="mb-5 flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/90 px-5 py-4 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <div>
                    <p class="text-xs font-bold text-emerald-950">
                        {{ $ticket->status === \App\Models\Ticket::STATUS_RESOLVED ? 'Layanan telah selesai diproses oleh Diskominfo' : 'Berikan penilaian layanan' }}
                    </p>
                    <p class="mt-0.5 text-xs text-emerald-800">{{ $ticket->resolution_summary ?: 'Silakan periksa hasil layanan lalu konfirmasi penyelesaian.' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-modal-open="rating-modal" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-emerald-800 cursor-pointer">
                    {{ $ticket->status === \App\Models\Ticket::STATUS_RESOLVED ? 'Konfirmasi Selesai & Nilai' : 'Beri Rating' }}
                </button>
                @if ($ticket->status === \App\Models\Ticket::STATUS_RESOLVED)
                    <form method="POST" action="{{ route('pegawai.tickets.confirm-close', $ticket) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-emerald-300 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                            Tutup Langsung
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Main Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Ticket Request Details -->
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
                </div>

                <div class="mt-4 text-sm leading-relaxed text-slate-700 whitespace-pre-line">{{ $ticket->description }}</div>

                @if ($ticket->resolution_summary)
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                        <p class="text-xs font-bold text-emerald-900">Hasil Penyelesaian dari Diskominfo</p>
                        <p class="mt-1 text-xs leading-relaxed text-emerald-950 whitespace-pre-line">{{ $ticket->resolution_summary }}</p>
                    </div>
                @endif

                @if ($ticket->initialAttachments->isNotEmpty())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <p class="text-xs font-bold text-slate-700">Dokumen &amp; Lampiran ({{ $ticket->initialAttachments->count() }})</p>
                        <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($ticket->initialAttachments as $att)
                                <div class="group flex overflow-hidden rounded-xl border border-[#d6ded7] bg-[#f8faf8] transition hover:border-[#1b4332] hover:bg-white hover:shadow-xs">
                                    <a href="{{ $attachmentBaseUrl.route('pegawai.attachments.download', $att, false) }}"
                                       class="min-w-0 flex-1 overflow-hidden">
                                        @if ($att->isImage())
                                            <img src="{{ $attachmentBaseUrl.route('pegawai.attachments.download', ['attachment' => $att, 'preview' => 1], false) }}" alt="{{ $att->original_name }}" class="h-32 w-full border-b border-[#d6ded7] object-cover">
                                        @endif
                                        <div class="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                            <span class="truncate font-semibold text-slate-800">{{ $att->original_name }}</span>
                                            <span class="ml-2 shrink-0 rounded bg-slate-200/70 px-1.5 py-0.5 text-[10px] font-semibold text-[#3f5249] tabular-nums">{{ $att->humanFileSize() }}</span>
                                        </div>
                                    </a>
                                    <a href="{{ $attachmentBaseUrl.route('pegawai.attachments.download', $att, false) }}"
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

            <!-- Discussion Thread -->
            <div id="percakapan" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-[#10231b]">Tanya Jawab dengan Pegawai Diskominfo</h3>
                        <p class="text-[11px] text-[#3f5249]">Diskusi langsung terkait syarat layanan, pembelian domain, dan perkembangan penanganan</p>
                    </div>
                    <span class="rounded-full border border-[#d6ded7] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#3f5249] tabular-nums">
                        {{ $ticket->publicReplies->count() }} pesan
                    </span>
                </div>

                <div class="divide-y divide-slate-200/80">
                    @forelse ($ticket->publicReplies as $reply)
                        @php($byStaff = $reply->author?->isStaff())
                        <div class="p-5 sm:px-6 {{ $byStaff ? 'border-l-[3px] border-l-[#1b4332] bg-blue-50/25' : 'bg-white' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold {{ $byStaff ? 'bg-[#1b4332] text-white' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $reply->author?->initials() }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">{{ $reply->author?->name }}</span>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $byStaff ? 'border-[#b9c8be] bg-[#edf2ed] text-[#143325]' : 'border-[#d6ded7] bg-slate-100 text-[#3f5249]' }}">
                                            {{ $byStaff ? 'Pegawai Diskominfo' : 'Dinas Pemohon' }}
                                        </span>
                                    </div>
                                </div>
                                <span class="text-[11px] text-slate-400 tabular-nums">{{ $reply->created_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <div class="mt-3 pl-9 text-sm leading-relaxed text-slate-700 whitespace-pre-line">{{ $reply->message }}</div>
                            @if ($reply->attachments->isNotEmpty())
                                <div class="mt-3 pl-9 flex flex-wrap gap-2">
                                    @foreach ($reply->attachments as $att)
                                        <a href="{{ $attachmentBaseUrl.route('pegawai.attachments.download', $att, false) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] shadow-2xs hover:bg-slate-50">
                                            <span>{{ $att->original_name }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $att->humanFileSize() }})</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-xs text-[#3f5249]">Belum ada diskusi. Kirim pertanyaan pertama Anda melalui formulir di bawah.</p>
                    @endforelse
                </div>

                @if ($ticket->status !== \App\Models\Ticket::STATUS_CLOSED)
                    <form method="POST" action="{{ route('pegawai.tickets.replies.store', $ticket) }}" enctype="multipart/form-data" class="border-t border-[#e5ebe6] bg-[#f8faf8] p-5 sm:p-6">
                        @csrf
                        <label for="reply-message" class="block text-xs font-bold text-[#10231b]">Tulis Pertanyaan atau Balasan</label>
                        <textarea id="reply-message" name="message" rows="3" required
                            placeholder="Tanyakan progres, kelengkapan berkas, atau hal teknis ke pegawai Diskominfo..."
                            class="mt-2 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2.5 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15"></textarea>

                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"
                                class="text-xs text-[#3f5249] file:mr-3 file:rounded-lg file:border file:border-[#cfd9d2] file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 cursor-pointer">
                            <button type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">
                                Kirim Pesan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <!-- Metadata Sidebar -->
        <div class="space-y-5">
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Pegawai Penanggung Jawab</h3>
                @if ($ticket->assignedTechnician)
                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#1b4332] text-xs font-bold text-white shadow-2xs">
                            {{ $ticket->assignedTechnician->user->initials() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[#10231b]">{{ $ticket->assignedTechnician->user->name }}</p>
                            <p class="truncate text-xs font-semibold text-[#1b4332]">{{ $ticket->assignedTechnician->specialty }}</p>
                        </div>
                    </div>
                    @if ($ticket->currentAssignment)
                        <p class="mt-3 border-t border-slate-100 pt-2.5 text-[11px] text-[#3f5249] tabular-nums">
                            Ditugaskan: {{ $ticket->currentAssignment->assigned_at?->translatedFormat('d M Y, H:i') }}
                        </p>
                    @endif
                @else
                    <p class="mt-2.5 text-xs text-[#3f5249]">Menunggu penugasan pegawai Diskominfo yang membidangi layanan ini.</p>
                @endif
            </div>

            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Rincian Pengajuan</h3>
                <dl class="mt-3 divide-y divide-slate-100 text-xs">
                    <div class="flex justify-between gap-2 py-2"><dt class="text-[#3f5249]">Kategori</dt><dd class="text-right font-semibold text-slate-900">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</dd></div>
                    @if ($ticket->subcategory)
                        <div class="flex justify-between gap-2 py-2"><dt class="text-[#3f5249]">Subkategori</dt><dd class="text-right text-slate-800">{{ $ticket->subcategory->name }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-2 py-2"><dt class="text-[#3f5249]">Dinas Pemohon</dt><dd class="text-right font-medium text-slate-800">{{ $ticket->department?->name }}</dd></div>
                    @if ($ticket->location_detail)
                        <div class="flex justify-between gap-2 py-2"><dt class="text-[#3f5249]">Domain / Sistem</dt><dd class="text-right font-mono font-bold text-[#143325]">{{ $ticket->location_detail }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-2 py-2"><dt class="text-[#3f5249]">Tanggal Ajuan</dt><dd class="text-right tabular-nums text-slate-700">{{ $ticket->created_at?->translatedFormat('d M Y, H:i') }}</dd></div>
                    <div class="flex justify-between gap-2 pt-2"><dt class="text-[#3f5249]">Target Selesai SLA</dt><dd class="text-right font-semibold tabular-nums text-[#10231b]">{{ $ticket->resolution_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}</dd></div>
                </dl>
            </div>

            @if ($ticket->rating)
                <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-amber-400 p-5">
                    <h3 class="text-xs font-bold text-[#3f5249]">Penilaian Anda</h3>
                    <p class="mt-2 text-base font-bold text-amber-500">{{ $ticket->rating->score }} / 5 Bintang</p>
                    @if ($ticket->rating->feedback)
                        <p class="mt-1.5 text-xs italic text-[#3f5249]">"{{ $ticket->rating->feedback }}"</p>
                    @endif
                </div>
            @endif

            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
                <h3 class="text-xs font-bold text-[#3f5249]">Riwayat Status</h3>
                <div class="mt-3 space-y-3 border-l-2 border-[#d6ded7] pl-3.5">
                    @foreach ($ticket->histories as $history)
                        <div class="relative">
                            <span class="absolute -left-[19px] top-1.5 h-2 w-2 rounded-full bg-slate-400"></span>
                            <p class="text-xs text-slate-800">{{ $history->description }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">{{ $history->created_at?->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Rating & Close Modal -->
    <div id="rating-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 backdrop-blur-[1px] p-4">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-6 py-4">
                <h3 class="text-sm font-bold text-[#10231b]">Konfirmasi &amp; Penilaian Layanan</h3>
                <button type="button" data-modal-close class="text-lg leading-none text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('pegawai.tickets.rate', $ticket) }}" class="p-6 space-y-4">
                @csrf
                @if ($ticket->status === \App\Models\Ticket::STATUS_RESOLVED)
                    <input type="hidden" name="confirm_close" value="1">
                @endif
                <div data-rating-picker>
                    <label class="block text-xs font-semibold text-slate-700">Skor Kepuasan Layanan</label>
                    <input type="hidden" name="score" value="5">
                    <div class="mt-2 flex items-center gap-2">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" data-star-value="{{ $i }}" class="text-3xl leading-none text-amber-400 transition hover:scale-110 cursor-pointer">&#9733;</button>
                        @endfor
                    </div>
                </div>
                <div>
                    <label for="rating-feedback" class="block text-xs font-semibold text-slate-700">Masukan / Komentar (Opsional)</label>
                    <textarea id="rating-feedback" name="feedback" rows="3" placeholder="Tuliskan catatan atas kecepatan atau kualitas layanan..."
                        class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-800 cursor-pointer">
                        Simpan &amp; Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
