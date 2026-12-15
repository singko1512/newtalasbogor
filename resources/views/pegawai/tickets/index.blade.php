@extends('layouts.portal')

@section('title', 'Daftar E-Tiket')
@section('header', 'Daftar E-Tiket & Progres Layanan')
@section('subheader', 'Pantau perkembangan status pengajuan dan lanjutkan diskusi dengan pegawai Diskominfo')

@section('content')
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-4">
        <form method="GET" action="{{ route('pegawai.tickets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nomor e-tiket, domain, atau judul..."
                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status</label>
                <select name="status" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-2 text-xs shadow-2xs">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Ticket::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Kategori</label>
                <select name="category_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-2 text-xs shadow-2xs">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-2.5 py-2 text-xs shadow-2xs">
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-[#3f5249]">Sampai</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-2.5 py-2 text-xs shadow-2xs">
                </div>
                <button type="submit" class="rounded-lg bg-[#1b4332] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">Filter</button>
                @if (request()->hasAny(['search', 'status', 'category_id', 'date_from', 'date_to']))
                    <a href="{{ route('pegawai.tickets.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold text-[#3f5249] hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <span class="text-xs font-medium text-[#3f5249]">Menampilkan <strong class="text-[#10231b] tabular-nums">{{ $tickets->total() }}</strong> pengajuan layanan</span>
            <a href="{{ route('pegawai.tickets.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325]">
                + Ajukan Layanan Baru
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nomor E-Tiket</th>
                        <th class="px-5 py-3">Perihal / Target Domain</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Tahap Progres</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Pegawai Diskominfo</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        @php($step = $ticket->progressStepNumber())
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#143325] tabular-nums">
                                    {{ $ticket->ticket_number }}
                                </a>
                                <p class="mt-1 text-[11px] text-slate-400 tabular-nums">{{ $ticket->created_at?->translatedFormat('d M Y') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-[#3f5249]">
                                    <span>{{ $ticket->typeLabel() }}</span>
                                    @if ($ticket->location_detail)
                                        <span>&middot;</span>
                                        <span class="rounded bg-blue-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#143325]">{{ $ticket->location_detail }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</td>
                            <td class="px-5 py-3.5 w-36">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden ring-1 ring-inset ring-slate-200/70">
                                        <div class="h-full rounded-full {{ $step >= 5 ? 'bg-emerald-600' : 'bg-[#1b4332]' }}" style="width: {{ round(($step / 6) * 100) }}%"></div>
                                    </div>
                                    <span class="text-[11px] font-bold text-[#3f5249] tabular-nums">{{ $step }}/6</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-status :ticket="$ticket" /></td>
                            <td class="px-5 py-3.5">
                                @if ($ticket->assignedTechnician)
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#1b4332] text-[10px] font-bold text-white">
                                            {{ $ticket->assignedTechnician->user->initials() }}
                                        </span>
                                        <span class="font-medium text-slate-700">{{ $ticket->assignedTechnician->user->name }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">Menunggu penugasan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="inline-flex items-center gap-1 rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-[#10231b] shadow-2xs hover:border-[#1b4332] hover:bg-slate-50">
                                    Detail &amp; Tanya
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-[#3f5249]">Tidak ada e-tiket ditemukan.</td>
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
