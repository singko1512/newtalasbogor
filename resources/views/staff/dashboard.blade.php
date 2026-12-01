@extends('layouts.portal')

@section('title', 'Dashboard Admin & Pengelola Diskominfo')
@section('header', 'Dashboard Pengelolaan Layanan TALAS BOGOR')
@section('subheader', 'Pantau antrean permohonan SKPD/Kecamatan/Desa, penugasan bidang, dan kepatuhan SLA instansi')

@section('content')
    @php
        $totalStatusCount = max(1, (int) $statusChartData->sum('count'));
        $maxCategoryCount = max(1, (int) ($categoryChartData->max('count') ?? 1));
    @endphp

    <!-- Elevated 6-Column KPI Grid -->
    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-[#1b4332] bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Total Tiket</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-[#d6ded7] bg-[#f8faf8] text-[#1b4332]">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-[#10231b] tabular-nums">{{ $stats['total'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Seluruh pengajuan instansi</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-[#784f14] bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Permohonan Baru</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-[#b45309]/25 bg-[#fbf4e4] text-[#784f14]">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-[#784f14] tabular-nums">{{ $stats['open'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Perlu verifikasi awal</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-sky-600 bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Sedang Diproses</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-sky-700 tabular-nums">{{ $stats['in_progress'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Aktif ditangani bidang</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-emerald-600 bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Selesai</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">{{ $stats['resolved'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Tuntas / layanan aktif</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-rose-600 bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Prioritas Tinggi</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-red-700 tabular-nums">{{ $stats['high_priority'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Urgensi prioritas / kritis</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-amber-500 bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-semibold text-[#3f5249]">Peringatan SLA</p>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-bold tracking-tight text-amber-700 tabular-nums">{{ $stats['sla_alert_count'] }}</p>
            <p class="mt-1 text-[11px] text-[#3f5249]">Mendekati / lewat target</p>
        </div>
    </div>

    <!-- Distribution Rows (Native Tailwind Progress Ledger) -->
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Distribusi Status Penanganan</h3>
                <span class="rounded-full bg-white border border-[#cfd9d2] px-2.5 py-0.5 text-[10px] font-semibold text-[#3f5249]">6 Tahap</span>
            </div>
            <div class="p-5 space-y-3">
                @foreach ($statusChartData as $row)
                    @php($pct = round(($row['count'] / $totalStatusCount) * 100))
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-[#10231b]">{{ $row['label'] }}</span>
                            <span class="font-bold tabular-nums text-[#1b4332]">{{ $row['count'] }} ({{ $pct }}%)</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-[#edf2ed] overflow-hidden">
                            <div class="h-full rounded-full bg-[#1b4332]" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Volume Layanan per Kategori</h3>
                <span class="rounded-full bg-white border border-[#cfd9d2] px-2.5 py-0.5 text-[10px] font-semibold text-[#3f5249]">TALAS BOGOR</span>
            </div>
            <div class="p-5 space-y-3">
                @forelse ($categoryChartData as $row)
                    @php($pct = round(($row['count'] / $maxCategoryCount) * 100))
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-[#10231b] truncate pr-2">{{ $row['label'] }}</span>
                            <span class="font-bold tabular-nums text-[#784f14]">{{ $row['count'] }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-[#edf2ed] overflow-hidden">
                            <div class="h-full rounded-full bg-[#784f14]" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-[#3f5249]">Belum ada data layanan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- High Priority & SLA Alerts -->
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Permohonan Prioritas &amp; Mendesak</h3>
                <a href="{{ route('staff.tickets.index', ['priority' => 'critical']) }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="divide-y divide-[#eef2ef]">
                @forelse ($highPriorityTickets as $ticket)
                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-[#fafaf7]">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-[#f6f5f0] border border-[#cfd9d2] px-2 py-0.5 font-mono text-xs font-bold text-[#10231b] tabular-nums">{{ $ticket->ticket_number }}</span>
                                <x-badge-priority :ticket="$ticket" />
                                <x-badge-status :ticket="$ticket" />
                            </div>
                            <p class="mt-1.5 truncate text-xs font-semibold text-[#10231b]">{{ $ticket->title }}</p>
                            <p class="mt-0.5 text-[11px] text-[#3f5249]">{{ $ticket->department?->name }} &middot; {{ $ticket->requester?->name }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1 text-xs font-semibold text-[#1b4332]">&rarr;</span>
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-xs text-[#3f5249]">Tidak ada permohonan prioritas tinggi aktif.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Mendekati / Melewati SLA (&ge; {{ $warningThreshold }}%)</h3>
                <a href="{{ route('staff.reports.index') }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Analisis SLA &rarr;</a>
            </div>
            <div class="divide-y divide-[#eef2ef]">
                @forelse ($slaWarningTickets->take(5) as $ticket)
                    @php($pct = $ticket->slaProgressPercent())
                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="block px-5 py-3.5 transition hover:bg-[#fafaf7]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded bg-[#f6f5f0] border border-[#cfd9d2] px-2 py-0.5 font-mono text-xs font-bold text-[#10231b] tabular-nums">{{ $ticket->ticket_number }}</span>
                            <x-badge-sla :ticket="$ticket" :threshold="$warningThreshold" />
                        </div>
                        <p class="mt-1.5 truncate text-xs font-semibold text-[#10231b]">{{ $ticket->title }}</p>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-2 flex-1 rounded-full bg-[#edf2ed] overflow-hidden ring-1 ring-inset ring-[#d6ded7]">
                                <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-[11px] font-bold tabular-nums {{ $pct >= 100 ? 'text-red-700' : 'text-amber-700' }}">{{ $pct }}%</span>
                        </div>
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-xs text-[#3f5249]">Seluruh tiket berada pada batas waktu SLA aman.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Latest Tickets & Activities -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Pengajuan Terbaru dari Instansi</h3>
                <a href="{{ route('staff.tickets.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-1 text-xs font-semibold text-[#1b4332] hover:bg-[#edf2ed]">Semua Tiket &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                    <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Perihal</th>
                            <th class="px-5 py-3">Instansi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Pengelola</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eef2ef]">
                        @foreach ($latestTickets as $ticket)
                            <tr class="transition hover:bg-[#fafaf7]">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#1b4332] tabular-nums">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="font-semibold text-[#10231b] hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded bg-[#edf2ed] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#1b4332]">{{ $ticket->department?->code }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-status :ticket="$ticket" /></td>
                                <td class="px-5 py-3.5 text-[#3f5249]">{{ $ticket->assignedTechnician?->user?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#10231b]">Aktivitas Penanganan</h3>
            </div>
            <div class="p-5">
                @if ($recentActivities->isNotEmpty())
                    <div class="space-y-4 border-l-2 border-[#d6ded7] pl-4">
                        @foreach ($recentActivities as $activity)
                            <div class="relative">
                                <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-[#1b4332] ring-1 ring-[#cfd9d2]"></span>
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <a href="{{ route('staff.tickets.show', $activity->ticket) }}" class="font-mono font-bold text-[#1b4332] hover:underline">{{ $activity->ticket?->ticket_number }}</a>
                                    <span class="text-[#6b7d73]">{{ $activity->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-0.5 text-xs leading-relaxed text-[#3f5249]">{{ $activity->description }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="py-4 text-center text-xs text-[#3f5249]">Belum ada aktivitas penanganan.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
