@extends('layouts.portal')

@section('title', 'Dashboard Operator Instansi')
@section('header', 'Dashboard Layanan & Tiket TALAS BOGOR')
@section('subheader', 'Ajukan permohonan domain, hosting, email, keamanan aplikasi, serta pantau progres penyelesaian bersama Diskominfo')

@section('content')
    <!-- Context Toolbar -->
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#d6ded7] bg-white text-[#1b4332]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
            <div>
                <h2 class="font-display text-base font-bold text-[#10231b] sm:text-lg">{{ $user->department?->name ?? $user->name }}</h2>
                <p class="text-xs text-[#3f5249]">Operator Resmi: <span class="font-semibold text-[#10231b]">{{ $user->name }}</span> @if ($user->nip) &middot; NIP {{ $user->nip }} @endif</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('pegawai.faq.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#10231b] transition hover:border-[#1b4332] hover:bg-[#edf2ed]">
                <svg class="h-4 w-4 text-[#784f14]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></svg>
                <span>Syarat &amp; Panduan SOP</span>
            </a>
            <a href="{{ route('pegawai.tickets.create') }}" class="inline-flex items-center gap-1.5 rounded-lg border-b-2 border-[#0b2017] bg-[#1b4332] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#143325]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                <span>Ajukan Layanan / Tiket Baru</span>
            </a>
        </div>
    </div>

    @if ($pendingConfirmations->isNotEmpty())
        <div class="mb-6 flex flex-col justify-between gap-3 rounded-xl border border-[#1b4332]/30 bg-[#edf2ed] px-5 py-3.5 sm:flex-row sm:items-center">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <p class="text-xs text-[#10231b]">
                    <strong>{{ $pendingConfirmations->count() }} permohonan layanan</strong> telah selesai diproses Diskominfo dan menunggu konfirmasi dari instansi Anda.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($pendingConfirmations as $doneTicket)
                    <a href="{{ route('pegawai.tickets.show', $doneTicket) }}" class="rounded-lg bg-[#1b4332] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#143325]">
                        Tinjau {{ $doneTicket->ticket_number }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Elevated KPI Cards -->
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-[#1b4332] bg-white p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold text-[#3f5249]">Total Pengajuan</p>
                    <p class="font-display mt-2 text-2xl font-bold tracking-tight text-[#10231b] tabular-nums sm:text-3xl">{{ $stats['total'] }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-[#f8faf8] text-[#1b4332]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" /></svg>
                </span>
            </div>
            <p class="mt-2 text-[11px] text-[#3f5249]">Seluruh tiket instansi Anda</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-[#784f14] bg-white p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold text-[#3f5249]">Menunggu Respon</p>
                    <p class="font-display mt-2 text-2xl font-bold tracking-tight text-[#784f14] tabular-nums sm:text-3xl">{{ $stats['new'] }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#b45309]/20 bg-[#fbf4e4] text-[#784f14]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </span>
            </div>
            <p class="mt-2 text-[11px] text-[#3f5249]">Antrean verifikasi Diskominfo</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-amber-500 bg-white p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold text-[#3f5249]">Sedang Diproses</p>
                    <p class="font-display mt-2 text-2xl font-bold tracking-tight text-amber-700 tabular-nums sm:text-3xl">{{ $stats['in_progress'] }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63" /></svg>
                </span>
            </div>
            <p class="mt-2 text-[11px] text-[#3f5249]">Penanganan teknis bidang</p>
        </div>

        <div class="rounded-xl border border-[#d6ded7] border-t-[3px] border-t-emerald-600 bg-white p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold text-[#3f5249]">Selesai &amp; Aktif</p>
                    <p class="font-display mt-2 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums sm:text-3xl">{{ $stats['completed'] }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </span>
            </div>
            <p class="mt-2 text-[11px] text-[#3f5249]">Layanan selesai dipenuhi</p>
        </div>
    </div>

    <!-- Katalog Pengajuan Cepat TALAS BOGOR -->
    <div class="mb-6">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="font-display text-xs font-bold text-[#10231b]">Katalog Pengajuan Cepat Layanan TALAS BOGOR</h3>
            <a href="{{ route('pegawai.tickets.create') }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Lihat semua 9 layanan &rarr;</a>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('pegawai.tickets.create', ['category' => 'domain-bogorkab', 'type' => 'service_request']) }}"
               class="group rounded-xl border border-[#d6ded7] bg-white p-4 transition-all hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div class="flex items-center justify-between">
                    <img src="{{ asset('images/icons/layanan/domain-bogorkab.svg') }}" alt="" class="h-9 w-9 shrink-0">
                    <span class="rounded-full bg-[#edf2ed] px-2 py-0.5 text-[10px] font-semibold text-[#1b4332]">SOP 01</span>
                </div>
                <p class="font-display mt-3 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Domain bogorkab.go.id</p>
                <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Pendaftaran subdomain resmi SKPD/Kecamatan serta pengaturan DNS.</p>
                <p class="mt-3 text-xs font-bold text-[#784f14]">Ajukan sekarang &rarr;</p>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'domain-desa-id', 'type' => 'service_request']) }}"
               class="group rounded-xl border border-[#d6ded7] bg-white p-4 transition-all hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div class="flex items-center justify-between">
                    <img src="{{ asset('images/icons/layanan/domain-desaid.svg') }}" alt="" class="h-9 w-9 shrink-0">
                    <span class="rounded-full bg-[#edf2ed] px-2 py-0.5 text-[10px] font-semibold text-[#1b4332]">SOP 02</span>
                </div>
                <p class="font-display mt-3 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Domain desa.id</p>
                <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Pendaftaran &amp; perpanjangan domain resmi Pemerintah Desa.</p>
                <p class="mt-3 text-xs font-bold text-[#784f14]">Ajukan sekarang &rarr;</p>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'domain-hosting', 'type' => 'service_request']) }}"
               class="group rounded-xl border border-[#d6ded7] bg-white p-4 transition-all hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div class="flex items-center justify-between">
                    <img src="{{ asset('images/icons/layanan/domain-hosting.svg') }}" alt="" class="h-9 w-9 shrink-0">
                    <span class="rounded-full bg-[#edf2ed] px-2 py-0.5 text-[10px] font-semibold text-[#1b4332]">SOP 03</span>
                </div>
                <p class="font-display mt-3 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Hosting &amp; Server</p>
                <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Alokasi ruang server, CPanel, database, &amp; email kedinasan.</p>
                <p class="mt-3 text-xs font-bold text-[#784f14]">Ajukan sekarang &rarr;</p>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'pemulihan-website', 'type' => 'incident']) }}"
               class="group rounded-xl border border-[#d6ded7] bg-white p-4 transition-all hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div class="flex items-center justify-between">
                    <img src="{{ asset('images/icons/layanan/pemulihan-website.svg') }}" alt="" class="h-9 w-9 shrink-0">
                    <span class="rounded-full bg-[#fbf4e4] px-2 py-0.5 text-[10px] font-semibold text-[#784f14]">SOP 04</span>
                </div>
                <p class="font-display mt-3 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Lapor Gangguan / Insiden</p>
                <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Laporkan website down, pemulihan insiden siber, atau VA/Pentest.</p>
                <p class="mt-3 text-xs font-bold text-[#784f14]">Buat laporan &rarr;</p>
            </a>
        </div>
    </div>

    <!-- Main Workspace Grid -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Recent Submissions Table -->
        <div class="lg:col-span-8 rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <div>
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Daftar Pengajuan &amp; Progres Terbaru</h3>
                    <p class="text-[11px] text-[#3f5249]">Klik nomor tiket untuk melihat detail tahap &amp; berkomunikasi dengan admin Diskominfo</p>
                </div>
                <a href="{{ route('pegawai.tickets.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] hover:bg-[#edf2ed]">
                    Semua Tiket &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                    <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                        <tr>
                            <th class="px-5 py-3">Nomor Tiket</th>
                            <th class="px-5 py-3">Layanan / Perihal</th>
                            <th class="px-5 py-3">Pengelola Diskominfo</th>
                            <th class="px-5 py-3">Progres</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eef2ef]">
                        @forelse ($recentTickets as $ticket)
                            @php($step = $ticket->progressStepNumber())
                            <tr class="transition hover:bg-[#fafaf7]">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="inline-flex rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2 py-0.5 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#1b4332] tabular-nums">
                                        {{ $ticket->ticket_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="font-semibold text-[#10231b] hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                    <span class="text-[11px] text-[#3f5249]">{{ $ticket->category?->name }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($ticket->assignedTechnician)
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-[#1b4332] text-[10px] font-bold text-white">
                                                {{ $ticket->assignedTechnician->user->initials() }}
                                            </span>
                                            <span class="font-medium text-[#10231b]">{{ $ticket->assignedTechnician->user->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-[#6b7d73]">Menunggu penugasan</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 w-32">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-[#edf2ed] overflow-hidden ring-1 ring-inset ring-[#d6ded7]">
                                            <div class="h-full rounded-full {{ $step >= 5 ? 'bg-emerald-600' : 'bg-[#1b4332]' }}" style="width: {{ round(($step / 6) * 100) }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-bold text-[#3f5249] tabular-nums">{{ $step }}/6</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-status :ticket="$ticket" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-[#3f5249]">Belum ada pengajuan layanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Side Feeds -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Activity Rail -->
            <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
                <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Aktivitas Terakhir</h3>
                </div>
                <div class="p-5">
                    @if ($recentActivities->isNotEmpty())
                        <div class="space-y-4 border-l-2 border-[#d6ded7] pl-4">
                            @foreach ($recentActivities as $activity)
                                <div class="relative">
                                    <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-[#1b4332] ring-1 ring-[#cfd9d2]"></span>
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <a href="{{ route('pegawai.tickets.show', $activity->ticket) }}" class="font-mono font-bold text-[#1b4332] hover:underline">{{ $activity->ticket?->ticket_number }}</a>
                                        <span class="text-[#6b7d73]">{{ $activity->created_at?->diffForHumans() }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs leading-relaxed text-[#3f5249]">{{ $activity->description }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="py-4 text-center text-xs text-[#3f5249]">Belum ada aktivitas terbaru.</p>
                    @endif
                </div>
            </div>

            <!-- Notifications Card -->
            <div class="rounded-xl border border-[#d6ded7] bg-white overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                    <h3 class="font-display text-sm font-bold text-[#10231b]">Pembaruan &amp; Notifikasi</h3>
                    <a href="{{ route('pegawai.notifications.index') }}" class="text-xs font-semibold text-[#1b4332] hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-[#eef2ef]">
                    @forelse ($recentNotifications as $notif)
                        <form method="POST" action="{{ route('pegawai.notifications.read', $notif) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-start gap-2.5 px-5 py-3 text-left transition hover:bg-[#f8faf8] cursor-pointer {{ $notif->is_read ? 'opacity-70' : 'bg-[#edf2ed]/60' }}">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notif->is_read ? 'bg-[#cfd9d2]' : 'bg-[#1b4332]' }}"></span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#10231b]">{{ $notif->title }}</p>
                                    <p class="mt-0.5 text-xs text-[#3f5249] line-clamp-2">{{ $notif->message }}</p>
                                </div>
                            </button>
                        </form>
                    @empty
                        <p class="px-5 py-6 text-center text-xs text-[#3f5249]">Tidak ada notifikasi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
