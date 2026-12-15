@extends('layouts.portal')

@section('title', $dataset['category']['label'])
@section('header', 'Data Website Instansi — '.$dataset['category']['label'])
@section('subheader', $dataset['category']['description'])

@section('content')
    @php
        $isDesa = $kategori === 'desa';
        $isKelurahan = $kategori === 'kelurahan';
        $isWilayah = $isDesa || $isKelurahan;
        $activeEditId = (int) (old('_edit_id') ?: ($editingWebsite['id'] ?? 0));
        $isEditing = $activeEditId > 0;
        $shouldOpenWebsiteModal = $isEditing || $errors->any();
        $activeFilterParams = array_filter([
            'search' => trim((string) request('search')),
            'domain_status' => trim((string) request('domain_status')),
            'kecamatan_id' => request()->integer('kecamatan_id') ?: null,
            'reg_thn' => request()->integer('reg_thn') ?: null,
            'sort' => trim((string) request('sort', 'name_asc')) !== 'name_asc'
                ? trim((string) request('sort', 'name_asc'))
                : null,
            'per_page' => ($pp = request()->integer('per_page', 15)) !== 15 ? $pp : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        $categoryPlaceholders = match ($kategori) {
            'kabupaten' => [
                'name' => 'Contoh: BOGORKAB',
                'full' => 'Contoh: Pemerintah Kabupaten Bogor',
                'domain' => 'bogorkab.go.id',
            ],
            'dinas' => [
                'name' => 'Contoh: DISKOMINFO',
                'full' => 'Contoh: Dinas Komunikasi dan Informatika',
                'domain' => 'diskominfo.bogorkab.go.id',
            ],
            'kecamatan' => [
                'name' => 'Contoh: KECAMATAN BABAKANMADANG',
                'full' => 'Contoh: Pemerintah Kecamatan Babakan Madang',
                'domain' => 'kecamatanbabakanmadang.bogorkab.go.id',
            ],
            'kelurahan' => [
                'name' => 'Contoh: KELURAHAN PABUARAN [BOJONG GEDE]',
                'full' => 'Contoh: Kelurahan Pabuaran Kecamatan Bojong Gede',
                'domain' => 'kel-pabuaranbojonggede.bogorkab.go.id',
            ],
            'desa' => [
                'name' => 'Contoh: DESA BABAKAN MADANG [BABAKAN MADANG]',
                'full' => 'Contoh: Desa Babakan Madang Kecamatan Babakan Madang',
                'domain' => 'babakanmadang-babakanmadang.desa.id',
            ],
            default => [
                'name' => 'Contoh: KORPRI KABUPATEN BOGOR',
                'full' => 'Contoh: Sekretariat Korpri Kabupaten Bogor',
                'domain' => 'korpri.bogorkab.go.id',
            ],
        };

        $createModalTitle = 'TAMBAH '.mb_strtoupper($dataset['category']['label']);
        $editModalTitle = 'EDIT '.mb_strtoupper($dataset['category']['label']);
    @endphp

    @if (session('error'))
        <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
            <span>{{ session('error') }}</span>
        </div>
    @endif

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

    {{-- Strip Ringkasan Query Database (Mengikuti Filter Aktif) --}}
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

    {{-- Form Filter Auto-Submit & Tombol Tambah Website --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET"
              action="{{ route('staff.websites.category', $kategori) }}"
              data-website-filter-form
              class="{{ $isDesa ? 'grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4 xl:flex xl:items-end xl:gap-2.5' : 'grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end lg:gap-3' }}">
            <div class="{{ $isDesa ? 'xl:w-44 xl:shrink-0' : 'lg:w-56 xl:w-64 lg:shrink-0' }}">
                <label for="website-filter-search" class="block text-[11px] font-semibold text-[#3f5249]">Pencarian Database</label>
                <div class="relative mt-1">
                    <input id="website-filter-search"
                           type="text"
                           name="search"
                           value="{{ request('search') }}"
                           data-website-search-input
                           placeholder="{{ $isDesa ? 'Nama desa, domain, operator...' : 'Nama instansi, domain, operator...' }}"
                           class="block h-[34px] w-full rounded-lg border border-[#cfd9d2] pl-3 {{ filled(request('search')) ? 'pr-7' : 'pr-3' }} text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    @if (filled(request('search')))
                        <button type="button"
                                data-website-search-clear
                                aria-label="Hapus kata kunci pencarian"
                                class="absolute inset-y-0 right-2 flex items-center text-sm font-bold text-[#6b7d73] hover:text-[#10231b] cursor-pointer">
                            &times;
                        </button>
                    @endif
                </div>
            </div>

            <div class="{{ $isDesa ? 'xl:w-36 xl:shrink-0' : 'lg:flex-1 lg:min-w-0' }}">
                <label for="website-filter-domain" class="block text-[11px] font-semibold text-[#3f5249]">Status Domain</label>
                <select id="website-filter-domain"
                        name="domain_status"
                        data-website-auto-filter
                        class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Status</option>
                    <option value="terdaftar" @selected(request('domain_status') === 'terdaftar')>Domain Terdaftar</option>
                    <option value="belum" @selected(request('domain_status') === 'belum')>Belum Terdaftar</option>
                </select>
            </div>

            @if ($isDesa && ! empty($dataset['kecamatan_options']))
                <div class="xl:flex-1 xl:min-w-0">
                    <label for="website-filter-kecamatan" class="block text-[11px] font-semibold text-[#3f5249]">Kecamatan</label>
                    <select id="website-filter-kecamatan"
                            name="kecamatan_id"
                            data-website-auto-filter
                            class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                        <option value="">Semua Kecamatan</option>
                        @foreach ($dataset['kecamatan_options'] as $kec)
                            <option value="{{ $kec['id'] }}" @selected((int) request('kecamatan_id') === $kec['id'])>{{ $kec['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($isDesa && ! empty($dataset['tahun_options']))
                <div class="xl:w-32 xl:shrink-0">
                    <label for="website-filter-tahun" class="block text-[11px] font-semibold text-[#3f5249]">Tahun Registrasi</label>
                    <select id="website-filter-tahun"
                            name="reg_thn"
                            data-website-auto-filter
                            class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                        <option value="">Semua Tahun</option>
                        @foreach ($dataset['tahun_options'] as $thn)
                            <option value="{{ $thn }}" @selected((int) request('reg_thn') === $thn)>{{ $thn }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="{{ $isDesa ? 'xl:w-40 xl:shrink-0' : 'lg:flex-1 lg:min-w-0' }}">
                <label for="website-filter-sort" class="block text-[11px] font-semibold text-[#3f5249]">Urutkan</label>
                <select id="website-filter-sort"
                        name="sort"
                        data-website-auto-filter
                        class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="name_asc" @selected(request('sort', 'name_asc') === 'name_asc')>Nama Instansi (A-Z)</option>
                    <option value="konten_desc" @selected(request('sort') === 'konten_desc')>Jumlah Konten Tertinggi</option>
                    <option value="inovasi_desc" @selected(request('sort') === 'inovasi_desc')>Jumlah Inovasi Tertinggi</option>
                    <option value="update_desc" @selected(request('sort') === 'update_desc')>Pembaruan Terbaru</option>
                    @if ($isDesa)
                        <option value="tahun_desc" @selected(request('sort') === 'tahun_desc')>Tahun Registrasi Terbaru</option>
                    @endif
                </select>
            </div>

            <div class="{{ $isDesa ? 'xl:w-28 xl:shrink-0' : 'lg:w-32 lg:shrink-0' }}">
                <label for="website-filter-perpage" class="block text-[11px] font-semibold text-[#3f5249]">Tampil / Halaman</label>
                <select id="website-filter-perpage"
                        name="per_page"
                        data-website-auto-filter
                        class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    @foreach ([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected((int) request('per_page', 15) === $pp)>{{ $pp }} baris</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end {{ $isDesa ? 'xl:w-auto xl:shrink-0' : 'lg:w-auto lg:shrink-0' }}">
                <button type="button"
                        data-website-create-open
                        @disabled(! $dataset['available'])
                        class="inline-flex h-[34px] w-full {{ $isDesa ? 'xl:w-auto' : 'lg:w-auto' }} items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#1b4332] px-4 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                    <span>+ Tambah Website</span>
                </button>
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
                            if ($isWilayah && $site['kecamatan'] !== '-') {
                                $fields[] = ['label' => 'Kecamatan / Wilayah', 'value' => $site['kecamatan'].' / '.$site['kelurahan']];
                            }
                            if ($isDesa) {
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
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            data-admin-detail-trigger
                                            data-admin-detail="{{ $detailPayload }}"
                                            class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed] cursor-pointer">
                                        Detail
                                    </button>
                                    <a href="{{ route('staff.websites.category', array_merge(['kategori' => $kategori], $activeFilterParams, ['edit' => $site['id']])) }}"
                                       class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]">
                                        Edit
                                    </a>
                                    <form method="POST"
                                          action="{{ route('staff.websites.destroy', ['kategori' => $kategori, 'instansiId' => $site['id']]) }}"
                                          data-confirm-submit="Hapus permanen website instansi {{ $site['name'] }} ({{ $site['domain'] }}) dari database?">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                                        <input type="hidden" name="_filter_domain_status" value="{{ $activeFilterParams['domain_status'] ?? '' }}">
                                        <input type="hidden" name="_filter_kecamatan_id" value="{{ $activeFilterParams['kecamatan_id'] ?? '' }}">
                                        <input type="hidden" name="_filter_reg_thn" value="{{ $activeFilterParams['reg_thn'] ?? '' }}">
                                        <input type="hidden" name="_filter_sort" value="{{ $activeFilterParams['sort'] ?? '' }}">
                                        <input type="hidden" name="_filter_per_page" value="{{ $activeFilterParams['per_page'] ?? '' }}">
                                        <button type="submit"
                                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:border-red-300 hover:bg-red-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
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

    {{-- Pop-up Modal Tambah / Edit Data Website Instansi (Disesuaikan Tiap Kategori) --}}
    <div id="website-crud-modal"
         data-modal
         role="dialog"
         aria-modal="true"
         aria-labelledby="website-modal-heading"
         class="fixed inset-0 z-50 {{ $shouldOpenWebsiteModal ? 'flex' : 'hidden' }} items-center justify-center bg-[#081710]/70 p-4 backdrop-blur-[1px]">
        <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] border-t-4 border-t-[#1b4332] bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span data-website-modal-dot class="h-2.5 w-2.5 shrink-0 rounded-full {{ $isEditing ? 'bg-[#b45309]' : 'bg-[#1b4332]' }}"></span>
                    <div class="min-w-0">
                        <h2 id="website-modal-heading"
                            data-website-modal-title
                            data-create-title="{{ $createModalTitle }}"
                            class="font-display truncate text-sm font-bold uppercase tracking-wider text-[#10231b]">
                            {{ $isEditing ? $editModalTitle : $createModalTitle }}
                        </h2>
                        <p class="text-[11px] text-[#3f5249]">Kategori: <strong class="text-[#1b4332]">{{ $dataset['category']['type'] }}</strong> ({{ $dataset['category']['label'] }})</p>
                    </div>
                </div>
                <button type="button"
                        data-website-modal-close
                        @if ($isEditing) data-edit-cancel-url="{{ route('staff.websites.category', array_merge(['kategori' => $kategori], $activeFilterParams)) }}" @endif
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-base leading-none text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer"
                        aria-label="Tutup">
                    &times;
                </button>
            </div>

            <form method="POST"
                  action="{{ $isEditing ? route('staff.websites.update', ['kategori' => $kategori, 'instansiId' => $activeEditId]) : route('staff.websites.store', $kategori) }}"
                  data-website-crud-form
                  data-store-action="{{ route('staff.websites.store', $kategori) }}"
                  class="flex-1 overflow-y-auto p-5 sm:p-6">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                <input type="hidden" name="_edit_id" value="{{ $isEditing ? $activeEditId : '' }}">
                <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                <input type="hidden" name="_filter_domain_status" value="{{ $activeFilterParams['domain_status'] ?? '' }}">
                <input type="hidden" name="_filter_kecamatan_id" value="{{ $activeFilterParams['kecamatan_id'] ?? '' }}">
                <input type="hidden" name="_filter_reg_thn" value="{{ $activeFilterParams['reg_thn'] ?? '' }}">
                <input type="hidden" name="_filter_sort" value="{{ $activeFilterParams['sort'] ?? '' }}">
                <input type="hidden" name="_filter_per_page" value="{{ $activeFilterParams['per_page'] ?? '' }}">

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                    {{-- Kolom Kiri: Identitas Website & Domain --}}
                    <div class="space-y-4">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">
                                IDENTITAS {{ mb_strtoupper($dataset['category']['label']) }}
                            </h3>
                        </div>

                        <div>
                            <label for="website-form-nama" class="block text-xs font-semibold text-[#10231b]">
                                Nama {{ $dataset['category']['short_label'] }} / Website <span class="text-red-600">*</span>
                            </label>
                            <input id="website-form-nama"
                                   type="text"
                                   name="name_instansi"
                                   value="{{ old('name_instansi', $editingWebsite['name_instansi'] ?? '') }}"
                                   placeholder="{{ $categoryPlaceholders['name'] }}"
                                   required
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('name_instansi')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="website-form-fullname" class="block text-xs font-semibold text-[#10231b]">Nama Lengkap / Keterangan Unit</label>
                            <input id="website-form-fullname"
                                   type="text"
                                   name="comt_instansi"
                                   value="{{ old('comt_instansi', $editingWebsite['comt_instansi'] ?? '') }}"
                                   placeholder="{{ $categoryPlaceholders['full'] }}"
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('comt_instansi')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="website-form-domain" class="block text-xs font-semibold text-[#10231b]">Alamat Domain Resmi</label>
                            <input id="website-form-domain"
                                   type="text"
                                   name="opd_web"
                                   value="{{ old('opd_web', $editingWebsite['opd_web'] ?? '') }}"
                                   placeholder="{{ $categoryPlaceholders['domain'] }}"
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 font-mono text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('opd_web')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($isWilayah)
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="website-form-kecamatan" class="block text-xs font-semibold text-[#10231b]">Kecamatan</label>
                                    <select id="website-form-kecamatan"
                                            name="idx_kec"
                                            class="mt-1 block max-h-60 w-full overflow-y-auto rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                        <option value="">-- Pilih Kecamatan --</option>
                                        @foreach ($dataset['form_kecamatan_options'] as $kec)
                                            <option value="{{ $kec['id'] }}" @selected((int) old('idx_kec', $editingWebsite['idx_kec'] ?? 0) === $kec['id'])>{{ $kec['name'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('idx_kec')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="website-form-kelurahan" class="block text-xs font-semibold text-[#10231b]">{{ $isDesa ? 'Desa' : 'Kelurahan' }}</label>
                                    <select id="website-form-kelurahan"
                                            name="idx_kel"
                                            data-selected-kel="{{ old('idx_kel', $editingWebsite['idx_kel'] ?? '') }}"
                                            class="mt-1 block max-h-60 w-full overflow-y-auto rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                        <option value="">-- Pilih {{ $isDesa ? 'Desa' : 'Kelurahan' }} --</option>
                                        @foreach ($dataset['form_kelurahan_options'] as $kel)
                                            <option value="{{ $kel['id'] }}"
                                                    data-kec-id="{{ $kel['id_kec'] }}"
                                                    @selected((int) old('idx_kel', $editingWebsite['idx_kel'] ?? 0) === $kel['id'])>
                                                {{ $kel['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('idx_kel')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div>
                            <label for="website-form-catatan" class="block text-xs font-semibold text-[#10231b]">Catatan Website</label>
                            <input id="website-form-catatan"
                                   type="text"
                                   name="opd_webnote"
                                   value="{{ old('opd_webnote', $editingWebsite['opd_webnote'] ?? '') }}"
                                   placeholder="Status aktif / keterangan tambahan website"
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('opd_webnote')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Kolom Kanan: Operator Pengelola & Data Teknis Sesuai Kategori --}}
                    <div class="space-y-4">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">
                                {{ $isDesa ? 'OPERATOR & REGISTRASI DESA.ID' : 'OPERATOR & STATISTIK WEBSITE' }}
                            </h3>
                        </div>

                        <div>
                            <label for="website-form-oprnama" class="block text-xs font-semibold text-[#10231b]">Nama Operator Pengelola</label>
                            <input id="website-form-oprnama"
                                   type="text"
                                   name="opd_oprnama"
                                   value="{{ old('opd_oprnama', $editingWebsite['opd_oprnama'] ?? '') }}"
                                   placeholder="Nama penanggung jawab website"
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('opd_oprnama')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="website-form-oprjab" class="block text-xs font-semibold text-[#10231b]">Jabatan Operator</label>
                                <input id="website-form-oprjab"
                                       type="text"
                                       name="opd_oprjab"
                                       value="{{ old('opd_oprjab', $editingWebsite['opd_oprjab'] ?? '') }}"
                                       placeholder="Jabatan operator"
                                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('opd_oprjab')
                                    <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="website-form-oprtelp" class="block text-xs font-semibold text-[#10231b]">Kontak Operator</label>
                                <input id="website-form-oprtelp"
                                       type="text"
                                       name="opd_oprtelp"
                                       value="{{ old('opd_oprtelp', $editingWebsite['opd_oprtelp'] ?? '') }}"
                                       placeholder="08xxxxxxxxxx"
                                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('opd_oprtelp')
                                    <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if ($isDesa)
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="website-form-regthn" class="block text-xs font-semibold text-[#10231b]">Tahun Registrasi</label>
                                    <input id="website-form-regthn"
                                           type="number"
                                           name="reg_thn"
                                           min="1990"
                                           max="2100"
                                           value="{{ old('reg_thn', $editingWebsite['reg_thn'] ?? '') }}"
                                           placeholder="{{ now()->format('Y') }}"
                                           class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @error('reg_thn')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="website-form-webform" class="block text-xs font-semibold text-[#10231b]">Platform Website</label>
                                    <input id="website-form-webform"
                                           type="text"
                                           name="web_form"
                                           value="{{ old('web_form', $editingWebsite['web_form'] ?? '') }}"
                                           data-default-value="SIDEKA-NG"
                                           placeholder="SIDEKA-NG"
                                           class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @error('web_form')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="website-form-konten" class="block text-xs font-semibold text-[#10231b]">Jumlah Konten</label>
                                    <input id="website-form-konten"
                                           type="number"
                                           name="jum_konten"
                                           min="0"
                                           value="{{ old('jum_konten', $editingWebsite['jum_konten'] ?? 0) }}"
                                           data-default-value="0"
                                           class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @error('jum_konten')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="website-form-inovasi" class="block text-xs font-semibold text-[#10231b]">Jumlah Inovasi</label>
                                    <input id="website-form-inovasi"
                                           type="number"
                                           name="jum_inovasi"
                                           min="0"
                                           value="{{ old('jum_inovasi', $editingWebsite['jum_inovasi'] ?? 0) }}"
                                           data-default-value="0"
                                           class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @error('jum_inovasi')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="website-form-lastupdate" class="block text-xs font-semibold text-[#10231b]">Update Terakhir</label>
                                    <input id="website-form-lastupdate"
                                           type="date"
                                           name="last_update"
                                           value="{{ old('last_update', $editingWebsite['last_update'] ?? '') }}"
                                           class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @error('last_update')
                                        <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div>
                            <label for="website-form-password" class="block text-xs font-semibold text-[#10231b]">Kata Sandi Login Portal (Opsional)</label>
                            <input id="website-form-password"
                                   type="password"
                                   name="portal_password"
                                   autocomplete="new-password"
                                   placeholder="Kosongkan saat edit agar kata sandi lama tidak berubah"
                                   class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            @error('portal_password')
                                <p data-website-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-[#e5ebe6] pt-4">
                    <button type="button"
                            data-website-modal-close
                            @if ($isEditing) data-edit-cancel-url="{{ route('staff.websites.category', array_merge(['kategori' => $kategori], $activeFilterParams)) }}" @endif
                            class="rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed] cursor-pointer">
                        Kembali
                    </button>
                    <button type="submit"
                            @disabled(! $dataset['available'])
                            class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
