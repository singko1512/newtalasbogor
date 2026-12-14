@extends('layouts.portal')

@section('title', 'Data Website Instansi')
@section('header', 'Data Website Instansi Kabupaten Bogor')
@section('subheader', 'Pilih salah satu dari 6 kategori website instansi untuk menjalankan query langsung ke database')

@section('content')
    {{-- Strip Ringkasan Total --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-1 divide-y divide-[#e5ebe6] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total Instansi Website</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($websiteTotal, 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Memiliki Domain Aktif</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($websiteWithDomain, 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Belum Terisi Domain</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#784f14] tabular-nums">{{ number_format(max(0, $websiteTotal - $websiteWithDomain), 0, ',', '.') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Grid 6 Sub Menu Website Instansi --}}
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($categories as $slug => $cat)
            <article class="flex flex-col justify-between rounded-xl border border-[#d6ded7] bg-white p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)] transition hover:border-[#1b4332]">
                <div>
                    <div class="flex items-center justify-between gap-2 border-b border-[#eef2ef] pb-3">
                        <span class="rounded bg-[#edf2ed] px-2.5 py-1 font-mono text-[11px] font-bold text-[#1b4332]">{{ $cat['type'] }}</span>
                        <span class="font-display text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($cat['total'], 0, ',', '.') }}</span>
                    </div>
                    <h2 class="font-display mt-3.5 text-base font-bold text-[#10231b]">{{ $cat['label'] }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">{{ $cat['description'] }}</p>

                    <div class="mt-4 flex items-center gap-4 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 tabular-nums">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            {{ number_format($cat['with_domain'], 0, ',', '.') }} domain terdata
                        </span>
                        @if ($cat['total'] - $cat['with_domain'] > 0)
                            <span class="text-[#784f14] tabular-nums">{{ number_format($cat['total'] - $cat['with_domain'], 0, ',', '.') }} kosong</span>
                        @endif
                    </div>
                </div>

                <div class="mt-5 border-t border-[#eef2ef] pt-3.5">
                    <a href="{{ route('staff.websites.category', $slug) }}"
                       class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#143325]">
                        <span>Buka Query {{ $cat['label'] }}</span>
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
