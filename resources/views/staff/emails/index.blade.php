@extends('layouts.portal')

@section('title', 'Data Email Bogorkab')
@section('header', 'Data Email Bogorkab')
@section('subheader', 'Direktori akun email kedinasan @bogorkab.go.id per pegawai dan instansi dari database (app_md_maildata)')

@section('content')
    @php
        $activeEditId = (int) (old('_edit_id') ?: ($editingEmail['id'] ?? 0));
        $isEditing = $activeEditId > 0;
        $shouldOpenEmailModal = $isEditing || $errors->any();
        $activeFilterParams = array_filter([
            'search' => trim((string) request('search')),
            'instansi_id' => request()->integer('instansi_id') ?: null,
            'golongan_id' => request()->integer('golongan_id') ?: null,
            'domain' => trim((string) request('domain')),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    @endphp

    @if (session('error'))
        <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Strip Ringkasan --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
        <dl class="grid grid-cols-2 divide-y divide-[#e5ebe6] sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Total Akun Email</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Domain @bogorkab.go.id</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($dataset['summary']['bogorkab_count'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Instansi Tercakup</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-[#1b4332] tabular-nums">{{ number_format($dataset['summary']['instansi_count'], 0, ',', '.') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-[#3f5249]">Memiliki Data NIP</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($dataset['summary']['with_nip_count'], 0, ',', '.') }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Filter Auto-Submit & Tombol Tambah Email --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.emails.index') }}" data-email-filter-form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="email-filter-search" class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <div class="relative mt-1">
                    <input id="email-filter-search"
                           type="text"
                           name="search"
                           value="{{ request('search') }}"
                           data-email-search-input
                           placeholder="Nama pegawai, NIP, alamat email, jabatan, atau instansi..."
                           class="block w-full rounded-lg border border-[#cfd9d2] py-2 pl-3 {{ filled(request('search')) ? 'pr-8' : 'pr-3' }} text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    @if (filled(request('search')))
                        <button type="button"
                                data-email-search-clear
                                aria-label="Hapus kata kunci pencarian"
                                class="absolute inset-y-0 right-2 flex items-center text-sm font-bold text-[#6b7d73] hover:text-[#10231b] cursor-pointer">
                            &times;
                        </button>
                    @endif
                </div>
            </div>
            <div>
                <label for="email-filter-instansi" class="block text-[11px] font-semibold text-[#3f5249]">Instansi</label>
                <select id="email-filter-instansi"
                        name="instansi_id"
                        data-email-auto-filter
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Instansi</option>
                    @foreach ($dataset['instansi_options'] as $inst)
                        <option value="{{ $inst['id'] }}" @selected((int) request('instansi_id') === $inst['id'])>{{ $inst['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="email-filter-golongan" class="block text-[11px] font-semibold text-[#3f5249]">Golongan</label>
                <select id="email-filter-golongan"
                        name="golongan_id"
                        data-email-auto-filter
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Golongan</option>
                    @foreach ($dataset['golongan_options'] as $gol)
                        <option value="{{ $gol['id'] }}" @selected((int) request('golongan_id') === $gol['id'])>{{ $gol['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="email-filter-domain" class="block text-[11px] font-semibold text-[#3f5249]">Domain Email</label>
                <select id="email-filter-domain"
                        name="domain"
                        data-email-auto-filter
                        class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                    <option value="">Semua Domain</option>
                    @foreach ($dataset['domain_options'] as $dom)
                        <option value="{{ $dom['value'] }}" @selected(request('domain') === $dom['value'])>{{ $dom['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="button"
                        data-email-create-open
                        @disabled(! $dataset['available'])
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                    <span>+ Tambah Email</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Data Email --}}
    <div class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <p class="text-xs font-semibold text-[#3f5249]">Menampilkan <strong class="text-[#10231b] tabular-nums">{{ number_format($dataset['rows']->total(), 0, ',', '.') }}</strong> akun email</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Nama Pemilik Akun</th>
                        <th class="px-4 py-3">Alamat Email Resmi</th>
                        <th class="px-4 py-3">Instansi</th>
                        <th class="px-4 py-3">Jabatan &amp; Golongan</th>
                        <th class="px-4 py-3">Kontak</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $item)
                        @php
                            $detailPayload = json_encode([
                                'title' => $item['name'],
                                'subtitle' => $item['email'],
                                'fields' => [
                                    ['label' => 'Alamat Email', 'value' => $item['email']],
                                    ['label' => 'Instansi', 'value' => $item['instansi']],
                                    ['label' => 'NIP', 'value' => $item['nip']],
                                    ['label' => 'NIK (Tersamar)', 'value' => $item['masked_nik']],
                                    ['label' => 'Golongan / Pangkat', 'value' => $item['golongan']],
                                    ['label' => 'Jabatan', 'value' => $item['jabatan']],
                                    ['label' => 'Nomor Telepon', 'value' => $item['phone']],
                                    ['label' => 'Tanggal Data', 'value' => $item['tanggal']],
                                    ['label' => 'Keterangan', 'value' => $item['keterangan']],
                                ],
                            ], JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="transition hover:bg-[#fafaf7]">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-[#10231b]">{{ $item['name'] }}</p>
                                <span class="font-mono text-[11px] text-[#3f5249] tabular-nums">NIP: {{ $item['nip'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="rounded border px-2 py-0.5 font-mono text-[11px] font-semibold {{ $item['is_official_domain'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-[#d6ded7] bg-[#f6f5f0] text-[#10231b]' }}">
                                        {{ $item['email'] }}
                                    </span>
                                    @if ($item['email'] !== '-')
                                        <button type="button"
                                                data-copy-text="{{ $item['email'] }}"
                                                data-copy-label="Salin"
                                                class="rounded border border-[#cfd9d2] bg-white px-2 py-0.5 text-[10px] font-semibold text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b] cursor-pointer">
                                            Salin
                                        </button>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-[#10231b]">{{ $item['instansi'] }}</td>
                            <td class="px-4 py-3.5 max-w-xs">
                                <p class="font-medium text-[#10231b]">{{ $item['jabatan'] }}</p>
                                <span class="text-[11px] text-[#3f5249]">{{ $item['golongan'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-[#3f5249] tabular-nums">{{ $item['phone'] }}</td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            data-admin-detail-trigger
                                            data-admin-detail="{{ $detailPayload }}"
                                            class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed] cursor-pointer">
                                        Detail
                                    </button>
                                    <a href="{{ route('staff.emails.index', array_merge($activeFilterParams, ['edit' => $item['id']])) }}"
                                       class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]">
                                        Edit
                                    </a>
                                    <form method="POST"
                                          action="{{ route('staff.emails.destroy', $item['id']) }}"
                                          data-confirm-submit="Hapus permanen akun email {{ $item['name'] }} ({{ $item['email'] }}) dari database?">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                                        <input type="hidden" name="_filter_instansi_id" value="{{ $activeFilterParams['instansi_id'] ?? '' }}">
                                        <input type="hidden" name="_filter_golongan_id" value="{{ $activeFilterParams['golongan_id'] ?? '' }}">
                                        <input type="hidden" name="_filter_domain" value="{{ $activeFilterParams['domain'] ?? '' }}">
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
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Tidak ada akun email yang cocok dengan filter pencarian.' : 'Tabel app_md_maildata belum tersedia di database aktif.' }}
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

    {{-- Pop-up Modal Tambah / Edit Data Email --}}
    <div id="email-crud-modal"
         data-modal
         role="dialog"
         aria-modal="true"
         aria-labelledby="email-modal-heading"
         class="fixed inset-0 z-50 {{ $shouldOpenEmailModal ? 'flex' : 'hidden' }} items-center justify-center bg-[#081710]/70 p-4 backdrop-blur-[1px]">
        <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] border-t-4 border-t-[#1b4332] bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span data-email-modal-dot class="h-2.5 w-2.5 shrink-0 rounded-full {{ $isEditing ? 'bg-[#b45309]' : 'bg-[#1b4332]' }}"></span>
                    <h2 id="email-modal-heading"
                        data-email-modal-title
                        class="font-display truncate text-sm font-bold uppercase tracking-wider text-[#10231b]">
                        {{ $isEditing ? 'EDIT EMAIL' : 'TAMBAH EMAIL' }}
                    </h2>
                </div>
                <button type="button"
                        data-email-modal-close
                        @if ($isEditing) data-edit-cancel-url="{{ route('staff.emails.index', $activeFilterParams) }}" @endif
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-base leading-none text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer"
                        aria-label="Tutup">
                    &times;
                </button>
            </div>

            <form method="POST"
                  action="{{ $isEditing ? route('staff.emails.update', $activeEditId) : route('staff.emails.store') }}"
                  data-email-crud-form
                  data-store-action="{{ route('staff.emails.store') }}"
                  class="flex-1 overflow-y-auto p-5 sm:p-6">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                <input type="hidden" name="_edit_id" value="{{ $isEditing ? $activeEditId : '' }}">
                <input type="hidden" name="_filter_search" value="{{ $activeFilterParams['search'] ?? '' }}">
                <input type="hidden" name="_filter_instansi_id" value="{{ $activeFilterParams['instansi_id'] ?? '' }}">
                <input type="hidden" name="_filter_golongan_id" value="{{ $activeFilterParams['golongan_id'] ?? '' }}">
                <input type="hidden" name="_filter_domain" value="{{ $activeFilterParams['domain'] ?? '' }}">

                {{-- Instansi (Full Width Scrollable Dropdown DB) --}}
                <div class="mb-6 grid grid-cols-1 items-center gap-2 border-b border-[#e5ebe6] pb-5 md:grid-cols-12 md:gap-4">
                    <label for="email-form-instansi" class="text-xs font-bold text-[#10231b] md:col-span-2">
                        Instansi <span class="text-red-600">*</span>
                    </label>
                    <div class="md:col-span-10">
                        <select id="email-form-instansi"
                                name="id_instansi"
                                required
                                class="block max-h-60 w-full overflow-y-auto rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            <option value="">-- PILIH --</option>
                            @foreach ($dataset['form_instansi_options'] as $inst)
                                <option value="{{ $inst['id'] }}" @selected((string) old('id_instansi', $editingEmail['id_instansi'] ?? '') === (string) $inst['id'])>
                                    {{ $inst['name'] }}@if (!empty($inst['type'])) ({{ $inst['type'] }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('id_instansi')
                            <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 2 Kolom: DESKRIPSI & KETERANGAN --}}
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                    {{-- Kolom Kiri: DESKRIPSI --}}
                    <div class="space-y-4">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">DESKRIPSI</h3>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-nama" class="text-xs font-semibold text-[#10231b] sm:col-span-4">
                                Nama <span class="text-red-600">*</span>
                            </label>
                            <div class="sm:col-span-8">
                                <input id="email-form-nama"
                                       type="text"
                                       name="data_name"
                                       value="{{ old('data_name', $editingEmail['data_name'] ?? '') }}"
                                       placeholder="Nama"
                                       required
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_name')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-email" class="text-xs font-semibold text-[#10231b] sm:col-span-4">
                                Email <span class="text-red-600">*</span>
                            </label>
                            <div class="sm:col-span-8">
                                <input id="email-form-email"
                                       type="email"
                                       name="data_mail"
                                       value="{{ old('data_mail', $editingEmail['data_mail'] ?? '') }}"
                                       placeholder="Email"
                                       required
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_mail')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-nip" class="text-xs font-semibold text-[#10231b] sm:col-span-4">NIP</label>
                            <div class="sm:col-span-8">
                                <input id="email-form-nip"
                                       type="text"
                                       name="data_nip"
                                       value="{{ old('data_nip', $editingEmail['data_nip'] ?? '') }}"
                                       placeholder="NIP"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_nip')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-nik" class="text-xs font-semibold text-[#10231b] sm:col-span-4">NIK</label>
                            <div class="sm:col-span-8">
                                <input id="email-form-nik"
                                       type="text"
                                       name="data_nik"
                                       value="{{ old('data_nik', $editingEmail['data_nik'] ?? '') }}"
                                       placeholder="NIK"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_nik')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-golongan" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Golongan</label>
                            <div class="sm:col-span-8">
                                <select id="email-form-golongan"
                                        name="id_golongan"
                                        class="block max-h-60 w-full overflow-y-auto rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="">-- PILIH --</option>
                                    @foreach ($dataset['form_golongan_options'] as $gol)
                                        <option value="{{ $gol['id'] }}" @selected((string) old('id_golongan', $editingEmail['id_golongan'] ?? '') === (string) $gol['id'])>
                                            {{ $gol['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_golongan')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 pt-2 sm:grid-cols-12 sm:gap-3">
                            <div class="hidden sm:block sm:col-span-4"></div>
                            <div class="flex flex-wrap items-center gap-2 sm:col-span-8">
                                <button type="submit"
                                        @disabled(! $dataset['available'])
                                        class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                                    Simpan
                                </button>
                                <button type="button"
                                        data-email-modal-close
                                        @if ($isEditing) data-edit-cancel-url="{{ route('staff.emails.index', $activeFilterParams) }}" @endif
                                        class="rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed] cursor-pointer">
                                    Kembali
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: KETERANGAN --}}
                    <div class="space-y-4">
                        <div class="border-l-2 border-[#1b4332] pl-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#10231b]">KETERANGAN</h3>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-jabatan" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Jabatan</label>
                            <div class="sm:col-span-8">
                                <input id="email-form-jabatan"
                                       type="text"
                                       name="data_jab"
                                       value="{{ old('data_jab', $editingEmail['data_jab'] ?? '') }}"
                                       placeholder="Jabatan"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_jab')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-telpon" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Telpon</label>
                            <div class="sm:col-span-8">
                                <input id="email-form-telpon"
                                       type="text"
                                       name="data_phone"
                                       value="{{ old('data_phone', $editingEmail['data_phone'] ?? '') }}"
                                       placeholder="Telpon"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('data_phone')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-12 sm:gap-3">
                            <label for="email-form-keterangan" class="text-xs font-semibold text-[#10231b] sm:col-span-4">Keterangan</label>
                            <div class="sm:col-span-8">
                                <input id="email-form-keterangan"
                                       type="text"
                                       name="comt_maildata"
                                       value="{{ old('comt_maildata', $editingEmail['comt_maildata'] ?? '') }}"
                                       placeholder="Keterangan"
                                       class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs text-[#10231b] focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                @error('comt_maildata')
                                    <p data-email-field-error class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
