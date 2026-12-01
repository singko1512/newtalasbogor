@props(['ticket'])
@php
    $steps = [
        'open' => 'Diajukan',
        'assigned' => 'Diterima Pegawai',
        'in_progress' => 'Diproses',
        'pending' => 'Menunggu Berkas',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',
    ];
    $keys = array_keys($steps);
    $currentIdx = array_search($ticket->status, $keys, true);
    $currentIdx = $currentIdx === false ? 0 : $currentIdx;

    $summaryText = match ($ticket->status) {
        'open' => 'Permohonan tercatat dan menunggu verifikasi awal tim Diskominfo.',
        'assigned' => 'Sudah diteruskan dan diterima oleh '.($ticket->assignedTechnician?->user?->name ?? 'pegawai Diskominfo').'.',
        'in_progress' => 'Sedang dikerjakan atau dikonfigurasi oleh '.($ticket->assignedTechnician?->user?->name ?? 'tim teknis Diskominfo').'.',
        'pending' => 'Menunggu kelengkapan berkas atau jawaban balasan dari instansi pemohon.',
        'resolved' => 'Layanan sudah aktif atau selesai diproses. Silakan diperiksa lalu dikonfirmasi.',
        'closed' => 'Permohonan layanan dinyatakan selesai dan telah ditutup.',
        default => '',
    };
@endphp

<div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
    <div class="flex flex-col gap-2 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-[#1b4332]"></span>
                <p class="font-display text-xs font-bold text-[#10231b]">Pelacakan Progres &mdash; {{ $steps[$ticket->status] ?? $ticket->status }}</p>
            </div>
            <p class="mt-0.5 text-xs text-[#3f5249]">{{ $summaryText }}</p>
        </div>
        <span class="inline-flex items-center rounded-full border border-[#cfd9d2] bg-white px-3 py-1 text-xs font-bold text-[#1b4332] tabular-nums">
            Tahap {{ $currentIdx + 1 }} dari 6
        </span>
    </div>

    <div class="p-5 sm:px-6">
        <div class="grid grid-cols-3 gap-y-5 sm:grid-cols-6">
            @foreach ($steps as $key => $label)
                @php
                    $idx = array_search($key, $keys, true);
                    $isCurrent = $key === $ticket->status;
                    $isDone = $idx < $currentIdx;
                    if ($key === 'pending' && $ticket->status !== 'pending' && $currentIdx > 3) {
                        $isDone = true;
                    }
                @endphp
                <div class="relative flex flex-col items-center text-center px-1">
                    @if (! $loop->last)
                        <div class="hidden sm:block absolute top-4 left-1/2 w-full h-[2.5px] {{ $isDone ? 'bg-[#1b4332]' : 'bg-[#e5ebe6]' }}"></div>
                    @endif
                    <div class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full border-2 text-xs font-bold tabular-nums transition {{ $isDone ? 'border-[#1b4332] bg-[#1b4332] text-white' : ($isCurrent ? ($key === 'pending' ? 'border-amber-500 bg-[#fbf4e4] text-[#784f14] ring-4 ring-amber-100' : 'border-[#1b4332] bg-[#1b4332] text-white ring-4 ring-[#edf2ed]') : 'border-[#cfd9d2] bg-white text-[#6b7d73]') }}">
                        @if ($isDone)
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </div>
                    <span class="mt-2.5 text-[11px] leading-tight {{ $isCurrent ? 'font-bold text-[#10231b]' : ($isDone ? 'font-semibold text-[#1b4332]' : 'text-[#6b7d73]') }}">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
