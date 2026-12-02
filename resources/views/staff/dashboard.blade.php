@extends('layouts.portal')

@section('title', 'Dashboard Admin & Pengelola Diskominfo')
@section('header', 'Dashboard Pengelolaan Layanan TALAS BOGOR')

@section('content')
    @php
        $totalStatusCount = max(1, (int) $statusChartData->sum('count'));
        $attentionTickets = $slaWarningTickets
            ->merge($highPriorityTickets)
            ->unique('id')
            ->take(5);
    @endphp

    {{-- Sapaan Ringkas & Aksi Cepat Admin --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-lg font-bold text-[#10231b] sm:text-xl">
                Ringkasan Operasional Diskominfo
            </h2>
            <p class="mt-0.5 text-sm text-[#3f5249]">
                Pantau tiket masuk, tugas bidang Anda, dan kepatuhan SLA dalam satu tampilan ringkas.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('staff.tickets.incoming') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-[#10231b] transition hover:border-[#1b4332] hover:bg-[#edf2ed]">
                <span>Permohonan Masuk</span>
                @if ($stats['open'] > 0)
                    <span class="rounded-full bg-[#fbf4e4] px-2 py-0.5 text-[11px] font-bold tabular-nums text-[#784f14]">{{ $stats['open'] }}</span>
                @endif
            </a>
            <a href="{{ route('staff.tickets.my') }}"
               class="inline-flex min-h-[40px] items-center gap-2 rounded-lg border-b-2 border-[#0b2017] bg-[#1b4332] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#143325]">
                <span>Tugas Bidang Saya</span>
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
            </a>
        </div>
    </div>

    {{-- Strip Status Ringkas (5 Angka Utama Tanpa Beban Visual) --}}
    <div class="mb-8 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-5 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total Tiket</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-[#10231b] tabular-nums">{{ $stats['total'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Baru / Terbuka</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-[#784f14] tabular-nums">{{ $stats['open'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Sedang Diproses</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-sky-700 tabular-nums">{{ $stats['in_progress'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Selesai</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">{{ $stats['resolved'] }}</dd>
            </div>
            <div class="col-span-2 px-5 py-4 sm:col-span-1">
                <dt class="text-xs font-medium text-[#3f5249]">Prioritas &amp; SLA</dt>
                <dd class="font-display mt-1 flex items-baseline gap-2 text-2xl font-bold tracking-tight tabular-nums {{ ($stats['high_priority'] + $stats['sla_alert_count']) > 0 ? 'text-red-700' : 'text-[#10231b]' }}">
                    <span>{{ $stats['sla_alert_count'] }}</span>
                    @if ($stats['high_priority'] > 0)
                        <span class="text-xs font-semibold text-[#784f14]">({{ $stats['high_priority'] }} prioritas)</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    {{-- Area Kerja Utama: Tabel Pengajuan (Kiri) + Perhatian & Ringkasan (Kanan) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Pengajuan Terbaru --}}
        <div class="lg:col-span-8 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
            <div class="flex items-center justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
                <div>
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Pengajuan Terbaru dari Instansi</h3>
                    <p class="text-xs text-[#3f5249]">Klik kode tiket untuk verifikasi, tanggapi, atau ubah status penanganan.</p>
                </div>
                <a href="{{ route('staff.tickets.index') }}" class="shrink-0 rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] hover:bg-[#edf2ed]">
                    Semua Tiket &rarr;
                </a>
            </div>

            @if ($latestTickets->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                        <thead class="bg-[#f8faf8] text-left text-xs font-semibold text-[#3f5249]">
                            <tr>
                                <th class="px-5 py-3">Kode</th>
                                <th class="px-5 py-3">Perihal &amp; Kategori</th>
                                <th class="px-5 py-3">Instansi</th>
                                <th class="px-5 py-3">Pengelola</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eef2ef]">
                            @foreach ($latestTickets as $ticket)
                                <tr class="transition hover:bg-[#fafaf7]">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2.5 py-1 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#1b4332] tabular-nums">
                                            {{ $ticket->ticket_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('staff.tickets.show', $ticket) }}" class="font-semibold text-[#10231b] hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                        <span class="text-xs text-[#3f5249]">{{ $ticket->category?->name }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="rounded bg-[#edf2ed] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#1b4332]">{{ $ticket->department?->code }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-[#3f5249]">
                                        {{ $ticket->assignedTechnician?->user?->name ?? 'Belum ditugaskan' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <x-badge-status :ticket="$ticket" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <p class="font-display text-sm font-bold text-[#10231b]">Belum ada pengajuan tiket</p>
                    <p class="mt-1 text-xs text-[#3f5249]">Tiket yang diajukan oleh operator SKPD, Kecamatan, atau Desa akan muncul di sini.</p>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Perhatian Segera & Ringkasan Progres --}}
        <div class="lg:col-span-4 space-y-6">
            {{-- Perhatian Segera (Gabungan Prioritas Tinggi & Peringatan SLA) --}}
            <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Perlu Perhatian Segera</h3>
                    <a href="{{ route('staff.tickets.index', ['priority' => 'high']) }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Lihat semua</a>
                </div>
                <div class="divide-y divide-[#eef2ef]">
                    @forelse ($attentionTickets as $ticket)
                        <a href="{{ route('staff.tickets.show', $ticket) }}" class="block px-5 py-3.5 transition hover:bg-[#fafaf7]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2 py-0.5 font-mono text-xs font-bold text-[#10231b] tabular-nums">{{ $ticket->ticket_number }}</span>
                                <x-badge-sla :ticket="$ticket" :threshold="$warningThreshold" />
                            </div>
                            <p class="mt-1.5 truncate text-xs font-semibold text-[#10231b]">{{ $ticket->title }}</p>
                            <p class="mt-0.5 text-[11px] text-[#3f5249]">{{ $ticket->department?->name }} &middot; {{ $ticket->assignedTechnician?->user?->name ?? 'Belum ditugaskan' }}</p>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-[#3f5249]">Semua tiket berada dalam batas waktu SLA yang aman.</p>
                    @endforelse
                </div>
            </div>

            {{-- Ringkasan Distribusi Status (Tautan ke Laporan Lengkap) --}}
            <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Ringkasan Status</h3>
                    <a href="{{ route('staff.reports.index') }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Laporan &amp; Grafik &rarr;</a>
                </div>
                <div class="p-5 space-y-3">
                    @foreach ($statusChartData as $row)
                        @php($pct = round(($row['count'] / $totalStatusCount) * 100))
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-[#10231b]">{{ $row['label'] }}</span>
                                <span class="font-bold tabular-nums text-[#3f5249]">{{ $row['count'] }}</span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#edf2ed]">
                                <div class="h-full rounded-full bg-[#1b4332]" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
