@extends('layouts.portal')

@section('title', 'Penugasan Pegawai Diskominfo')
@section('header', 'Penugasan & Distribusi Beban Kerja')
@section('subheader', 'Distribusikan e-tiket layanan domain dan konsultasi berdasarkan keahlian pegawai Diskominfo')

@section('content')
    @php($isSupervisor = auth()->user()->isSupervisor())

    @include('staff.tickets.partials.nav-tabs')

    <!-- Filter Keahlian -->
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <a href="{{ route('staff.assignments.index') }}"
           class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs transition {{ $specialtyFilter === '' ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
            Semua Bidang
        </a>
        @foreach (\App\Models\Technician::SPECIALTIES as $spec)
            <a href="{{ route('staff.assignments.index', ['specialty' => $spec]) }}"
               class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs transition {{ $specialtyFilter === $spec ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $spec }}
            </a>
        @endforeach
    </div>

    <!-- Technician Workload Cards -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($technicians as $tech)
            @php($ratio = $tech->max_concurrent_tickets > 0 ? min(100, round(($tech->active_tickets_count / $tech->max_concurrent_tickets) * 100)) : 0)
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] {{ $tech->is_available ? 'border-t-emerald-600' : 'border-t-slate-400' }} p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tech->is_available ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-[#d6ded7] bg-slate-100 text-[#3f5249]' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $tech->is_available ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        {{ $tech->is_available ? 'Tersedia' : 'Sibuk / Cuti' }}
                    </span>
                    <span class="text-xs font-bold tabular-nums text-[#10231b]">{{ $tech->active_tickets_count }}/{{ $tech->max_concurrent_tickets }}</span>
                </div>
                <div class="mt-3 flex items-center gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-[11px] font-bold text-white">
                        {{ $tech->user->initials() }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[#10231b]">{{ $tech->user->name }}</p>
                        <p class="truncate text-xs font-semibold text-[#1b4332]">{{ $tech->specialty }}</p>
                    </div>
                </div>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $ratio >= 85 ? 'bg-amber-500' : 'bg-[#1b4332]' }}" style="width: {{ $ratio }}%"></div>
                </div>
                @if ($tech->skill_notes)
                    <p class="mt-2 line-clamp-2 text-[11px] text-[#3f5249]">{{ $tech->skill_notes }}</p>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Active Ticket Assignment Queue -->
    <div class="mb-6 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <h3 class="text-sm font-bold text-[#10231b]">Antrean Penugasan &amp; Alih Tugas E-Tiket Aktif</h3>
            <p class="text-xs text-[#3f5249]">E-tiket yang belum memiliki penanggung jawab ditampilkan pada urutan teratas</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">E-Tiket</th>
                        <th class="px-5 py-3">Kategori &amp; Subkategori</th>
                        <th class="px-5 py-3">Prioritas &amp; Status</th>
                        <th class="px-5 py-3">Pegawai Saat Ini</th>
                        <th class="px-5 py-3">Tugaskan / Alihkan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($queueTickets as $ticket)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('staff.tickets.show', $ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#143325] tabular-nums">{{ $ticket->ticket_number }}</a>
                                <p class="mt-1 max-w-xs truncate font-semibold text-slate-900">{{ $ticket->title }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $ticket->requester?->name }} &middot; {{ $ticket->department?->code }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                <p class="font-semibold">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</p>
                                @if ($ticket->subcategory)
                                    <p class="text-[11px] text-[#3f5249]">{{ $ticket->subcategory->name }} ({{ $ticket->subcategory->default_specialty }})</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 space-y-1">
                                <div><x-badge-priority :ticket="$ticket" /></div>
                                <div><x-badge-status :ticket="$ticket" /></div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($ticket->assignedTechnician)
                                    <p class="font-semibold text-slate-900">{{ $ticket->assignedTechnician->user->name }}</p>
                                    <p class="text-[11px] text-[#1b4332] font-medium">{{ $ticket->assignedTechnician->specialty }}</p>
                                @else
                                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Belum Ditugaskan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($isSupervisor || is_null($ticket->assigned_technician_id))
                                    <form method="POST" action="{{ route('staff.tickets.assign', $ticket) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="technician_id" required class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs shadow-2xs">
                                            <option value="">-- Pilih Pegawai Bidang --</option>
                                            @foreach ($technicians as $tech)
                                                @if ($tech->is_available && $tech->user->isActive())
                                                    <option value="{{ $tech->id }}" @selected($ticket->assigned_technician_id === $tech->id)>
                                                        {{ $tech->user->name }} ({{ $tech->specialty }})
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">
                                            Tugaskan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] italic text-slate-400">Alih tugas oleh Supervisor</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($queueTickets->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $queueTickets->links() }}</div>
        @endif
    </div>

    <!-- Assignment & Reassignment History -->
    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <h3 class="text-sm font-bold text-[#10231b]">Riwayat Penugasan &amp; Pergantian Penanggung Jawab</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Waktu Penugasan</th>
                        <th class="px-5 py-3">Nomor E-Tiket</th>
                        <th class="px-5 py-3">Pegawai Ditugaskan</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Ditugaskan Oleh</th>
                        <th class="px-5 py-3">Status Tugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($recentAssignments as $log)
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5 tabular-nums text-[#3f5249]">{{ $log->assigned_at?->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('staff.tickets.show', $log->ticket) }}" class="inline-flex rounded-md border border-[#d6ded7] bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b] hover:text-[#1b4332]">{{ $log->ticket?->ticket_number }}</a>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $log->technician?->user?->name }}
                                <span class="text-[11px] font-normal text-[#3f5249]">({{ $log->technician?->specialty }})</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $log->assignment_type === 'reassigned' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-blue-50 text-[#143325]' }}">
                                    {{ $log->assignment_type === 'reassigned' ? 'Alih Penugasan' : 'Penugasan Awal' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $log->assigner?->name }}</td>
                            <td class="px-5 py-3.5">
                                @if ($log->is_current)
                                    <span class="font-semibold text-emerald-700">Penanggung Jawab Aktif</span>
                                @else
                                    <span class="text-slate-400">Digantikan ({{ $log->unassigned_at?->translatedFormat('d M, H:i') }})</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
