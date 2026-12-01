@extends('layouts.portal')

@section('title', 'Notifikasi Layanan')
@section('header', 'Pusat Notifikasi Dinas Pemohon')
@section('subheader', 'Pembaruan verifikasi, penugasan pegawai, balasan diskusi, dan penyelesaian layanan')

@section('content')
    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-[#1b4332]"></span>
                <p class="text-xs font-semibold text-slate-700">Total <strong class="text-[#10231b] tabular-nums">{{ $notifications->total() }}</strong> notifikasi pembaruan e-tiket</p>
            </div>
            <form method="POST" action="{{ route('pegawai.notifications.read-all') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#10231b] shadow-2xs transition hover:bg-slate-100 cursor-pointer">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($notifications as $notif)
                <div class="flex flex-col gap-3 px-5 py-4 transition sm:flex-row sm:items-center sm:justify-between {{ $notif->is_read ? 'bg-white' : 'border-l-[3px] border-l-[#1b4332] bg-blue-50/35' }}">
                    <div class="flex items-start gap-3">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $notif->is_read ? 'bg-slate-300' : 'bg-[#1b4332]' }}"></span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-xs font-bold text-slate-900">{{ $notif->title }}</p>
                                @if (! $notif->is_read)
                                    <span class="rounded-full bg-[#1b4332] px-2 py-0.5 text-[10px] font-semibold text-white">Baru</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-[#3f5249]">{{ $notif->message }}</p>
                            <p class="mt-1.5 text-[11px] text-slate-400 tabular-nums">{{ $notif->created_at?->translatedFormat('d M Y, H:i') }} ({{ $notif->created_at?->diffForHumans() }})</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('pegawai.notifications.read', $notif) }}" class="shrink-0 pl-5 sm:pl-0">
                        @csrf
                        <button type="submit" class="rounded-lg border border-[#d6ded7] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#1b4332] shadow-2xs hover:border-[#1b4332] hover:bg-slate-50 cursor-pointer">
                            Buka E-Tiket &rarr;
                        </button>
                    </form>
                </div>
            @empty
                <p class="px-5 py-12 text-center text-xs text-[#3f5249]">Belum ada notifikasi layanan.</p>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
