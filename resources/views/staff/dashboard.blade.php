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

    {{-- 4 Menu Utama Dashboard Admin (Database & Layanan TALAS BOGOR) --}}
    <div class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        {{-- Menu 1: Data Tiket Layanan --}}
        <article class="flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf2ed] text-[#1b4332]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" /></svg>
                    </span>
                    <span class="rounded-full bg-[#fbf4e4] px-2.5 py-0.5 text-[11px] font-bold text-[#784f14]">Menu Utama 1</span>
                </div>
                <h3 class="font-display mt-3 text-base font-bold text-[#10231b]">Data Tiket Layanan</h3>
                <p class="mt-1 text-xs text-[#3f5249]">Kelola antrean E-Tiket aktif dan riwayat permohonan layanan database.</p>
                <dl class="mt-3.5 grid grid-cols-2 gap-2 rounded-lg border border-[#e5ebe6] bg-[#f8faf8] p-2.5 text-xs">
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">E-Tiket Portal</dt>
                        <dd class="font-display text-lg font-bold text-[#10231b] tabular-nums">{{ number_format($adminSummary['tickets_active'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">Riwayat DB</dt>
                        <dd class="font-display text-lg font-bold text-[#1b4332] tabular-nums">{{ number_format($adminSummary['offtask_total'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[#eef2ef] pt-3">
                <a href="{{ route('staff.tickets.index') }}" class="inline-flex flex-1 items-center justify-center rounded-lg bg-[#1b4332] px-3 py-2 text-xs font-bold text-white hover:bg-[#143325] transition">
                    Semua E-Tiket
                </a>
                <a href="{{ route('staff.tickets.offtask') }}" class="inline-flex items-center justify-center rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed] transition">
                    Riwayat DB
                </a>
            </div>
        </article>

        {{-- Menu 2: Data Aplikasi --}}
        <article class="flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf2ed] text-[#1b4332]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                    </span>
                    <span class="rounded-full bg-[#edf2ed] px-2.5 py-0.5 text-[11px] font-bold text-[#1b4332]">Menu Utama 2</span>
                </div>
                <h3 class="font-display mt-3 text-base font-bold text-[#10231b]">Data Aplikasi</h3>
                <p class="mt-1 text-xs text-[#3f5249]">Inventaris aplikasi pemerintah daerah beserta server, domain, dan PIC.</p>
                <dl class="mt-3.5 grid grid-cols-2 gap-2 rounded-lg border border-[#e5ebe6] bg-[#f8faf8] p-2.5 text-xs">
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">Total Aplikasi</dt>
                        <dd class="font-display text-lg font-bold text-[#10231b] tabular-nums">{{ number_format($adminSummary['aplikasi_total'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">Status Aktif</dt>
                        <dd class="font-display text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($adminSummary['aplikasi_aktif'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
            <div class="mt-4 border-t border-[#eef2ef] pt-3">
                <a href="{{ route('staff.aplikasi.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-[#1b4332] bg-white px-3 py-2 text-xs font-bold text-[#1b4332] hover:bg-[#1b4332] hover:text-white transition">
                    Buka Data Aplikasi &rarr;
                </a>
            </div>
        </article>

        {{-- Menu 3: Data Website Instansi (Query Database + 6 Sub Menu) --}}
        <article class="flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#0b2017] text-[#d49b35]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" /></svg>
                    </span>
                    <span class="rounded-full bg-[#edf2ed] px-2.5 py-0.5 text-[11px] font-bold text-[#1b4332]">Menu Utama 3</span>
                </div>
                <div class="mt-3 flex items-baseline justify-between gap-2">
                    <h3 class="font-display text-base font-bold text-[#10231b]">Data Website Instansi</h3>
                    <span class="font-display text-sm font-bold text-[#1b4332] tabular-nums">{{ number_format($adminSummary['website_total'], 0, ',', '.') }}</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-1.5">
                    @foreach ($adminSummary['website_categories'] as $slug => $cat)
                        <a href="{{ route('staff.websites.category', $slug) }}"
                           class="flex items-center justify-between rounded-lg border border-[#e5ebe6] bg-[#f8faf8] px-2.5 py-1.5 text-[11px] font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed] transition">
                            <span class="truncate">{{ $cat['short_label'] }}</span>
                            <span class="ml-1 font-bold text-[#1b4332] tabular-nums">{{ $cat['total'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="mt-4 border-t border-[#eef2ef] pt-3">
                <a href="{{ route('staff.websites.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-[#1b4332] bg-white px-3 py-2 text-xs font-bold text-[#1b4332] hover:bg-[#1b4332] hover:text-white transition">
                    Query 6 Kategori Website &rarr;
                </a>
            </div>
        </article>

        {{-- Menu 4: Data Email Bogorkab --}}
        <article class="flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf2ed] text-[#1b4332]">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                    </span>
                    <span class="rounded-full bg-[#edf2ed] px-2.5 py-0.5 text-[11px] font-bold text-[#1b4332]">Menu Utama 4</span>
                </div>
                <h3 class="font-display mt-3 text-base font-bold text-[#10231b]">Data Email Bogorkab</h3>
                <p class="mt-1 text-xs text-[#3f5249]">Direktori akun email kedinasan @bogorkab.go.id per ASN dan instansi.</p>
                <dl class="mt-3.5 grid grid-cols-2 gap-2 rounded-lg border border-[#e5ebe6] bg-[#f8faf8] p-2.5 text-xs">
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">Total Akun</dt>
                        <dd class="font-display text-lg font-bold text-[#10231b] tabular-nums">{{ number_format($adminSummary['emails_total'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[#3f5249]">Instansi</dt>
                        <dd class="font-display text-lg font-bold text-[#1b4332] tabular-nums">{{ number_format($adminSummary['emails_instansi_count'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
            <div class="mt-4 border-t border-[#eef2ef] pt-3">
                <a href="{{ route('staff.emails.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-[#1b4332] bg-white px-3 py-2 text-xs font-bold text-[#1b4332] hover:bg-[#1b4332] hover:text-white transition">
                    Buka Data Email &rarr;
                </a>
            </div>
        </article>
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
                                        <span class="text-xs text-[#3f5249]">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</span>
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
