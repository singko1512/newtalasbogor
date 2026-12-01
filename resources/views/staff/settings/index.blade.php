@extends('layouts.portal')

@section('title', 'Pengaturan Sistem & SLA')
@section('header', 'Pengaturan SLA, Instansi & Panduan FAQ')
@section('subheader', 'Konfigurasi target waktu respon, batas waktu penyelesaian SLA, dan daftar panduan dinas pemohon')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- SLA Policies Form -->
        <form method="POST" action="{{ route('staff.settings.sla') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-6">
            @csrf
            @method('PUT')
            <div class="border-b border-slate-100 pb-3.5">
                <h2 class="text-sm font-bold text-[#10231b]">Kebijakan SLA Berdasarkan Prioritas</h2>
                <p class="mt-0.5 text-xs text-[#3f5249]">Atur target respon awal, batas waktu penyelesaian, dan persentase peringatan mendekati SLA.</p>
            </div>

            <div class="mt-4 space-y-4">
                @foreach ($slaPolicies as $policy)
                    <div class="rounded-xl border border-[#d6ded7] bg-[#f8faf8] p-4">
                        <p class="text-xs font-bold text-[#10231b]">{{ $policy->label }}</p>
                        <div class="mt-2.5 grid grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="text-[11px] font-semibold text-[#3f5249]">Target Respon (Mnt)</label>
                                <input type="number" name="policies[{{ $policy->id }}][response_time_minutes]" value="{{ $policy->response_time_minutes }}" min="5" required
                                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 tabular-nums shadow-2xs">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#3f5249]">Target Selesai (Mnt)</label>
                                <input type="number" name="policies[{{ $policy->id }}][resolution_time_minutes]" value="{{ $policy->resolution_time_minutes }}" min="15" required
                                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 tabular-nums shadow-2xs">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#3f5249]">Warning (%)</label>
                                <input type="number" name="policies[{{ $policy->id }}][warning_threshold_percent]" value="{{ $policy->warning_threshold_percent }}" min="50" max="95" required
                                    class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 tabular-nums shadow-2xs">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="mt-5 rounded-lg bg-[#1b4332] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325] cursor-pointer">
                Simpan Pengaturan SLA
            </button>
        </form>

        <!-- General Settings & FAQ Form -->
        <div class="space-y-6">
            <form method="POST" action="{{ route('staff.settings.general') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-6 space-y-3.5">
                @csrf
                @method('PUT')
                <h2 class="text-sm font-bold text-[#10231b] border-b border-slate-100 pb-3">Informasi Umum Instansi</h2>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Instansi</label>
                    <input type="text" name="agency_name" value="{{ $settings['agency_name'] ?? 'Dinas Komunikasi dan Informatika' }}" required
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Aplikasi</label>
                    <input type="text" name="app_title" value="{{ $settings['app_title'] ?? 'E-Tiket Layanan Antar-Dinas Diskominfo' }}" required
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Jam Operasional Layanan</label>
                    <input type="text" name="support_hours" value="{{ $settings['support_hours'] ?? '' }}" required
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Kontak / Ekstensi Helpdesk</label>
                    <input type="text" name="support_extension" value="{{ $settings['support_extension'] ?? '' }}" required
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                </div>
                <button type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325] cursor-pointer">
                    Simpan Pengaturan Umum
                </button>
            </form>

            <!-- Add FAQ -->
            <form method="POST" action="{{ route('staff.settings.faqs.store') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-6 space-y-3">
                @csrf
                <h2 class="text-sm font-bold text-[#10231b] border-b border-slate-100 pb-3">Tambah Panduan / FAQ Layanan</h2>
                <select name="category_id" class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                    <option value="">-- Kategori Umum --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="question" required placeholder="Pertanyaan yang sering diajukan dinas..." class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                <textarea name="answer" rows="3" required placeholder="Jawaban resmi atau rincian syarat layanan..." class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs"></textarea>
                <button type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325] cursor-pointer">
                    Tambahkan Panduan FAQ
                </button>
            </form>
        </div>
    </div>

    <!-- Existing FAQs List -->
    <div class="mt-6 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
            <h3 class="text-sm font-bold text-[#10231b]">Daftar Panduan / FAQ Terpublikasi ({{ $faqs->count() }})</h3>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach ($faqs as $faq)
                <div class="flex items-start justify-between gap-4 px-5 py-4 transition hover:bg-[#f8faf8]">
                    <div>
                        <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-[#143325]">{{ $faq->category?->name ?? 'Umum' }}</span>
                        <p class="mt-1.5 text-xs font-bold text-slate-900">{{ $faq->question }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-[#3f5249] line-clamp-2">{{ $faq->answer }}</p>
                    </div>
                    <form method="POST" action="{{ route('staff.settings.faqs.destroy', $faq) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-red-700 hover:bg-red-50 cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
