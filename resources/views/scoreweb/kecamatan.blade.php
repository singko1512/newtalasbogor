@extends('layouts.app')

@section('title', 'Scoreweb Kecamatan | ' . ($meta['judul_brand'] ?? 'TALAS BOGOR'))
@section('meta_description', 'Data penilaian pengelolaan website pemerintah kategori Kecamatan (' . $totalInstansi . ' Kecamatan) di lingkungan Pemerintah Kabupaten Bogor.')

@section('content')
    <header class="sticky top-0 z-40 border-b border-[#d6ded7] bg-white/95 text-[#10231b] shadow-[0_1px_2px_rgba(16,35,27,0.05)] backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-6 lg:px-8">
            <a href="{{ route('beranda') }}"
               class="group flex min-h-[44px] min-w-0 items-center gap-3 rounded-lg pr-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b4332]">
                <img src="{{ asset('images/logo-diskominfo-bogorkab.png') }}"
                     alt="Logo Diskominfo Kabupaten Bogor"
                     width="140"
                     height="36"
                     class="h-8 w-auto shrink-0 object-contain drop-shadow-xs sm:h-9">
                <span class="hidden h-5 w-px bg-[#d6ded7] sm:inline-block" aria-hidden="true"></span>
                <span class="min-w-0">
                    <span class="font-display block text-sm font-bold leading-tight tracking-tight text-[#10231b] sm:text-base">
                        Talas Bogor
                    </span>
                    <span class="block text-[11px] font-medium leading-tight text-[#3f5249] sm:text-xs">
                        Kabupaten Bogor
                    </span>
                </span>
            </a>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('beranda') }}#direktori"
                   class="talas-transition inline-flex min-h-[44px] items-center gap-1.5 rounded-lg border border-[#cfd9d2] bg-[#f6f5f0] px-3.5 py-2 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed] sm:text-[13px]">
                    <i data-lucide="chevron-left" class="h-4 w-4 shrink-0 text-[#1b4332]" aria-hidden="true"></i>
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('login') }}"
                   class="talas-transition hidden min-h-[44px] items-center gap-1.5 rounded-lg bg-[#1b4332] px-4 py-2 text-[13px] font-semibold text-white hover:bg-[#143325] sm:inline-flex">
                    <i data-lucide="log-in" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Login</span>
                </a>
            </div>
        </div>
    </header>

    <main id="konten-utama" class="pb-16">
        {{-- Kepala Halaman Scoreweb Kecamatan --}}
        <section class="border-b border-[#163628] bg-[#0b2017] py-10 text-white sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-3xl">
                        <div class="inline-flex items-center gap-2 text-xs font-semibold tracking-wide text-[#f2c66d] uppercase">
                            <i data-lucide="bar-chart-3" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span>Data Penilaian Pengelolaan Website Pemerintah</span>
                        </div>
                        <h1 class="font-display mt-2 text-2xl font-bold tracking-[-0.02em] text-white sm:text-3xl lg:text-[2.125rem]">
                            Kategori Website Kecamatan
                        </h1>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#d8e3dc]">
                            Pemeringkatan dan evaluasi aktifitas publikasi konten, pemutakhiran informasi berkala, serta inovasi layanan digital pada {{ $totalInstansi }} situs resmi kecamatan (<span class="font-mono text-xs text-[#f2c66d]">*.bogorkab.go.id</span>) di Kabupaten Bogor.
                        </p>
                    </div>

                    @if (! empty($summary['tertinggi']))
                        <div class="shrink-0 rounded-xl border border-white/12 bg-white/[0.05] px-4 py-3.5 sm:px-5">
                            <span class="block text-xs font-medium text-[#d8e3dc]">Capaian Poin Tertinggi</span>
                            <p class="font-display mt-1 text-xl font-bold tabular-nums text-[#f2c66d] sm:text-2xl">
                                {{ $summary['tertinggi']['total_label'] }} <span class="text-xs font-semibold text-[#d8e3dc]">poin</span>
                            </p>
                            <span class="mt-0.5 block text-xs font-semibold text-white">
                                {{ $summary['tertinggi']['instansi'] }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Ringkasan Metrik Scoreweb Kecamatan --}}
                <dl class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                    <div class="rounded-xl border border-white/12 bg-white/[0.04] px-4 py-3.5">
                        <dt class="text-xs font-medium text-[#d8e3dc]">Total Kecamatan</dt>
                        <dd class="font-display mt-1 text-2xl font-bold tabular-nums text-white">{{ number_format($summary['total_instansi'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-xl border border-white/12 bg-white/[0.04] px-4 py-3.5">
                        <dt class="text-xs font-medium text-[#d8e3dc]">Total Publikasi Konten</dt>
                        <dd class="font-display mt-1 text-2xl font-bold tabular-nums text-white">{{ number_format($summary['total_konten'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-xl border border-white/12 bg-white/[0.04] px-4 py-3.5">
                        <dt class="text-xs font-medium text-[#d8e3dc]">Total Inovasi Digital</dt>
                        <dd class="font-display mt-1 text-2xl font-bold tabular-nums text-white">{{ number_format($summary['total_inovasi'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-xl border border-white/12 bg-white/[0.04] px-4 py-3.5">
                        <dt class="text-xs font-medium text-[#d8e3dc]">Rata-Rata Skor</dt>
                        <dd class="font-display mt-1 text-2xl font-bold tabular-nums text-[#f2c66d]">{{ $summary['rata_rata'] }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Kontainer Tabel & Filter Scoreweb --}}
        <section aria-labelledby="scoreweb-tabel-judul" class="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-[#cfd9d2] bg-white shadow-[0_16px_40px_-24px_rgba(16,35,27,0.16)]">
                {{-- Rumus Penilaian Resmi --}}
                <div class="border-b border-[#dce4de] bg-[#fafaf7] px-4 py-3.5 sm:px-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <h2 id="scoreweb-tabel-judul" class="text-xs font-bold tracking-wide text-[#10231b] uppercase">
                            Keterangan Rumus Penilaian Scoreweb
                        </h2>
                        <span class="text-xs font-medium tabular-nums text-[#3f5249]">
                            Menampilkan <strong class="font-bold text-[#10231b]">{{ $filteredCount }}</strong> dari <strong class="font-bold text-[#10231b]">{{ $totalInstansi }}</strong> website kecamatan
                        </span>
                    </div>
                    <div class="mt-2 grid grid-cols-1 gap-2 text-xs text-[#3f5249] sm:grid-cols-3">
                        <div class="rounded-lg border border-[#e5ebe6] bg-white px-3 py-2">
                            <strong class="font-bold text-[#10231b]">Nilai1:</strong> Jumlah Konten &times; Bobot (60%)
                        </div>
                        <div class="rounded-lg border border-[#e5ebe6] bg-white px-3 py-2">
                            <strong class="font-bold text-[#10231b]">Nilai2:</strong> Jumlah Inovasi &times; 100 &times; Bobot (40%)
                        </div>
                        <div class="rounded-lg border border-[#e5ebe6] bg-white px-3 py-2">
                            <strong class="font-bold text-[#1b4332]">Total (poin):</strong> Nilai1 + Nilai2
                        </div>
                    </div>
                </div>

                {{-- Pencarian & Pengurutan --}}
                <form method="GET"
                      action="{{ route('scoreweb.kecamatan') }}"
                      class="border-b border-[#dce4de] bg-[#f8faf8] px-4 py-3.5 sm:px-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <label for="scoreweb-q" class="sr-only">Cari nama kecamatan atau website</label>
                            <i data-lucide="search"
                               class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#3f5249]"
                               aria-hidden="true"></i>
                            <input id="scoreweb-q"
                                   type="search"
                                   name="q"
                                   value="{{ $searchQuery }}"
                                   placeholder="Cari nama kecamatan atau alamat website (misal: Cibinong, Cileungsi)..."
                                   class="min-h-[44px] w-full rounded-lg border border-[#cfd9d2] bg-white py-2 pr-3.5 pl-10 text-xs font-medium text-[#10231b] placeholder:text-[#6b7d74] focus:border-[#1b4332] focus:outline-none sm:text-sm">
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <label for="scoreweb-sort" class="sr-only">Urutkan data Scoreweb</label>
                            <select id="scoreweb-sort"
                                    name="sort"
                                    onchange="this.form.submit()"
                                    class="min-h-[44px] rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#10231b] focus:border-[#1b4332] focus:outline-none">
                                @foreach ($sortOptions as $sortKey => $sortLabel)
                                    <option value="{{ $sortKey }}" @selected($activeSort === $sortKey)>{{ $sortLabel }}</option>
                                @endforeach
                            </select>

                            <button type="submit"
                                    class="talas-transition inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-bold text-white hover:bg-[#143325]">
                                Terapkan
                            </button>

                            @if ($searchQuery !== '' || $activeSort !== 'instansi')
                                <a href="{{ route('scoreweb.kecamatan') }}"
                                   class="talas-transition inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
                                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                                    <span>Reset</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>

                {{-- Tabel 9 Kolom Scoreweb Kecamatan --}}
                @if ($rows === [])
                    <div class="px-6 py-12 text-center">
                        <p class="font-display text-base font-bold text-[#10231b]">
                            Data kecamatan tidak ditemukan
                        </p>
                        <p class="mt-1 text-xs text-[#3f5249]">
                            Tidak ada instansi atau domain website yang cocok dengan kata kunci "{{ $searchQuery }}".
                        </p>
                        <a href="{{ route('scoreweb.kecamatan') }}"
                           class="talas-transition mt-4 inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#1b4332] bg-white px-4 py-2 text-xs font-semibold text-[#1b4332] hover:bg-[#1b4332] hover:text-white">
                            Tampilkan Seluruh {{ $totalInstansi }} Kecamatan
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-[860px] w-full divide-y divide-[#e5ebe6] text-left text-xs sm:text-sm">
                            <caption class="sr-only">
                                Tabel penilaian pengelolaan website pemerintah kategori website kecamatan ({{ $filteredCount }} baris)
                            </caption>
                            <thead class="bg-[#fafaf7] text-xs font-bold tracking-wide text-[#3f5249] uppercase">
                                <tr>
                                    <th scope="col" class="w-14 py-3.5 pr-2 pl-4 text-center sm:pl-6">No</th>
                                    <th scope="col" class="px-3 py-3.5">Instansi</th>
                                    <th scope="col" class="px-3 py-3.5">Website</th>
                                    <th scope="col" class="px-3 py-3.5 text-right whitespace-nowrap">Konten</th>
                                    <th scope="col" class="px-3 py-3.5 text-center whitespace-nowrap">Update</th>
                                    <th scope="col" class="px-3 py-3.5 text-right whitespace-nowrap">Inovasi</th>
                                    <th scope="col" class="px-3 py-3.5 text-right whitespace-nowrap">Nilai1</th>
                                    <th scope="col" class="px-3 py-3.5 text-right whitespace-nowrap">Nilai2</th>
                                    <th scope="col" class="bg-[#f2f6f3] py-3.5 pr-4 pl-3 text-right whitespace-nowrap text-[#10231b] sm:pr-6">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eef2ef] text-[#10231b]">
                                @foreach ($rows as $row)
                                    <tr class="transition-colors hover:bg-[#fafaf7]">
                                        <td class="py-3 pr-2 pl-4 text-center font-mono text-xs font-semibold tabular-nums text-[#3f5249] sm:pl-6">
                                            {{ $activeSort === 'instansi' && $searchQuery === '' ? $row['no'] : $loop->iteration }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-[#10231b]">{{ $row['instansi'] }}</span>
                                                @if ($row['peringkat'] <= 3)
                                                    <span class="rounded-sm border-l-2 border-[#d49b35] bg-[#fbf4e4] px-1.5 py-0.5 font-mono text-[11px] font-bold tabular-nums text-[#784f14]">
                                                        #{{ $row['peringkat'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            @if (! empty($row['website_url']))
                                                <a href="{{ $row['website_url'] }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1.5 font-medium text-[#1b4332] hover:text-[#0b2017] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b4332]">
                                                    <i data-lucide="globe" class="h-3.5 w-3.5 shrink-0 text-[#2d6a4f]" aria-hidden="true"></i>
                                                    <span class="break-all">{{ $row['website'] }}</span>
                                                    <span class="sr-only"> (buka di tab baru)</span>
                                                </a>
                                            @else
                                                <span class="text-[#6b7d74]">-</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono tabular-nums text-[#10231b]">
                                            {{ number_format($row['konten'], 0, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-3 text-center font-mono text-xs tabular-nums whitespace-nowrap text-[#3f5249]">
                                            {{ $row['update_label'] }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono tabular-nums text-[#10231b]">
                                            {{ number_format($row['inovasi'], 0, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono tabular-nums text-[#3f5249]">
                                            {{ $row['nilai1_label'] }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono tabular-nums text-[#3f5249]">
                                            {{ $row['nilai2_label'] }}
                                        </td>
                                        <td class="bg-[#f6f5f0]/60 py-3 pr-4 pl-3 text-right font-display font-bold tabular-nums text-[#1b4332] sm:pr-6">
                                            {{ $row['total_label'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Catatan Kaki Penilaian --}}
                <div class="border-t border-[#dce4de] bg-[#fafaf7] px-4 py-3.5 text-xs leading-relaxed text-[#3f5249] sm:px-6">
                    <p class="font-bold italic text-[#10231b]">Keterangan Penilaian:</p>
                    <p class="mt-1">
                        Nilai1 : Jumlah Konten &times; Bobot (60%) &middot;
                        Nilai2 : Jumlah Inovasi &times; 100 &times; Bobot (40%) &middot;
                        Total (poin) : Nilai1 + Nilai2
                    </p>
                </div>
            </div>
        </section>
    </main>

    @include('partials.footer', ['meta' => $meta])
@endsection
