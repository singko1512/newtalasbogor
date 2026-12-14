@extends('layouts.portal')

@section('title', 'Data Aplikasi')
@section('header', 'Data Aplikasi Pemerintah Kabupaten Bogor')
@section('subheader', 'Direktori seluruh sistem informasi dan aplikasi perangkat daerah dari database TALAS BOGOR (app_md_webdata)')

@section('content')
    {{-- Strip Ringkasan --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-3 lg:grid-cols-6 sm:divide-x sm:divide-y-0">
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Total Aplikasi</dt>
                <dd class="font-display mt-1 text-xl font-bold text-[#10231b] tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Aktif</dt>
                <dd class="font-display mt-1 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($dataset['summary']['aktif'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Tidak Aktif</dt>
                <dd class="font-display mt-1 text-xl font-bold text-[#784f14] tabular-nums">{{ number_format($dataset['summary']['nonaktif'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Tidak Digunakan</dt>
                <dd class="font-display mt-1 text-xl font-bold text-[#3f5249] tabular-nums">{{ number_format($dataset['summary']['unused'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Server Diskominfo</dt>
                <dd class="font-display mt-1 text-xl font-bold text-[#1b4332] tabular-nums">{{ number_format($dataset['summary']['server_diskominfo'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-4 py-3.5">
                <dt class="text-[11px] font-medium text-[#3f5249]">Server Dinas</dt>
                <dd class="font-display mt-1 text-xl font-bold text-sky-700 tabular-nums">{{ number_format($dataset['summary']['server_dinas'], 0, ',', '.') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Filter --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.aplikasi.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama aplikasi, domain, IP, PIC, atau instansi..."
                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Instansi</label>
                <select name="instansi_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Instansi</option>
                    @foreach ($dataset['options']['instansi'] as $inst)
                        <option value="{{ $inst['id'] }}" @selected((int) request('instansi_id') === $inst['id'])>{{ $inst['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status</label>
                <select name="state" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Status</option>
                    @foreach ($dataset['options']['states'] as $state)
                        <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Hosting</label>
                <select name="host" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Hosting</option>
                    @foreach ($dataset['options']['hosts'] as $host)
                        <option value="{{ $host }}" @selected(request('host') === $host)>{{ $host }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Layanan Pemdi</label>
                <select name="laypemdi" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Kategori</option>
                    @foreach ($dataset['options']['laypemdi'] as $lp)
                        <option value="{{ $lp }}" @selected(request('laypemdi') === $lp)>{{ $lp }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Smart City</label>
                <select name="smartcity" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Dimensi</option>
                    @foreach ($dataset['options']['smartcity'] as $sc)
                        <option value="{{ $sc }}" @selected(request('smartcity') === $sc)>{{ $sc }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Tampil / Halaman</label>
                <select name="per_page" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    @foreach ([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected((int) request('per_page', 15) === $pp)>{{ $pp }} baris</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] cursor-pointer">Terapkan Filter</button>
                <a href="{{ route('staff.aplikasi.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Reset</a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Aplikasi --}}
    <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <p class="text-xs font-semibold text-[#3f5249]">Ditemukan <strong class="text-[#10231b] tabular-nums">{{ number_format($dataset['rows']->total(), 0, ',', '.') }}</strong> aplikasi</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Aplikasi &amp; Domain</th>
                        <th class="px-4 py-3">Instansi Pengampu</th>
                        <th class="px-4 py-3">Hosting &amp; IP</th>
                        <th class="px-4 py-3">Pemdi &amp; Smart City</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $app)
                        @php
                            $badgeClass = match ($app['app_state']) {
                                'Aktif' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                'Tidak Aktif' => 'border-amber-200 bg-amber-50 text-amber-800',
                                default => 'border-[#d6ded7] bg-slate-100 text-[#3f5249]',
                            };
                            $detailPayload = json_encode([
                                'title' => $app['app_name'],
                                'subtitle' => $app['instansi'],
                                'url' => $app['url'],
                                'fields' => [
                                    ['label' => 'Domain / URL', 'value' => $app['domain']],
                                    ['label' => 'Status Operasional', 'value' => $app['app_state']],
                                    ['label' => 'Tahun Pembuatan', 'value' => $app['app_year'] > 0 ? (string) $app['app_year'] : '-'],
                                    ['label' => 'Hosting & IP', 'value' => $app['app_host'].' ('.$app['app_ip'].')'],
                                    ['label' => 'Layanan Pemdi', 'value' => $app['app_laypemdi']],
                                    ['label' => 'Dimensi Smart City', 'value' => $app['app_smartcity']],
                                    ['label' => 'Pengembang & Mode', 'value' => $app['app_dev'].' / '.$app['app_mode']],
                                    ['label' => 'Tipe & API', 'value' => $app['mod_apptype'].' / API: '.$app['mod_api']],
                                    ['label' => 'PIC Aplikasi', 'value' => $app['pic_name'].' ('.$app['pic_hp'].')'],
                                    ['label' => 'Anggaran & Siaspbe', 'value' => $app['app_anggaran'].' / '.$app['app_siaspbe']],
                                    ['label' => 'Deskripsi', 'value' => $app['app_desc']],
                                    ['label' => 'Catatan & Tindak Lanjut', 'value' => $app['comt_webdata'].' | '.$app['app_tindaklanjut']],
                                ],
                            ], JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="transition hover:bg-[#fafaf7]">
                            <td class="px-4 py-3.5 max-w-xs">
                                <p class="font-bold text-[#10231b]">{{ $app['app_name'] }}
                                    @if ($app['app_year'] > 0)
                                        <span class="ml-1 font-normal text-[#3f5249] tabular-nums">({{ $app['app_year'] }})</span>
                                    @endif
                                </p>
                                @if ($app['url'])
                                    <a href="{{ $app['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-block font-mono text-[11px] font-semibold text-[#1b4332] hover:underline">{{ $app['domain'] }}</a>
                                @else
                                    <span class="mt-0.5 inline-block font-mono text-[11px] text-[#3f5249]">{{ $app['domain'] }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-[#10231b]">{{ $app['instansi'] }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <p class="font-medium text-[#10231b]">{{ $app['app_host'] }}</p>
                                <span class="font-mono text-[11px] text-[#3f5249] tabular-nums">{{ $app['app_ip'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-[#10231b]">{{ $app['app_laypemdi'] }}</p>
                                <span class="text-[11px] text-[#3f5249]">{{ $app['app_smartcity'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-[#10231b]">{{ $app['pic_name'] }}</p>
                                <span class="text-[11px] text-[#3f5249] tabular-nums">{{ $app['pic_hp'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $app['app_state'] }}</span>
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
                            <td colspan="7" class="px-5 py-12 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Tidak ada data aplikasi yang sesuai dengan filter.' : 'Tabel app_md_webdata belum tersedia di database aktif.' }}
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
