@extends('layouts.portal')

@section('title', 'Laporan & Analitik Layanan')
@section('header', 'Laporan & Analitik Penanganan Layanan')
@section('subheader', 'Evaluasi performa layanan domain/infrastruktur, kecepatan respon, kepatuhan SLA, serta ekspor dokumen')

@section('content')
    @php
        $summary = $report['summary'];
        $filters = $report['filters'];
        $isSupervisor = auth()->user()->isSupervisor();
    @endphp

    <!-- Filter & Export Toolbar -->
    <div class="mb-6 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
        <form method="GET" action="{{ route('staff.reports.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Dinas / Instansi</label>
                <select name="department_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Instansi / OPD</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected($filters['department_id'] == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Kategori Layanan</label>
                <select name="category_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($filters['category_id'] == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-end gap-2 lg:col-span-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">
                    Tampilkan
                </button>
                @if ($isSupervisor)
                    <a href="{{ route('staff.reports.export.pdf', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-red-700">
                        Ekspor PDF
                    </a>
                    <a href="{{ route('staff.reports.export.excel', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-emerald-700">
                        Ekspor Excel
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Elevated Summary KPI Cards -->
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-4 sm:p-5">
            <p class="text-xs font-semibold text-[#3f5249]">Total E-Tiket Periode</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-[#10231b] sm:text-3xl">{{ $summary['total_tickets'] }}</p>
            <p class="mt-1.5 text-[11px] text-[#3f5249]">{{ $summary['completed_tickets'] }} selesai &middot; {{ $summary['active_tickets'] }} aktif</p>
        </div>
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-4 sm:p-5">
            <p class="text-xs font-semibold text-[#3f5249]">Rata-Rata Respon</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-[#1b4332] sm:text-3xl">{{ $summary['avg_response_minutes'] }} <span class="text-xs font-semibold">mnt</span></p>
            <p class="mt-1.5 text-[11px] text-[#3f5249]">Waktu respon pertama</p>
        </div>
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-sky-600 p-4 sm:p-5">
            <p class="text-xs font-semibold text-[#3f5249]">Rata-Rata Selesai</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-[#10231b] sm:text-3xl">{{ $summary['avg_resolution_hours'] }} <span class="text-xs font-semibold">jam</span></p>
            <p class="mt-1.5 text-[11px] text-[#3f5249]">Tidak termasuk jeda berkas</p>
        </div>
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-emerald-600 p-4 sm:p-5">
            <p class="text-xs font-semibold text-emerald-700">Kepatuhan SLA</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-emerald-700 sm:text-3xl">{{ $summary['sla_compliance_rate'] }}%</p>
            <p class="mt-1.5 text-[11px] text-emerald-700">{{ $summary['sla_met_count'] }} layanan memenuhi SLA</p>
        </div>
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-red-600 p-4 sm:p-5">
            <p class="text-xs font-semibold text-red-700">Melewati SLA</p>
            <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums text-red-700 sm:text-3xl">{{ $summary['sla_breached_count'] }}</p>
            <p class="mt-1.5 text-[11px] text-[#3f5249]">Rating: {{ $summary['avg_rating'] ? number_format($summary['avg_rating'], 2) . ' / 5' : '-' }}</p>
        </div>
    </div>

    <!-- Breakdown Charts & Metrics -->
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
            <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="text-sm font-bold text-[#10231b]">E-Tiket per Status</h3>
            </div>
            <div class="p-5 space-y-3">
                @foreach ($report['status_breakdown'] as $row)
                    <div>
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold text-[#10231b]">{{ $row['label'] }}</span>
                            <span class="font-bold tabular-nums text-[#1b4332]">{{ $row['count'] }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-[#edf2ed] overflow-hidden">
                            <div class="h-full bg-[#1b4332] rounded-full" style="width: {{ $summary['total_tickets'] > 0 ? round(($row['count'] / $summary['total_tickets']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
            <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="text-sm font-bold text-[#10231b]">Layanan per Kategori</h3>
            </div>
            <div class="p-5 space-y-3">
                @forelse ($report['category_breakdown'] as $row)
                    <div>
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold text-slate-700">{{ $row['name'] }}</span>
                            <span class="font-bold tabular-nums text-[#10231b]">{{ $row['count'] }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-[#1b4332] rounded-full" style="width: {{ $summary['total_tickets'] > 0 ? round(($row['count'] / $summary['total_tickets']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-[#3f5249]">Belum ada data kategori pada periode ini.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
            <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h3 class="text-sm font-bold text-[#10231b]">Pengajuan per Dinas / OPD</h3>
            </div>
            <div class="p-5 space-y-3">
                @forelse ($report['department_breakdown'] as $row)
                    <div>
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold text-slate-700">{{ $row['name'] }}</span>
                            <span class="font-bold tabular-nums text-[#10231b]">{{ $row['count'] }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-[#1b4332] rounded-full" style="width: {{ $summary['total_tickets'] > 0 ? round(($row['count'] / $summary['total_tickets']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-[#3f5249]">Belum ada data dinas pada periode ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Technician Performance Table -->
    <div class="mb-6 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <h3 class="text-sm font-bold text-[#10231b]">Performa Penanganan Teknisi Diskominfo</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nama Pegawai</th>
                        <th class="px-5 py-3">Bidang Keahlian</th>
                        <th class="px-5 py-3">Ditugaskan</th>
                        <th class="px-5 py-3">Selesai</th>
                        <th class="px-5 py-3">Rata-Rata Selesai</th>
                        <th class="px-5 py-3">Kepatuhan SLA</th>
                        <th class="px-5 py-3">Rating OPD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($report['technician_performance'] as $tech)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $tech['name'] }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1b4332]">{{ $tech['specialty'] }}</td>
                            <td class="px-5 py-3.5 tabular-nums font-semibold">{{ $tech['assigned_count'] }}</td>
                            <td class="px-5 py-3.5 tabular-nums font-semibold text-emerald-700">{{ $tech['resolved_count'] }}</td>
                            <td class="px-5 py-3.5 tabular-nums">{{ $tech['avg_resolution_hours'] !== null ? $tech['avg_resolution_hours'] . ' jam' : '-' }}</td>
                            <td class="px-5 py-3.5 tabular-nums">{{ $tech['sla_compliance'] !== null ? $tech['sla_compliance'] . '%' : '-' }}</td>
                            <td class="px-5 py-3.5 tabular-nums">{{ $tech['avg_rating'] !== null ? $tech['avg_rating'] . ' / 5' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- SLA Breached Tickets -->
    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="border-b border-[#e5ebe6] bg-red-50/50 px-5 py-4">
            <h3 class="text-sm font-bold text-red-700">Daftar E-Tiket yang Melewati Batas SLA ({{ $report['sla_breached_tickets']->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nomor E-Tiket</th>
                        <th class="px-5 py-3">Perihal Laporan</th>
                        <th class="px-5 py-3">Prioritas</th>
                        <th class="px-5 py-3">Pegawai</th>
                        <th class="px-5 py-3">Batas SLA</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report['sla_breached_tickets'] as $breached)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('staff.tickets.show', $breached) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:text-[#1b4332]">{{ $breached->ticket_number }}</a>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $breached->title }}</td>
                            <td class="px-5 py-3.5"><x-badge-priority :ticket="$breached" /></td>
                            <td class="px-5 py-3.5">{{ $breached->assignedTechnician?->user?->name ?? 'Belum ditugaskan' }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-red-700">{{ $breached->resolution_due_at?->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-3.5"><x-badge-status :ticket="$breached" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-[#3f5249]">Tidak ada e-tiket yang melewati SLA pada periode yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
