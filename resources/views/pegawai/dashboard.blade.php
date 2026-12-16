@extends('layouts.portal')

@section('title', 'Beranda Operator Instansi')
@section('header', 'Dashboard Layanan & Tiket TALAS BOGOR')

@section('content')
    {{-- Sapaan Ringkas & Satu Aksi Utama --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-lg font-bold text-[#10231b] sm:text-xl">
                Halo, {{ $user->department?->name ?? $user->name }}
            </h2>
            <p class="mt-0.5 text-sm text-[#3f5249]">
                Pilih layanan yang ingin diajukan atau pantau status permohonan Anda di bawah ini.
            </p>
        </div>
        <a href="{{ route('pegawai.tickets.create') }}"
           class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-lg border-b-2 border-[#0b2017] bg-[#1b4332] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#143325] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b4332]">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            <span>Ajukan Layanan Baru</span>
        </a>
    </div>

    @if ($canManageApplications)
        <div class="mb-6 grid gap-4 sm:grid-cols-2">
            <article class="overflow-hidden rounded-lg border-b-2 border-cyan-700 bg-cyan-500 text-white shadow-sm">
                <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5">
                    <div>
                        <p class="font-display text-4xl font-bold leading-none tabular-nums">{{ number_format($applicationsCount, 0, ',', '.') }}</p>
                        <h3 class="mt-3 text-sm font-medium">Aplikasi</h3>
                    </div>
                    <svg class="h-16 w-20 shrink-0 text-cyan-700/60" viewBox="0 0 80 64" fill="currentColor" aria-hidden="true">
                        <path d="M3 42h14v19H3zM23 15h14v46H23zM43 29h14v32H43zM63 7h14v54H63z" />
                    </svg>
                </div>
                <div class="flex border-t border-cyan-400/70 bg-cyan-600">
                    <a href="{{ route('pegawai.aplikasi.index') }}" class="flex flex-1 items-center justify-center px-3 py-2.5 text-xs font-bold text-white transition hover:bg-cyan-700">
                        Lihat Data <span aria-hidden="true" class="ml-1.5">&rarr;</span>
                    </a>
                    <a href="{{ route('pegawai.aplikasi.index', ['create' => 1]) }}" class="flex flex-1 items-center justify-center border-l border-cyan-400/70 px-3 py-2.5 text-xs font-bold text-white transition hover:bg-cyan-700">
                        + Tambah Aplikasi
                    </a>
                </div>
            </article>

            <article class="overflow-hidden rounded-lg border-b-2 border-sky-700 bg-sky-500 text-white shadow-sm">
                <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5">
                    <div>
                        <p class="font-display text-4xl font-bold leading-none tabular-nums">{{ number_format($emailsCount, 0, ',', '.') }}</p>
                        <h3 class="mt-3 text-sm font-medium">Email</h3>
                    </div>
                    <svg class="h-16 w-20 shrink-0 text-sky-700/60" viewBox="0 0 80 64" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true">
                        <rect x="7" y="12" width="66" height="42" rx="4" />
                        <path d="m9 16 31 22 31-22" />
                    </svg>
                </div>
                <div class="flex border-t border-sky-400/70 bg-sky-600">
                    <a href="{{ route('pegawai.emails.index') }}" class="flex flex-1 items-center justify-center px-3 py-2.5 text-xs font-bold text-white transition hover:bg-sky-700">
                        Lihat Data <span aria-hidden="true" class="ml-1.5">&rarr;</span>
                    </a>
                </div>
            </article>
        </div>
    @endif

    {{-- Pengingat Konfirmasi Selesai (Hanya Tampil Jika Ada yang Perlu Ditinjau) --}}
    @if ($pendingConfirmations->isNotEmpty())
        <div class="mb-6 flex flex-col justify-between gap-3 rounded-xl border border-[#1b4332]/30 bg-[#edf2ed] px-5 py-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <p class="text-sm text-[#10231b]">
                    <strong>{{ $pendingConfirmations->count() }} permohonan layanan</strong> sudah selesai dikerjakan Diskominfo. Mohon periksa dan konfirmasi hasilnya.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($pendingConfirmations as $doneTicket)
                    <a href="{{ route('pegawai.tickets.show', $doneTicket) }}"
                       class="inline-flex min-h-[38px] items-center rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#143325]">
                        Periksa {{ $doneTicket->ticket_number }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Ringkasan Status Pengajuan (1 Strip Ringkas, Mudah Dibaca Sekilas) --}}
    <div class="mb-8 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total Pengajuan</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-[#10231b] tabular-nums">{{ $stats['total'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Menunggu Respon</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-[#784f14] tabular-nums">{{ $stats['new'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Sedang Diproses</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-amber-700 tabular-nums">{{ $stats['in_progress'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Selesai</dt>
                <dd class="font-display mt-1 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">{{ $stats['completed'] }}</dd>
            </div>
        </dl>
    </div>

    {{-- Pilihan Layanan Cepat dengan Bahasa Awam --}}
    <div class="mb-8">
        <div class="mb-3.5 flex items-baseline justify-between gap-4">
            <div>
                <h3 class="font-display text-base font-bold text-[#10231b]">Mau urus apa hari ini?</h3>
                <p class="text-xs text-[#3f5249]">Klik salah satu layanan di bawah untuk langsung mengisi formulir permohonan.</p>
            </div>
            <a href="{{ route('pegawai.tickets.create') }}" class="shrink-0 text-xs font-semibold text-[#1b4332] hover:underline">
                Lihat semua 10 layanan &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('pegawai.tickets.create', ['category' => 'domain-bogorkab', 'type' => 'service_request']) }}"
               class="group flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 transition hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <img src="{{ asset('images/icons/layanan/domain-bogorkab.svg') }}" alt="" class="h-10 w-10 shrink-0">
                        <svg class="h-4 w-4 text-[#6b7d73] transition-transform group-hover:translate-x-0.5 group-hover:text-[#1b4332]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </div>
                    <p class="font-display mt-3.5 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Pendaftaran dan Perubahan Domain Bogorkab</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Buat alamat website baru atau ubah pengaturan DNS domain dinas/kecamatan.</p>
                </div>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'domain-desa-id', 'type' => 'service_request']) }}"
               class="group flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 transition hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <img src="{{ asset('images/icons/layanan/domain-desaid.svg') }}" alt="" class="h-10 w-10 shrink-0">
                        <svg class="h-4 w-4 text-[#6b7d73] transition-transform group-hover:translate-x-0.5 group-hover:text-[#1b4332]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </div>
                    <p class="font-display mt-3.5 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Pendaftaran Domain Desa.id</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Daftar baru atau perpanjang alamat website resmi Pemerintah Desa.</p>
                </div>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'permohonan-website-aplikasi', 'type' => 'service_request']) }}"
               class="group flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 transition hover:border-[#1b4332] hover:bg-[#fafaf7]">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <img src="{{ asset('images/icons/layanan/domain-hosting.svg') }}" alt="" class="h-10 w-10 shrink-0">
                        <svg class="h-4 w-4 text-[#6b7d73] transition-transform group-hover:translate-x-0.5 group-hover:text-[#1b4332]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </div>
                    <p class="font-display mt-3.5 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">Permohonan Layanan Website dan Aplikasi</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Ajukan layanan website/aplikasi baru, hosting Pusat Data, atau uji keamanan.</p>
                </div>
            </a>

            <a href="{{ route('pegawai.tickets.create', ['category' => 'pemulihan-website', 'type' => 'incident']) }}"
               class="group flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 transition hover:border-[#926018] hover:bg-[#fafaf7]">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <img src="{{ asset('images/icons/layanan/pemulihan-website.svg') }}" alt="" class="h-10 w-10 shrink-0">
                        <svg class="h-4 w-4 text-[#6b7d73] transition-transform group-hover:translate-x-0.5 group-hover:text-[#784f14]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </div>
                    <p class="font-display mt-3.5 text-sm font-bold text-[#10231b] group-hover:text-[#784f14]">Penanganan Gangguan dan Pemulihan Layanan</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">Laporkan jika website tidak bisa diakses, bermasalah, atau butuh pemulihan.</p>
                </div>
            </a>
        </div>
    </div>

    {{-- Daftar Pengajuan Terbaru (Lebar Penuh, Lapang, & Ada Panduan Jika Kosong) --}}
    <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <div class="flex items-center justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <div>
                <h3 class="font-display text-sm font-bold text-[#10231b]">Daftar Pengajuan Terbaru</h3>
                <p class="text-xs text-[#3f5249]">Klik nomor tiket untuk melihat progres pengerjaan atau membalas pesan petugas.</p>
            </div>
            @if ($recentTickets->isNotEmpty())
                <a href="{{ route('pegawai.tickets.index') }}" class="shrink-0 rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] hover:bg-[#edf2ed]">
                    Semua Tiket &rarr;
                </a>
            @endif
        </div>

        @if ($recentTickets->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                    <thead class="bg-[#f8faf8] text-left text-xs font-semibold text-[#3f5249]">
                        <tr>
                            <th class="px-5 py-3">Nomor Tiket</th>
                            <th class="px-5 py-3">Keperluan / Layanan</th>
                            <th class="px-5 py-3">Petugas Diskominfo</th>
                            <th class="px-5 py-3">Progres</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eef2ef]">
                        @foreach ($recentTickets as $ticket)
                            @php($step = $ticket->progressStepNumber())
                            <tr class="transition hover:bg-[#fafaf7]">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="inline-flex rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2.5 py-1 font-mono font-bold text-[#10231b] hover:border-[#1b4332] hover:text-[#1b4332] tabular-nums">
                                        {{ $ticket->ticket_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('pegawai.tickets.show', $ticket) }}" class="font-semibold text-[#10231b] hover:text-[#1b4332] line-clamp-1">{{ $ticket->title }}</a>
                                    <span class="text-xs text-[#3f5249]">{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($ticket->assignedTechnician)
                                        <span class="font-medium text-[#10231b]">{{ $ticket->assignedTechnician->user->name }}</span>
                                    @else
                                        <span class="text-[#6b7d73]">Menunggu petugas</span>
                                    @endif
                                </td>
                                <td class="w-36 px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#edf2ed] ring-1 ring-inset ring-[#d6ded7]">
                                            <div class="h-full rounded-full {{ $step >= 5 ? 'bg-emerald-600' : 'bg-[#1b4332]' }}" style="width: {{ round(($step / 6) * 100) }}%"></div>
                                        </div>
                                        <span class="text-xs font-bold text-[#3f5249] tabular-nums">{{ $step }}/6</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap"><x-badge-status :ticket="$ticket" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <p class="font-display text-sm font-bold text-[#10231b]">Belum ada pengajuan layanan</p>
                <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-[#3f5249]">
                    Silakan pilih salah satu layanan di atas atau klik tombol <strong>Ajukan Layanan Baru</strong> untuk membuat permohonan pertama Anda.
                </p>
            </div>
        @endif
    </div>
@endsection
