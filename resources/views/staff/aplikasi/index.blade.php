@extends('layouts.portal')

@section('title', 'Data Aplikasi')
@section('header', 'Data Aplikasi Pemerintah Kabupaten Bogor')
@section('subheader', 'Direktori seluruh sistem informasi dan aplikasi perangkat daerah dari database TALAS BOGOR (app_md_webdata)')

@php
    $isEditing = $editingAplikasi !== null || (int) old('_edit_id') > 0;
    $activeEditId = $editingAplikasi['id'] ?? (int) old('_edit_id');
    $hadFormValidationError = $errors->hasAny([
        'id_instansi',
        'lookup',
        'app_name',
        'app_desc',
        'app_year',
        'app_dev',
        'app_web',
        'app_smartcity',
        'app_siaspbe',
        'app_laypemdi',
        'app_anggaran',
        'app_mode',
        'app_host',
        'app_ip',
        'app_state',
        'app_user',
        'mod_apptype',
        'app_tindaklanjut',
        'mod_crud',
        'mod_api',
        'pic_name',
        'pic_hp',
        'comt_webdata',
    ]);
    $shouldOpenAplikasiModal = $isEditing || $hadFormValidationError;
    $activeFilterParams = array_filter([
        'search' => trim((string) request('search')),
        'instansi_id' => request()->integer('instansi_id') ?: null,
        'state' => trim((string) request('state')),
        'host' => trim((string) request('host')),
        'laypemdi' => trim((string) request('laypemdi')),
        'smartcity' => trim((string) request('smartcity')),
        'per_page' => request()->integer('per_page') > 0 && request()->integer('per_page') !== 15 ? request()->integer('per_page') : null,
    ], static fn (mixed $value): bool => $value !== null && $value !== '');

    $formOptions = $dataset['form_options'];
    $defaultLookupIds = [];
    foreach ([
        'app_mode' => 'Website',
        'app_state' => 'Aktif',
        'app_tindaklanjut' => 'RUNNING APPLICATION',
        'app_siaspbe' => '-',
    ] as $field => $defaultValue) {
        $defaultOption = collect($formOptions[$field])->firstWhere('value', $defaultValue);
        $defaultLookupIds[$field] = (string) ($defaultOption['id'] ?? '');
    }

    $selectedFiturLookupIds = array_map(
        static fn (mixed $id): string => (string) $id,
        old('_token') !== null
            ? (array) old('mod_crud', [])
            : ($editingAplikasi['mod_crud_lookup_ids'] ?? [])
    );
    $selectedInterfaceLookupIds = array_map(
        static fn (mixed $id): string => (string) $id,
        old('_token') !== null
            ? (array) old('mod_api', [])
            : ($editingAplikasi['mod_api_lookup_ids'] ?? [])
    );
@endphp

@section('content')
    @if (! $dataset['lookup_options_ready'])
        <div role="alert" class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <p class="font-semibold">Pilihan combo Data Aplikasi belum lengkap.</p>
            <p class="mt-1">Kode lookup yang belum memiliki pilihan aktif: {{ implode(', ', $dataset['missing_lookup_codes']) }}.</p>
            <p class="mt-1">Jalankan <code>php artisan db:seed --class="Database\Seeders\AplikasiLookupSeeder"</code> setelah memastikan koneksi database benar.</p>
        </div>
    @endif

    {{-- Strip Ringkasan KPI (Tetap Global Saat Filter/Search) --}}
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

    {{-- Form Auto-Filter Kontekstual + Tombol Tambah Aplikasi --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.aplikasi.index') }}" data-aplikasi-filter-form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4 xl:flex xl:items-end xl:gap-2.5">
            <div class="xl:w-48 xl:shrink-0">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <div class="relative mt-1">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           data-aplikasi-search-input
                           placeholder="Nama, domain, IP, PIC..."
                           class="block h-[34px] w-full rounded-lg border border-[#cfd9d2] px-3 pr-7 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    @if (filled(request('search')))
                        <button type="button"
                                data-aplikasi-search-clear
                                title="Kosongkan pencarian"
                                aria-label="Kosongkan pencarian"
                                class="absolute inset-y-0 right-1.5 my-auto flex h-5 w-5 items-center justify-center rounded text-xs font-bold text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer">
                            &times;
                        </button>
                    @endif
                </div>
            </div>
            <div class="min-w-0 xl:flex-1">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Instansi</label>
                <select name="instansi_id" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Instansi</option>
                    @foreach ($dataset['options']['instansi'] as $inst)
                        <option value="{{ $inst['id'] }}" @selected((int) request('instansi_id') === $inst['id'])>{{ $inst['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 xl:flex-1">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Status</label>
                <select name="state" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Status</option>
                    @foreach ($dataset['options']['states'] as $state)
                        <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 xl:flex-1">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Hosting</label>
                <select name="host" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Hosting</option>
                    @foreach ($dataset['options']['hosts'] as $host)
                        <option value="{{ $host }}" @selected(request('host') === $host)>{{ $host }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 xl:flex-1">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Layanan Pemdi</label>
                <select name="laypemdi" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Kategori</option>
                    @foreach ($dataset['options']['laypemdi'] as $lp)
                        <option value="{{ $lp }}" @selected(request('laypemdi') === $lp)>{{ $lp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 xl:flex-1">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Smart City</label>
                <select name="smartcity" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Dimensi</option>
                    @foreach ($dataset['options']['smartcity'] as $sc)
                        <option value="{{ $sc }}" @selected(request('smartcity') === $sc)>{{ $sc }}</option>
                    @endforeach
                </select>
            </div>
            <div class="xl:w-28 xl:shrink-0">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Tampil / Halaman</label>
                <select name="per_page" data-aplikasi-auto-filter class="mt-1 block h-[34px] w-full rounded-lg border border-[#cfd9d2] bg-white px-2.5 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    @foreach ([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected((int) request('per_page', 15) === $pp)>{{ $pp }} baris</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end xl:shrink-0">
                <button type="button"
                        data-aplikasi-create-open
                        @disabled(! $dataset['available'] || ! $dataset['lookup_options_ready'])
                        class="inline-flex h-[34px] w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#1b4332] px-3.5 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 xl:w-auto cursor-pointer">
                    <span>+ Tambah Aplikasi</span>
                </button>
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
                                    ['label' => 'Kategori Smartcity', 'value' => $app['app_smartcity']],
                                    ['label' => 'Arsitektur SPBE', 'value' => $app['app_siaspbe']],
                                    ['label' => 'Layanan Pemdi', 'value' => $app['app_laypemdi']],
                                    ['label' => 'Sumber Anggaran', 'value' => $app['app_anggaran']],
                                    ['label' => 'Pengembang & Platform', 'value' => $app['app_dev'].' / '.$app['app_mode']],
                                    ['label' => 'Pengguna & Jenis Layanan', 'value' => $app['app_user'].' / '.$app['mod_apptype']],
                                    ['label' => 'Fitur Aplikasi', 'value' => $app['mod_crud']],
                                    ['label' => 'Interface / API', 'value' => $app['mod_api']],
                                    ['label' => 'PIC Aplikasi', 'value' => $app['pic_name'].' ('.$app['pic_hp'].')'],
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
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            data-admin-detail-trigger
                                            data-admin-detail="{{ $detailPayload }}"
                                            class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed] cursor-pointer">
                                        Detail
                                    </button>
                                    <a href="{{ route('staff.aplikasi.index', array_merge($activeFilterParams, ['edit' => $app['id']])) }}"
                                       class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]">
                                        Edit
                                    </a>
                                    <form method="POST"
                                          action="{{ route('staff.aplikasi.destroy', $app['id']) }}"
                                          data-confirm-submit="Hapus permanen data aplikasi {{ $app['app_name'] }} ({{ $app['instansi'] }}) dari database?">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                                        <input type="hidden" name="_filter_instansi_id" value="{{ $activeFilterParams['instansi_id'] ?? '' }}">
                                        <input type="hidden" name="_filter_state" value="{{ $activeFilterParams['state'] ?? '' }}">
                                        <input type="hidden" name="_filter_host" value="{{ $activeFilterParams['host'] ?? '' }}">
                                        <input type="hidden" name="_filter_laypemdi" value="{{ $activeFilterParams['laypemdi'] ?? '' }}">
                                        <input type="hidden" name="_filter_smartcity" value="{{ $activeFilterParams['smartcity'] ?? '' }}">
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

    {{-- Pop-up Modal Tambah / Edit Data Aplikasi (Struktur Instansi, DESKRIPSI, IMPLEMENTASI, FASILITAS, KONTAK) --}}
    <div id="aplikasi-crud-modal"
         data-modal
         role="dialog"
         aria-modal="true"
         aria-labelledby="aplikasi-modal-heading"
         class="fixed inset-0 z-50 {{ $shouldOpenAplikasiModal ? 'flex' : 'hidden' }} items-center justify-center bg-[#081710]/70 p-4 backdrop-blur-[1px]">
        <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] border-t-4 border-t-[#1b4332] bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span data-aplikasi-modal-dot class="h-2.5 w-2.5 shrink-0 rounded-full {{ $isEditing ? 'bg-[#b45309]' : 'bg-[#1b4332]' }}"></span>
                    <h2 id="aplikasi-modal-heading"
                        data-aplikasi-modal-title
                        data-create-title="TAMBAH APLIKASI"
                        class="font-display truncate text-sm font-bold uppercase tracking-wider text-[#10231b]">
                        {{ $isEditing ? 'EDIT APLIKASI' : 'TAMBAH APLIKASI' }}
                    </h2>
                </div>
                <button type="button"
                        data-aplikasi-modal-close
                        @if ($isEditing) data-edit-cancel-url="{{ route('staff.aplikasi.index', $activeFilterParams) }}" @endif
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-base leading-none text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer"
                        aria-label="Tutup">
                    &times;
                </button>
            </div>

            <form method="POST"
                  action="{{ $isEditing ? route('staff.aplikasi.update', $activeEditId) : route('staff.aplikasi.store') }}"
                  data-aplikasi-crud-form
                  data-store-action="{{ route('staff.aplikasi.store') }}"
                  class="flex-1 overflow-y-auto p-5 sm:p-6">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                <input type="hidden" name="_edit_id" value="{{ $isEditing ? $activeEditId : '' }}">
                <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                <input type="hidden" name="_filter_instansi_id" value="{{ $activeFilterParams['instansi_id'] ?? '' }}">
                <input type="hidden" name="_filter_state" value="{{ $activeFilterParams['state'] ?? '' }}">
                <input type="hidden" name="_filter_host" value="{{ $activeFilterParams['host'] ?? '' }}">
                <input type="hidden" name="_filter_laypemdi" value="{{ $activeFilterParams['laypemdi'] ?? '' }}">
                <input type="hidden" name="_filter_smartcity" value="{{ $activeFilterParams['smartcity'] ?? '' }}">
                <input type="hidden" name="_filter_per_page" value="{{ $activeFilterParams['per_page'] ?? '' }}">

                @error('lookup')
                    <div role="alert" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ $message }}</div>
                @enderror

                {{-- Header Row: Instansi (Relasi Langsung ke app_md_instansi tanpa ADMIN) --}}
                <div class="mb-6 grid grid-cols-1 items-center gap-2 border-b border-[#e5ebe6] pb-5 md:grid-cols-12 md:gap-4">
                    <label for="aplikasi-form-instansi" class="text-xs font-bold text-[#10231b] md:col-span-2">
                        Instansi <span class="text-red-600">*</span>
                    </label>
                    <div class="md:col-span-10">
                        <select id="aplikasi-form-instansi"
                                name="id_instansi"
                                required
                                class="block max-h-60 w-full overflow-y-auto rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            <option value="">-- PILIH INSTANSI --</option>
                            @foreach ($formOptions['instansi'] as $inst)
                                <option value="{{ $inst['id'] }}"
                                        data-instansi-type="{{ $inst['type'] }}"
                                        @selected((string) old('id_instansi', $editingAplikasi['id_instansi'] ?? '') === (string) $inst['id'])>
                                    {{ $inst['name'] }}@if (!empty($inst['type'])) ({{ $inst['type'] }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('id_instansi')
                            <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Blok Atas (2 Kolom): DESKRIPSI & IMPLEMENTASI --}}
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                    {{-- Kolom Kiri: DESKRIPSI --}}
                    <div class="space-y-3.5">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">DESKRIPSI</h3>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-name" class="text-xs font-semibold text-[#10231b] sm:col-span-4">
                                Nama Aplikasi <span class="text-red-600">*</span>
                            </label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-name" type="text" name="app_name" required
                                       value="{{ old('app_name', $editingAplikasi['app_name'] ?? '') }}"
                                       placeholder="Nama Aplikasi"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_name')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-desc" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Keterangan</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-desc" type="text" name="app_desc"
                                       value="{{ old('app_desc', $editingAplikasi['app_desc'] ?? '') }}"
                                       placeholder="-"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_desc')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-year" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Tahun</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-year" type="number" name="app_year" min="1990" max="2099"
                                       value="{{ old('app_year', $editingAplikasi['app_year'] ?? '') }}"
                                       data-default-value="{{ date('Y') }}"
                                       placeholder="{{ date('Y') }}"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] tabular-nums focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_year')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-dev" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Developer Aplikasi</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-dev" type="text" name="app_dev"
                                       value="{{ old('app_dev', $editingAplikasi['app_dev'] ?? '') }}"
                                       placeholder="-"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_dev')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-web" class="text-xs font-semibold text-[#10231b] sm:col-span-4">URL</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-web" type="text" name="app_web"
                                       value="{{ old('app_web', $editingAplikasi['app_web'] ?? '') }}"
                                       placeholder="contoh.bogorkab.go.id"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 font-mono text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_web')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-smartcity" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Kategori Smartcity</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-smartcity" name="app_smartcity"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_smartcity'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_smartcity', $editingAplikasi['app_smartcity_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_smartcity')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-siaspbe" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Arsitektur SPBE</label>
                            <div class="sm:col-span-8">
                                @php
                                    $selectedSiaSpbe = (string) old('app_siaspbe', $editingAplikasi['app_siaspbe_lookup_id'] ?? $defaultLookupIds['app_siaspbe']);
                                    if ($selectedSiaSpbe === '') {
                                        $selectedSiaSpbe = $defaultLookupIds['app_siaspbe'];
                                    }
                                @endphp
                                <select id="aplikasi-form-siaspbe" name="app_siaspbe" data-default-value="{{ $defaultLookupIds['app_siaspbe'] }}"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    @foreach ($formOptions['app_siaspbe'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected($selectedSiaSpbe === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_siaspbe')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-laypemdi" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Layanan PEMDI</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-laypemdi" name="app_laypemdi"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_laypemdi'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_laypemdi', $editingAplikasi['app_laypemdi_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_laypemdi')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: IMPLEMENTASI --}}
                    <div class="space-y-3.5">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">IMPLEMENTASI</h3>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-anggaran" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Sumber Anggaran</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-anggaran" name="app_anggaran"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_anggaran'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_anggaran', $editingAplikasi['app_anggaran_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_anggaran')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-mode" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Platform</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-mode" name="app_mode" data-default-value="{{ $defaultLookupIds['app_mode'] }}"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_mode'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_mode', $editingAplikasi['app_mode_lookup_id'] ?? $defaultLookupIds['app_mode']) === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_mode')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-host" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Lokasi Server</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-host" name="app_host"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_host'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_host', $editingAplikasi['app_host_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_host')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-ip" class="text-xs font-semibold text-[#10231b] sm:col-span-4">IP Server</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-ip" type="text" name="app_ip"
                                       value="{{ old('app_ip', $editingAplikasi['app_ip'] ?? '') }}"
                                       placeholder="contoh: 103.180.125.148"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 font-mono text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('app_ip')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-state" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Status Aplikasi</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-state" name="app_state" data-default-value="{{ $defaultLookupIds['app_state'] }}"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_state'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_state', $editingAplikasi['app_state_lookup_id'] ?? $defaultLookupIds['app_state']) === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_state')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-user" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Pengguna Aplikasi</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-user" name="app_user"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_user'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_user', $editingAplikasi['app_user_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_user')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-apptype" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Jenis Layanan</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-apptype" name="mod_apptype"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['mod_apptype'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('mod_apptype', $editingAplikasi['mod_apptype_lookup_id'] ?? '') === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('mod_apptype')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-tindaklanjut" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Tindak Lanjut</label>
                            <div class="sm:col-span-8">
                                <select id="aplikasi-form-tindaklanjut" name="app_tindaklanjut" data-default-value="{{ $defaultLookupIds['app_tindaklanjut'] }}"
                                        class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($formOptions['app_tindaklanjut'] as $opt)
                                        <option value="{{ $opt['id'] }}" @selected((string) old('app_tindaklanjut', $editingAplikasi['app_tindaklanjut_lookup_id'] ?? $defaultLookupIds['app_tindaklanjut']) === (string) $opt['id'])>{{ $opt['value'] }}</option>
                                    @endforeach
                                </select>
                                @error('app_tindaklanjut')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Blok Bawah (2 Kolom): FASILITAS & KONTAK --}}
                <div class="mt-7 grid grid-cols-1 gap-6 border-t border-[#e5ebe6] pt-6 lg:grid-cols-2 lg:gap-8">
                    {{-- Kolom Kiri: FASILITAS --}}
                    <div class="space-y-4">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">FASILITAS</h3>
                        </div>

                        <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-3">
                            <span class="text-xs font-semibold text-[#10231b] sm:col-span-4 sm:pt-0.5">Fitur Aplikasi</span>
                            <div class="space-y-1.5 sm:col-span-8">
                                @foreach ($formOptions['mod_crud'] as $fitur)
                                    <label class="flex items-center gap-2 text-xs text-[#10231b] cursor-pointer">
                                        <input type="checkbox"
                                               name="mod_crud[]"
                                               value="{{ $fitur['id'] }}"
                                               @checked(in_array((string) $fitur['id'], $selectedFiturLookupIds, true))
                                               class="h-3.5 w-3.5 rounded border-[#cfd9d2] text-[#1b4332] focus:ring-[#1b4332]">
                                        <span>{{ $fitur['value'] }}</span>
                                    </label>
                                @endforeach
                                @error('mod_crud')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-start gap-2 pt-1 sm:grid-cols-12 sm:gap-3">
                            <span class="text-xs font-semibold text-[#10231b] sm:col-span-4 sm:pt-0.5">Interface</span>
                            <div class="space-y-1.5 sm:col-span-8">
                                @foreach ($formOptions['mod_api'] as $iface)
                                    <label class="flex items-center gap-2 text-xs text-[#10231b] cursor-pointer">
                                        <input type="checkbox"
                                               name="mod_api[]"
                                               value="{{ $iface['id'] }}"
                                               data-aplikasi-interface-checkbox
                                               @checked(in_array((string) $iface['id'], $selectedInterfaceLookupIds, true))
                                               class="h-3.5 w-3.5 rounded border-[#cfd9d2] text-[#1b4332] focus:ring-[#1b4332]">
                                        <span>{{ $iface['value'] }}</span>
                                    </label>
                                @endforeach
                                @error('mod_api')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: KONTAK --}}
                    <div class="space-y-3.5">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">KONTAK</h3>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-pic-name" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Nama Kontak</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-pic-name" type="text" name="pic_name"
                                       value="{{ old('pic_name', $editingAplikasi['pic_name'] ?? '') }}"
                                       placeholder="-"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('pic_name')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-pic-hp" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Telp Kontak</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-pic-hp" type="text" name="pic_hp"
                                       value="{{ old('pic_hp', $editingAplikasi['pic_hp'] ?? '') }}"
                                       placeholder="-"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] tabular-nums focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('pic_hp')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="aplikasi-form-comt" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Catatan</label>
                            <div class="sm:col-span-8">
                                <input id="aplikasi-form-comt" type="text" name="comt_webdata"
                                       value="{{ old('comt_webdata', $editingAplikasi['comt_webdata'] ?? '') }}"
                                       placeholder="-"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('comt_webdata')
                                    <p data-aplikasi-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tombol Simpan & Kembali (Konsisten dengan Gambar 2) --}}
                <div class="mt-7 flex flex-wrap items-center gap-2 border-t border-[#e5ebe6] pt-5">
                    <button type="submit"
                            @disabled(! $dataset['available'] || ! $dataset['lookup_options_ready'])
                            class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                        Simpan
                    </button>
                    <button type="button"
                            data-aplikasi-modal-close
                            @if ($isEditing) data-edit-cancel-url="{{ route('staff.aplikasi.index', $activeFilterParams) }}" @endif
                            class="rounded-lg border border-[#cfd9d2] bg-white px-5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed] cursor-pointer">
                        Kembali
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
