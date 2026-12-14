@extends('layouts.portal')

@section('title', $dataset['category']['label'])
@section('header', 'Data Website Instansi — '.$dataset['category']['label'])
@section('subheader', $dataset['category']['description'])

@section('content')
    @php
        $isDesa = $kategori === 'desa';
    @endphp

    {{-- Tab Switcher 6 Sub Menu Website Instansi --}}
    <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-[#d6ded7] pb-3">
        <a href="{{ route('staff.websites.index') }}"
           class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-1.5 text-xs font-semibold text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
            &larr; Ringkasan
        </a>
        @foreach ($allCategories as $slug => $meta)
            <a href="{{ route('staff.websites.category', $slug) }}"
               class="rounded-lg px-3.5 py-1.5 text-xs transition {{ $slug === $kategori ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
                {{ $meta['label'] }}
            </a>
        @endforeach
    </div>

    {{-- Strip Ringkasan Query Database --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-5 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total {{ $dataset['category']['short_label'] }}</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Domain Terdaftar</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($dataset['summary']['with_domain'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Belum Ada Domain</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#784f14] tabular-nums">{{ number_format($dataset['summary']['without_domain'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Akumulasi Konten</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#1b4332] tabular-nums">{{ number_format($dataset['summary']['total_konten'], 0, ',', '.') }}</dd>
            </div>
            <div class="col-span-2 px-5 py-4 sm:col-span-1">
                <dt class="text-xs font-medium text-[#3f5249]">Akumulasi Inovasi</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($dataset['summary']['total_inovasi'], 0, ',', '.') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Filter Query Database --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.websites.category', $kategori) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian Database</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="{{ $isDesa ? 'Nama desa, kecamatan, domain .desa.id, atau operator...' : 'Nama instansi, domain, operator, atau no. telepon...' }}"
                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status Domain</label>
                <select name="domain_status" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Status</option>
                    <option value="terdaftar" @selected(request('domain_status') === 'terdaftar')>Domain Terdaftar</option>
                    <option value="belum" @selected(request('domain_status') === 'belum')>Belum Terdaftar</option>
                </select>
            </div>

            @if ($isDesa && ! empty($dataset['kecamatan_options']))
                <div>
                    <label class="block text-[11px] font-semibold text-[#3f5249]">Kecamatan</label>
                    <select name="kecamatan_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                        <option value="">Semua Kecamatan</option>
                        @foreach ($dataset['kecamatan_options'] as $kec)
                            <option value="{{ $kec['id'] }}" @selected((int) request('kecamatan_id') === $kec['id'])>{{ $kec['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($isDesa && ! empty($dataset['tahun_options']))
                <div>
                    <label class="block text-[11px] font-semibold text-[#3f5249]">Tahun Registrasi</label>
                    <select name="reg_thn" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                        <option value="">Semua Tahun</option>
                        @foreach ($dataset['tahun_options'] as $thn)
                            <option value="{{ $thn }}" @selected((int) request('reg_thn') === $thn)>{{ $thn }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Urutkan</label>
                <select name="sort" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="name_asc" @selected(request('sort', 'name_asc') === 'name_asc')>Nama Instansi (A-Z)</option>
                    <option value="konten_desc" @selected(request('sort') === 'konten_desc')>Jumlah Konten Tertinggi</option>
                    <option value="inovasi_desc" @selected(request('sort') === 'inovasi_desc')>Jumlah Inovasi Tertinggi</option>
                    <option value="update_desc" @selected(request('sort') === 'update_desc')>Pembaruan Terbaru</option>
                    @if ($isDesa)
                        <option value="tahun_desc" @selected(request('sort') === 'tahun_desc')>Tahun Registrasi Terbaru</option>
                    @endif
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

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] cursor-pointer">Jalankan Query</button>
                <a href="{{ route('staff.websites.category', $kategori) }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Reset</a>
            </div>
        </form>
    </div>

    {{-- Tabel Hasil Query Website Instansi --}}
    <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <p class="text-xs font-semibold text-[#3f5249]">
                Hasil Query ({{ $dataset['category']['type'] }}): <strong class="text-[#10231b] tabular-nums">{{ number_format($dataset['rows']->total(), 0, ',', '.') }}</strong> baris ditemukan
            </p>
            <span class="rounded bg-[#edf2ed] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#1b4332]">app_md_instansi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Instansi / Nama Website</th>
                        <th class="px-4 py-3">Alamat Domain Resmi</th>
                        <th class="px-4 py-3">Operator Pengelola</th>
                        @if ($isDesa)
                            <th class="px-4 py-3">Kecamatan &amp; Registrasi</th>
                        @else
                            <th class="px-4 py-3">Konten &amp; Inovasi</th>
                            <th class="px-4 py-3">Update Terakhir</th>
                        @endif
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $site)
                        @php
                            $fields = [
                                ['label' => 'ID Instansi', 'value' => '#'.$site['id']],
                                ['label' => 'Kategori Database', 'value' => $site['type']],
                                ['label' => 'Nama Instansi', 'value' => $site['name']],
                                ['label' => 'Alamat Domain', 'value' => $site['domain']],
                                ['label' => 'Nama Operator', 'value' => $site['operator_nama']],
                                ['label' => 'Jabatan Operator', 'value' => $site['operator_jab']],
                                ['label' => 'Kontak Operator', 'value' => $site['operator_telp']],
                                ['label' => 'Konten / Inovasi', 'value' => $site['jum_konten'].' konten / '.$site['jum_inovasi'].' inovasi'],
                                ['label' => 'Pembaruan Terakhir', 'value' => $site['last_update']],
                                ['label' => 'Catatan Website', 'value' => $site['catatan']],
                            ];
                            if ($isDesa) {
                                $fields[] = ['label' => 'Kecamatan / Desa', 'value' => $site['kecamatan'].' / '.$site['kelurahan']];
                                $fields[] = ['label' => 'Tahun & Platform', 'value' => ($site['reg_thn'] > 0 ? $site['reg_thn'] : '-').' ('.$site['web_form'].')'];
                            }
                            $detailPayload = json_encode([
                                'title' => $site['name'],
                                'subtitle' => $dataset['category']['label'].' · '.$site['domain'],
                                'url' => $site['url'],
                                'fields' => $fields,
                            ], JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="transition hover:bg-[#fafaf7]">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-[#10231b]">{{ $site['name'] }}</p>
                                @if ($site['catatan'] !== '-')
                                    <p class="mt-0.5 line-clamp-1 text-[11px] text-[#3f5249]">{{ $site['catatan'] }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($site['url'])
                                    <a href="{{ $site['url'] }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 font-mono text-xs font-semibold text-[#1b4332] hover:underline">
                                        <span>{{ $site['domain'] }}</span>
                                    </a>
                                @else
                                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Belum terdaftar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-[#10231b]">{{ $site['operator_nama'] }}</p>
                                <p class="text-[11px] text-[#3f5249]">
                                    {{ $site['operator_jab'] !== '-' ? $site['operator_jab'] : '' }}
                                    @if ($site['operator_telp'] !== '-')
                                        <span class="tabular-nums">{{ $site['operator_jab'] !== '-' ? ' · ' : '' }}{{ $site['operator_telp'] }}</span>
                                    @endif
                                </p>
                            </td>
                            @if ($isDesa)
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="font-medium text-[#10231b]">{{ $site['kecamatan'] }}</p>
                                    <span class="text-[11px] text-[#3f5249] tabular-nums">
                                        {{ $site['reg_thn'] > 0 ? 'Reg '.$site['reg_thn'] : 'Tahun -' }} &middot; {{ $site['web_form'] }}
                                    </span>
                                </td>
                            @else
                                <td class="px-4 py-3.5 whitespace-nowrap tabular-nums">
                                    <span class="font-bold text-[#10231b]">{{ number_format($site['jum_konten'], 0, ',', '.') }}</span> konten
                                    <span class="mx-1 text-[#cfd9d2]">|</span>
                                    <span class="font-bold text-[#1b4332]">{{ number_format($site['jum_inovasi'], 0, ',', '.') }}</span> inovasi
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-[#3f5249] tabular-nums">{{ $site['last_update'] }}</td>
                            @endif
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
                            <td colspan="{{ $isDesa ? 5 : 6 }}" class="px-5 py-12 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Tidak ada data website instansi yang cocok dengan query Anda.' : 'Tabel app_md_instansi belum tersedia di database aktif.' }}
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
