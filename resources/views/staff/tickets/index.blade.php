@extends('layouts.portal')

@section('title', 'Pengelolaan Semua E-Tiket')
@section('header', 'Manajemen Seluruh E-Tiket')
@section('subheader', 'Kelola, verifikasi, tetapkan prioritas, tugaskan petugas bidang, dan perbarui status seluruh laporan OPD')

@section('content')
    @include('staff.tickets.partials.nav-tabs')

    <!-- Multi-Filter Form -->
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-4 sm:p-5">
        <form method="GET" action="{{ route('staff.tickets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nomor e-tiket, domain, atau nama pemohon..."
                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status</label>
                <select name="status" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Ticket::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Prioritas</label>
                <select name="priority" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Prioritas</option>
                    @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)
                        <option value="{{ $key }}" @selected(request('priority') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Kategori</label>
                <select name="category_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Petugas Diskominfo</label>
                <select name="technician_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Petugas</option>
                    @foreach ($technicians as $tech)
                        <option value="{{ $tech->id }}" @selected(request('technician_id') == $tech->id)>{{ $tech->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Dinas / OPD Pemohon</label>
                <select name="department_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Instansi / OPD</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
            </div>
            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">Terapkan Filter</button>
                <a href="{{ route('staff.tickets.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tickets Table -->
    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <p class="text-xs font-semibold text-[#3f5249]">Total ditemukan: <strong class="text-[#10231b] tabular-nums">{{ $tickets->total() }}</strong> e-tiket</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Nomor E-Tiket</th>
                        <th class="px-4 py-3">Pemohon &amp; OPD</th>
                        <th class="px-4 py-3">Judul &amp; Target</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Tanggal Ajuan</th>
                        <th class="px-4 py-3">Pegawai</th>
                        <th class="px-4 py-3">Status &amp; SLA</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#143325] tabular-nums">{{ $ticket->ticket_number }}</a>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $ticket->requester?->name }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $ticket->department?->name }}</p>
                            </td>
                            <td class="px-4 py-3.5 max-w-[240px]">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                @if ($ticket->location_detail)
                                    <span class="mt-0.5 inline-block rounded bg-blue-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#143325]">{{ $ticket->location_detail }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap"><x-badge-priority :ticket="$ticket" /></td>
                            <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-[#3f5249]">{{ $ticket->created_at?->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3.5">
                                @if ($ticket->assignedTechnician)
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#1b4332] text-[10px] font-bold text-white">
                                            {{ $ticket->assignedTechnician->user->initials() }}
                                        </span>
                                        <span class="font-medium text-slate-700">{{ $ticket->assignedTechnician->user->name }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">Belum ditugaskan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap space-y-1">
                                <div><x-badge-status :ticket="$ticket" /></div>
                                <div><x-badge-sla :ticket="$ticket" :threshold="$warningThreshold" /></div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex items-center rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs font-semibold text-[#10231b] shadow-2xs hover:border-[#1b4332] hover:bg-slate-50">
                                        Kelola
                                    </a>
                                    @include('staff.tickets.partials.delete-button', ['ticket' => $ticket, 'label' => 'Hapus', 'redirectTo' => request()->fullUrl()])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-xs text-[#3f5249]">Tidak ada e-tiket ditemukan.</td>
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
