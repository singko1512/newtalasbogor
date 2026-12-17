@extends('layouts.portal')

@section('title', 'Data Aplikasi Instansi')
@section('header', 'Data Aplikasi Instansi')
@section('subheader', 'Kelola aplikasi milik '.$departmentName)

@php
    $formOptions = $dataset['form_options'];
    $isEditing = $editingAplikasi !== null;
    $isCreating = request()->boolean('create') && ! $isEditing;
    $showForm = $isCreating || $isEditing || $errors->any();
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

    $lookupFields = [
        'app_smartcity' => ['label' => 'Kategori Smartcity', 'options' => 'app_smartcity'],
        'app_siaspbe' => ['label' => 'Arsitektur SPBE', 'options' => 'app_siaspbe'],
        'app_laypemdi' => ['label' => 'Layanan PEMDI', 'options' => 'app_laypemdi'],
        'app_anggaran' => ['label' => 'Sumber Anggaran', 'options' => 'app_anggaran'],
        'app_mode' => ['label' => 'Platform', 'options' => 'app_mode'],
        'app_host' => ['label' => 'Lokasi Server', 'options' => 'app_host'],
        'app_state' => ['label' => 'Status Aplikasi', 'options' => 'app_state'],
        'app_user' => ['label' => 'Pengguna Aplikasi', 'options' => 'app_user'],
        'mod_apptype' => ['label' => 'Jenis Layanan', 'options' => 'mod_apptype'],
        'app_tindaklanjut' => ['label' => 'Tindak Lanjut', 'options' => 'app_tindaklanjut'],
    ];
@endphp

@section('content')
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (! $dataset['available'])
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            Tabel <code>app_md_webdata</code> belum tersedia di database aktif.
        </div>
    @endif

    @if (! $dataset['lookup_options_ready'])
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <p class="font-semibold">Pilihan form Data Aplikasi belum lengkap.</p>
            <p class="mt-1">Kode lookup yang belum memiliki pilihan aktif: {{ implode(', ', $dataset['missing_lookup_codes']) }}.</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
            <p class="font-semibold">Periksa kembali data aplikasi.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($isCreating)
        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-[#d6ded7] bg-white p-4">
                <p class="text-[11px] font-medium text-[#3f5249]">Total Aplikasi Instansi</p>
                <p class="mt-1 text-xl font-bold tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-[#d6ded7] bg-white p-4">
                <p class="text-[11px] font-medium text-[#3f5249]">Aktif</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-emerald-700">{{ number_format($dataset['summary']['aktif'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-[#d6ded7] bg-white p-4">
                <p class="text-[11px] font-medium text-[#3f5249]">Tidak Aktif</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-amber-700">{{ number_format($dataset['summary']['nonaktif'], 0, ',', '.') }}</p>
            </div>
        </div>
    @endunless

    @if ($showForm)
        <section class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <h2 class="text-sm font-bold text-[#10231b]">{{ $isEditing ? 'Edit Aplikasi' : 'Tambah Aplikasi' }}</h2>
            <p class="mt-1 text-xs text-[#3f5249]">{{ $departmentName }} · Data hanya dikelola oleh operator instansi ini.</p>
        </div>

        <form method="POST"
              action="{{ $isEditing ? route('pegawai.aplikasi.update', $editingAplikasi['id']) : route('pegawai.aplikasi.store') }}"
              class="space-y-6 p-4 sm:p-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div class="rounded-lg border border-[#e5ebe6] bg-[#f8faf8] px-3 py-2.5 text-xs">
                <span class="font-semibold text-[#3f5249]">Instansi:</span>
                <span class="ml-1 font-bold text-[#10231b]">{{ $departmentName }}</span>
            </div>

            @if ($errors->has('lookup'))
                <p class="text-xs font-medium text-red-600">{{ $errors->first('lookup') }}</p>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <fieldset class="space-y-3.5">
                    <legend class="mb-1 border-l-2 border-[#1b4332] pl-2.5 text-xs font-bold uppercase tracking-wider">Deskripsi</legend>
                    <label class="block text-xs font-semibold">Nama Aplikasi *
                        <input type="text" name="app_name" required maxlength="255" value="{{ old('app_name', $editingAplikasi['app_name'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_name')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Keterangan
                        <input type="text" name="app_desc" maxlength="255" value="{{ old('app_desc', $editingAplikasi['app_desc'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_desc')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Tahun
                        <input type="number" name="app_year" min="1990" max="2099" value="{{ old('app_year', $editingAplikasi['app_year'] ?? date('Y')) }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_year')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Developer Aplikasi
                        <input type="text" name="app_dev" maxlength="255" value="{{ old('app_dev', $editingAplikasi['app_dev'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_dev')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">URL
                        <input type="text" name="app_web" maxlength="255" placeholder="contoh.bogorkab.go.id" value="{{ old('app_web', $editingAplikasi['app_web'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_web')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    @foreach (['app_smartcity', 'app_siaspbe', 'app_laypemdi'] as $field)
                        @php
                            $lookupField = $lookupFields[$field];
                            $default = $field === 'app_siaspbe' ? $defaultLookupIds[$field] : '';
                            $selected = (string) old($field, $editingAplikasi[$field.'_lookup_id'] ?? $default);
                        @endphp
                        <label class="block text-xs font-semibold">{{ $lookupField['label'] }}
                            <select name="{{ $field }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                                @if ($field !== 'app_siaspbe')
                                    <option value="">-- PILIH --</option>
                                @endif
                                @foreach ($formOptions[$lookupField['options']] as $option)
                                    <option value="{{ $option['id'] }}" @selected($selected === (string) $option['id'])>{{ $option['value'] }}</option>
                                @endforeach
                            </select>
                            @error($field)<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="space-y-3.5">
                    <legend class="mb-1 border-l-2 border-[#1b4332] pl-2.5 text-xs font-bold uppercase tracking-wider">Implementasi</legend>
                    @foreach (['app_anggaran', 'app_mode', 'app_host', 'app_state', 'app_user', 'mod_apptype', 'app_tindaklanjut'] as $field)
                        @php
                            $lookupField = $lookupFields[$field];
                            $default = in_array($field, ['app_mode', 'app_state', 'app_tindaklanjut'], true) ? $defaultLookupIds[$field] : '';
                            $selected = (string) old($field, $editingAplikasi[$field.'_lookup_id'] ?? $default);
                        @endphp
                        <label class="block text-xs font-semibold">{{ $lookupField['label'] }}
                            <select name="{{ $field }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                                @if ($field !== 'app_siaspbe')
                                    <option value="">-- PILIH --</option>
                                @endif
                                @foreach ($formOptions[$lookupField['options']] as $option)
                                    <option value="{{ $option['id'] }}" @selected($selected === (string) $option['id'])>{{ $option['value'] }}</option>
                                @endforeach
                            </select>
                            @error($field)<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                    <label class="block text-xs font-semibold">IP Server
                        <input type="text" name="app_ip" maxlength="255" value="{{ old('app_ip', $editingAplikasi['app_ip'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('app_ip')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                </fieldset>
            </div>

            <div class="grid grid-cols-1 gap-6 border-t border-[#e5ebe6] pt-5 lg:grid-cols-2">
                <fieldset class="space-y-2">
                    <legend class="mb-2 border-l-2 border-[#1b4332] pl-2.5 text-xs font-bold uppercase tracking-wider">Fasilitas</legend>
                    <p class="text-xs font-semibold">Fitur Aplikasi</p>
                    @foreach ($formOptions['mod_crud'] as $feature)
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="mod_crud[]" value="{{ $feature['id'] }}" @checked(in_array((string) $feature['id'], $selectedFiturLookupIds, true))>
                            <span>{{ $feature['value'] }}</span>
                        </label>
                    @endforeach
                    @error('mod_crud')<span class="block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror

                    <p class="pt-3 text-xs font-semibold">Interface / API</p>
                    @foreach ($formOptions['mod_api'] as $interface)
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="mod_api[]" value="{{ $interface['id'] }}" data-aplikasi-interface-checkbox @checked(in_array((string) $interface['id'], $selectedInterfaceLookupIds, true))>
                            <span>{{ $interface['value'] }}</span>
                        </label>
                    @endforeach
                    @error('mod_api')<span class="block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                </fieldset>

                <fieldset class="space-y-3.5">
                    <legend class="mb-2 border-l-2 border-[#1b4332] pl-2.5 text-xs font-bold uppercase tracking-wider">Kontak</legend>
                    <label class="block text-xs font-semibold">Nama Kontak
                        <input type="text" name="pic_name" maxlength="255" value="{{ old('pic_name', $editingAplikasi['pic_name'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                    </label>
                    <label class="block text-xs font-semibold">Telp Kontak
                        <input type="text" name="pic_hp" maxlength="255" value="{{ old('pic_hp', $editingAplikasi['pic_hp'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                    </label>
                    <label class="block text-xs font-semibold">Catatan
                        <input type="text" name="comt_webdata" maxlength="255" value="{{ old('comt_webdata', $editingAplikasi['comt_webdata'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                    </label>
                </fieldset>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-[#e5ebe6] pt-5">
                <button type="submit" @disabled(! $dataset['available'] || ! $dataset['lookup_options_ready']) class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50">
                    {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Aplikasi' }}
                </button>
                <a href="{{ route('pegawai.aplikasi.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Kembali ke Daftar</a>
            </div>
        </form>
        </section>
    @endif

    @unless ($isCreating)
    <section class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-[#10231b]">Daftar Aplikasi {{ $departmentName }}</h2>
                <p class="mt-1 text-xs text-[#3f5249]">Ditemukan {{ number_format($dataset['rows']->total(), 0, ',', '.') }} aplikasi</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="GET" action="{{ route('pegawai.aplikasi.index') }}" class="flex gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, URL, atau IP" class="rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                    <button type="submit" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold hover:bg-[#edf2ed]">Cari</button>
                </form>
                <a href="{{ route('pegawai.aplikasi.index', ['create' => 1]) }}" class="inline-flex items-center rounded-lg bg-[#1b4332] px-3 py-2 text-xs font-semibold text-white hover:bg-[#143325]">+ Tambah Aplikasi</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Nama Aplikasi</th>
                        <th class="px-4 py-3">URL</th>
                        <th class="px-4 py-3">Tahun</th>
                        <th class="px-4 py-3">Sumber Anggaran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $application)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $application['app_name'] }}</td>
                            <td class="px-4 py-3">{{ $application['domain'] }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $application['app_year'] ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $application['app_anggaran'] }}</td>
                            <td class="px-4 py-3">{{ $application['app_state'] }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('pegawai.aplikasi.index', ['edit' => $application['id']]) }}" class="rounded-lg border border-[#cfd9d2] px-2.5 py-1.5 font-semibold hover:bg-[#edf2ed]">Edit</a>
                                    <form method="POST" action="{{ route('pegawai.aplikasi.destroy', $application['id']) }}" data-confirm-submit="Hapus aplikasi {{ $application['app_name'] }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Belum ada data aplikasi untuk instansi ini.' : 'Data aplikasi belum tersedia.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataset['rows']->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $dataset['rows']->links() }}</div>
        @endif
    </section>
    @endunless
@endsection
