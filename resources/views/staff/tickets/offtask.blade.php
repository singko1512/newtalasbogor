@extends('layouts.portal')

@section('title', 'Riwayat Tiket Layanan (Database)')
@section('header', 'Data Tiket Layanan — Riwayat Database')
@section('subheader', 'Arsip permohonan dan tindak lanjut layanan dari database TALAS BOGOR (app_md_offtask)')

@section('content')
    @include('staff.tickets.partials.nav-tabs')

    {{-- Strip Ringkasan --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total Riwayat DB</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Selesai (Complete)</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($dataset['summary']['complete'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Dalam Tindak Lanjut</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#784f14] tabular-nums">{{ number_format($dataset['summary']['proses'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Instansi Pengaju</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#1b4332] tabular-nums">{{ number_format($dataset['summary']['instansi_count'], 0, ',', '.') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Filter Query --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.tickets.offtask') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari jenis layanan, uraian, catatan, atau instansi..."
                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Jenis Layanan</label>
                <select name="jenis" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Jenis Layanan</option>
                    @foreach ($dataset['jenis_options'] as $jenis)
                        <option value="{{ $jenis }}" @selected(request('jenis') === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Instansi</label>
                <select name="instansi_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Instansi</option>
                    @foreach ($dataset['instansi_options'] as $inst)
                        <option value="{{ $inst['id'] }}" @selected((int) request('instansi_id') === $inst['id'])>{{ $inst['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status</label>
                <select name="status" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Status</option>
                    <option value="complete" @selected(request('status') === 'complete')>Selesai (Complete)</option>
                    <option value="proses" @selected(request('status') === 'proses')>Dalam Tindak Lanjut</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] cursor-pointer">Filter</button>
                <a href="{{ route('staff.tickets.offtask') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Reset</a>
            </div>
        </form>
    </div>

    {{-- Tabel Riwayat Tiket Database --}}
    <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <p class="text-xs font-semibold text-[#3f5249]">Menampilkan <strong class="text-[#10231b] tabular-nums">{{ $dataset['rows']->total() }}</strong> catatan layanan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Instansi</th>
                        <th class="px-4 py-3">Layanan &amp; Uraian</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $row)
                        @php
                            $detailPayload = json_encode([
                                'title' => $row['kode'].' — '.$row['layanan'],
                                'subtitle' => $row['instansi'].' ('.$row['tanggal'].')',
                                'fields' => [
                                    ['label' => 'Kode Permohonan', 'value' => $row['kode']],
                                    ['label' => 'Instansi Pengaju', 'value' => $row['instansi']],
                                    ['label' => 'Jenis Layanan', 'value' => $row['layanan']],
                                    ['label' => 'Tanggal Pengajuan', 'value' => $row['tanggal']],
                                    ['label' => 'Status', 'value' => $row['status_label']],
                                    ['label' => 'Tanggal Tindak Lanjut', 'value' => $row['tanggal_tindak_lanjut']],
                                    ['label' => 'Uraian Permohonan', 'value' => $row['uraian']],
                                    ['label' => 'Catatan Tindak Lanjut', 'value' => $row['followup_note']],
                                ],
                            ], JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="transition hover:bg-[#fafaf7]">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex rounded border border-[#cfd9d2] bg-[#f6f5f0] px-2 py-0.5 font-mono font-bold text-[#10231b] tabular-nums">{{ $row['kode'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-[#3f5249] tabular-nums">{{ $row['tanggal'] }}</td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-[#10231b]">{{ $row['instansi'] }}</p>
                                <span class="text-[11px] text-[#3f5249]">{{ $row['type_instansi'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 max-w-md">
                                <p class="font-semibold text-[#10231b]">{{ $row['layanan'] }}</p>
                                <p class="mt-0.5 line-clamp-2 text-[11px] text-[#3f5249]">{{ $row['uraian'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $row['is_complete'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <button type="button"
                                        data-admin-detail-trigger
                                        data-admin-detail="{{ $detailPayload }}"
                                        class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed] cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Tidak ada data tiket yang sesuai dengan filter pencarian.' : 'Tabel app_md_offtask belum tersedia di database aktif.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($dataset['rows']->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $dataset['rows']->links() }}</div>
        @endif
    </div>
@endsection
