@extends('layouts.app')

@section('title', 'Dashboard SKM | ' . ($meta['judul_brand'] ?? 'TALAS BOGOR'))
@section('meta_description', 'Dashboard Survei Kepuasan Masyarakat (SKM) terintegrasi Dinas Komunikasi dan Informatika Kabupaten Bogor.')

@section('content')
    <div class="flex min-h-screen flex-col bg-[#f6f5f0]">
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
                            Dashboard SKM
                        </span>
                        <span class="block text-[11px] font-medium leading-tight text-[#3f5249] sm:text-xs">
                            Survei Kepuasan Masyarakat &middot; Kabupaten Bogor
                        </span>
                    </span>
                </a>

                <div class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('beranda') }}#ekosistem"
                       class="talas-transition inline-flex min-h-[44px] items-center gap-1.5 rounded-lg border border-[#cfd9d2] bg-[#f6f5f0] px-3.5 py-2 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed] sm:text-[13px]">
                        <i data-lucide="chevron-left" class="h-4 w-4 shrink-0 text-[#1b4332]" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </a>
                    <a href="{{ $embedUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="talas-transition hidden min-h-[44px] items-center gap-1.5 rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed] sm:inline-flex sm:text-[13px]">
                        <i data-lucide="globe" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Buka Tab Baru</span>
                    </a>
                    <a href="{{ route('login') }}"
                       class="talas-transition hidden min-h-[44px] items-center gap-1.5 rounded-lg bg-[#1b4332] px-4 py-2 text-[13px] font-semibold text-white hover:bg-[#143325] md:inline-flex">
                        <i data-lucide="log-in" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                        <span>Login</span>
                    </a>
                </div>
            </div>
        </header>

        <main id="konten-utama" class="relative flex flex-1 flex-col">
            <div id="skm-iframe-loading"
                 class="pointer-events-none absolute inset-x-0 top-6 z-10 flex justify-center px-4">
                <div class="inline-flex items-center gap-2.5 rounded-full border border-[#d6ded7] bg-white/95 px-4 py-2 text-xs font-medium text-[#3f5249] shadow-sm">
                    <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-[#1b4332]" aria-hidden="true"></span>
                    <span>Memuat Dashboard SKM Kabupaten Bogor...</span>
                </div>
            </div>

            <iframe src="{{ $embedUrl }}"
                    title="Dashboard Survei Kepuasan Masyarakat (SKM) Kabupaten Bogor"
                    loading="eager"
                    referrerpolicy="strict-origin-when-cross-origin"
                    onload="var loader = document.getElementById('skm-iframe-loading'); if (loader) { loader.style.display = 'none'; }"
                    class="min-h-[calc(100vh-4.25rem)] w-full flex-1 border-0 bg-white"></iframe>
        </main>
    </div>
@endsection
