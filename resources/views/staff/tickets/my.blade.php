@extends('layouts.portal')

@section('title', 'Tugas Penanganan Saya')
@section('header', 'Daftar Tugas Saya')
@section('subheader', 'E-tiket dan pertanyaan antar-dinas yang saat ini ditugaskan kepada Anda')

@section('content')
    @include('staff.tickets.partials.nav-tabs')

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach (['' => 'Semua Tugas', 'assigned' => 'Diterima', 'in_progress' => 'Diproses', 'pending' => 'Menunggu Berkas', 'resolved' => 'Selesai'] as $key => $label)
                <a href="{{ route('staff.tickets.my', $key ? ['status' => $key] : []) }}"
                   class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs transition {{ request('status', '') === $key ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        @if ($technician)
            <span class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-1.5 text-xs font-semibold text-[#10231b]">
                <span class="h-2 w-2 rounded-full bg-[#1b4332]"></span>
                Keahlian Bidang: <strong class="text-[#143325]">{{ $technician->specialty }}</strong>
            </span>
        @endif
    </div>

    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nomor E-Tiket</th>
                        <th class="px-5 py-3">Pemohon &amp; Dinas</th>
                        <th class="px-5 py-3">Perihal Layanan</th>
                        <th class="px-5 py-3">Prioritas</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Progres SLA</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        @php($pct = $ticket->slaProgressPercent())
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#143325] tabular-nums">{{ $ticket->ticket_number }}</a>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $ticket->requester?->name }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $ticket->department?->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 max-w-xs">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                <p class="text-[11px] text-[#3f5249]">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-priority :ticket="$ticket" /></td>
                            <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-status :ticket="$ticket" /></td>
                            <td class="px-5 py-3.5 w-36">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden ring-1 ring-inset ring-slate-200/70">
                                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-600' : ($pct >= $warningThreshold ? 'bg-amber-500' : 'bg-[#1b4332]') }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="text-[11px] font-bold tabular-nums text-[#3f5249]">{{ $pct }}%</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex items-center rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325]">
                                        Buka &amp; Tangani
                                    </a>
                                    @include('staff.tickets.partials.delete-button', ['ticket' => $ticket, 'redirectTo' => request()->fullUrl()])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-xs text-[#3f5249]">Belum ada e-tiket yang ditugaskan kepada Anda pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $tickets->links() }}</div>
        @endif
    </div>
@endsection
