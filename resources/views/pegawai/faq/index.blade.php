@extends('layouts.portal')

@section('title', 'Syarat & Panduan Layanan')
@section('header', 'Syarat Pengajuan & Panduan Layanan Diskominfo')
@section('subheader', 'Informasi persyaratan domain .go.id, pengajuan hosting VPS, SSL, dan konsultasi teknis')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-5">
            <form method="GET" action="{{ route('pegawai.faq.index') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] flex flex-col gap-3 p-4 sm:flex-row">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pertanyaan, domain .go.id, SSL, atau VPS..."
                    class="flex-1 rounded-lg border border-[#cfd9d2] px-3.5 py-2 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                <select name="category_id" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">Cari Panduan</button>
            </form>

            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] divide-y divide-slate-200/80 overflow-hidden">
                @forelse ($faqs as $faq)
                    <details class="group p-5 open:bg-blue-50/20">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4">
                            <div>
                                @if ($faq->category)
                                    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[10px] font-semibold text-[#143325]">{{ $faq->category->name }}</span>
                                @endif
                                <h3 class="mt-1.5 text-sm font-bold text-[#10231b] group-hover:text-[#1b4332]">{{ $faq->question }}</h3>
                            </div>
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-[#3f5249] transition group-open:rotate-180 group-open:border-[#1b4332] group-open:text-[#1b4332]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </span>
                        </summary>
                        <div class="mt-3 border-t border-slate-100 pt-3 text-xs leading-relaxed text-[#3f5249] whitespace-pre-line">{{ $faq->answer }}</div>
                    </details>
                @empty
                    <p class="p-10 text-center text-xs text-[#3f5249]">Belum ada panduan yang sesuai dengan pencarian Anda.</p>
                @endforelse
            </div>
        </div>

        <div>
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-6">
                <h3 class="text-sm font-bold text-[#10231b]">Masih Perlu Bertanya?</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-[#3f5249]">
                    Ajukan pertanyaan langsung ke pegawai Diskominfo melalui sistem e-tiket agar seluruh percakapan terdokumentasi dan dapat dilacak progresnya.
                </p>
                <a href="{{ route('pegawai.tickets.create', ['category' => 'konsultasi-pertanyaan-layanan', 'type' => 'incident']) }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-[#1b4332] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325]">
                    Tanya Pegawai Diskominfo
                </a>
                <div class="mt-5 border-t border-slate-100 pt-4 space-y-2 text-xs text-[#3f5249]">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Jam Layanan</span>
                        <span class="font-semibold text-slate-800 text-right">{{ $supportHours }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Kontak Desk</span>
                        <span class="font-semibold text-slate-800 text-right">{{ $supportExtension }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
