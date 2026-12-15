@extends('layouts.portal')

@section('title', 'Permohonan Layanan Baru')
@section('header', 'Antrean Permohonan Layanan Baru')
@section('subheader', 'Tinjau pengajuan domain dan layanan OPD yang masuk lalu verifikasi dan teruskan ke petugas bidang')

@section('content')
    @include('staff.tickets.partials.nav-tabs')

    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('staff.tickets.incoming') }}" class="flex flex-1 gap-2 max-w-lg">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor e-tiket, domain, nama OPD, atau judul..."
                class="flex-1 rounded-lg border border-[#cfd9d2] px-3.5 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">Cari</button>
            @if (request('search'))
                <a href="{{ route('staff.tickets.incoming') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            @endif
        </form>
        <a href="{{ route('staff.assignments.index') }}" class="inline-flex items-center justify-center rounded-lg border border-[#b9c8be] bg-[#edf2ed] px-3.5 py-2 text-xs font-semibold text-[#143325] hover:bg-[#d6ded7]">
            Buka Penugasan Pegawai &rarr;
        </a>
    </div>

    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                <p class="text-xs font-semibold text-slate-700">Ditemukan <strong class="text-[#10231b] tabular-nums">{{ $tickets->total() }}</strong> permohonan menunggu verifikasi / penerusan</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nomor E-Tiket</th>
                        <th class="px-5 py-3">Dinas Pemohon</th>
                        <th class="px-5 py-3">Perihal / Kategori</th>
                        <th class="px-5 py-3">Prioritas &amp; SLA</th>
                        <th class="px-5 py-3">Verifikasi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#143325] tabular-nums">{{ $ticket->ticket_number }}</a>
                                <p class="mt-1 text-[11px] text-slate-400 tabular-nums">{{ $ticket->created_at?->diffForHumans() }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $ticket->requester?->name }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $ticket->department?->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 max-w-xs">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                <span class="text-[11px] text-[#3f5249]">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap space-y-1">
                                <div><x-badge-priority :ticket="$ticket" /></div>
                                <div><x-badge-sla :ticket="$ticket" :threshold="$warningThreshold" /></div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($ticket->is_verified)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Terverifikasi</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Menunggu Verifikasi</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex items-center rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325]">
                                        Verifikasi &amp; Tangani
                                    </a>
                                    @include('staff.tickets.partials.delete-button', ['ticket' => $ticket, 'redirectTo' => request()->fullUrl()])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-[#3f5249]">Semua permohonan baru sudah ditangani.</td>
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
