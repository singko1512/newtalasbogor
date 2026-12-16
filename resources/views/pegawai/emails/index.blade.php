@extends('layouts.portal')

@section('title', 'Data Email Instansi')
@section('header', 'Data Email Instansi')
@section('subheader', 'Direktori email kedinasan milik '.$departmentName)

@php
    $isEditing = $editingEmail !== null;
    $isCreating = request()->boolean('create') && ! $isEditing;
    $showForm = $isCreating || $isEditing || $errors->any();
    $selectedGolonganId = (string) old('id_golongan', $editingEmail['id_golongan'] ?? '');
@endphp

@section('content')
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (! $dataset['available'])
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            Tabel <code>app_md_maildata</code> belum tersedia di database aktif.
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
            <p class="font-semibold">Periksa kembali data email.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($isCreating)
            <div class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white">
                <dl class="grid grid-cols-1 divide-y divide-[#e5ebe6] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="px-5 py-4">
                        <dt class="text-xs font-medium text-[#3f5249]">Total Email Instansi</dt>
                        <dd class="font-display mt-1 text-2xl font-bold text-[#10231b] tabular-nums">{{ number_format($dataset['summary']['total'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-xs font-medium text-[#3f5249]">Domain @bogorkab.go.id</dt>
                        <dd class="font-display mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($dataset['summary']['bogorkab_count'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-xs font-medium text-[#3f5249]">Memiliki Data NIP</dt>
                        <dd class="font-display mt-1 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($dataset['summary']['with_nip_count'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
    @endunless

    @if ($showForm)
        <section class="mb-6 overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#10231b]">{{ $isEditing ? 'Edit Email' : 'Tambah Email' }}</h2>
                <p class="mt-1 text-xs text-[#3f5249]">{{ $departmentName }} · Data hanya dikelola oleh operator instansi ini.</p>
            </div>

            <form method="POST"
                  action="{{ $isEditing ? route('pegawai.emails.update', $editingEmail['id']) : route('pegawai.emails.store') }}"
                  class="space-y-5 p-4 sm:p-6">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                <input type="hidden" name="_filter_search" value="{{ old('_filter_search', request('search', '')) }}">

                <div class="rounded-lg border border-[#e5ebe6] bg-[#f8faf8] px-3 py-2.5 text-xs">
                    <span class="font-semibold text-[#3f5249]">Instansi:</span>
                    <span class="ml-1 font-bold text-[#10231b]">{{ $departmentName }}</span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold">Nama Pemilik Email *
                        <input type="text" name="data_name" required maxlength="255" value="{{ old('data_name', $editingEmail['data_name'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_name')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Alamat Email *
                        <input type="email" name="data_mail" required maxlength="100" value="{{ old('data_mail', $editingEmail['data_mail'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_mail')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">NIP
                        <input type="text" name="data_nip" maxlength="255" value="{{ old('data_nip', $editingEmail['data_nip'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_nip')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">NIK
                        <input type="text" name="data_nik" maxlength="255" value="{{ old('data_nik', $editingEmail['data_nik'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_nik')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Golongan
                        <select name="id_golongan" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                            <option value="">-- PILIH --</option>
                            @foreach ($dataset['form_golongan_options'] as $golongan)
                                <option value="{{ $golongan['id'] }}" @selected($selectedGolonganId === (string) $golongan['id'])>{{ $golongan['label'] }}</option>
                            @endforeach
                        </select>
                        @error('id_golongan')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Jabatan
                        <input type="text" name="data_jab" maxlength="255" value="{{ old('data_jab', $editingEmail['data_jab'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_jab')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Telepon
                        <input type="text" name="data_phone" maxlength="255" value="{{ old('data_phone', $editingEmail['data_phone'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('data_phone')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-xs font-semibold">Keterangan
                        <input type="text" name="comt_maildata" maxlength="255" value="{{ old('comt_maildata', $editingEmail['comt_maildata'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                        @error('comt_maildata')<span class="mt-1 block text-[11px] font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>

                <div class="flex flex-wrap gap-2 border-t border-[#e5ebe6] pt-5">
                    <button type="submit" @disabled(! $dataset['available']) class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white hover:bg-[#143325] disabled:cursor-not-allowed disabled:opacity-50">
                        {{ $isEditing ? 'Simpan Perubahan' : 'Simpan Email' }}
                    </button>
                    <a href="{{ route('pegawai.emails.index', request()->only('search')) }}" class="rounded-lg border border-[#cfd9d2] bg-white px-5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Kembali ke Daftar</a>
                </div>
            </form>
        </section>
    @endif

    @unless ($isCreating)
    <section class="overflow-hidden rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-[#10231b]">Daftar Email {{ $departmentName }}</h2>
                <p class="mt-1 text-xs text-[#3f5249]">Ditemukan {{ number_format($dataset['rows']->total(), 0, ',', '.') }} akun email</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="GET" action="{{ route('pegawai.emails.index') }}" class="flex gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau NIP" class="rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs">
                    <button type="submit" class="rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs font-semibold hover:bg-[#edf2ed]">Cari</button>
                </form>
                <a href="{{ route('pegawai.emails.index', array_filter(['create' => 1, 'search' => request('search')])) }}" class="inline-flex items-center rounded-lg bg-[#1b4332] px-3 py-2 text-xs font-semibold text-white hover:bg-[#143325]">+ Tambah Email</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#e5ebe6] text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">NIP</th>
                        <th class="px-4 py-3">NIK</th>
                        <th class="px-4 py-3">Golongan</th>
                        <th class="px-4 py-3">Jabatan</th>
                        <th class="px-4 py-3">Telepon</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2ef]">
                    @forelse ($dataset['rows'] as $email)
                        <tr class="transition hover:bg-[#fafaf7]">
                            <td class="px-4 py-3.5 font-semibold text-[#10231b]">{{ $email['name'] }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono">{{ $email['email'] }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono tabular-nums">{{ $email['nip'] }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono tabular-nums">{{ $email['masked_nik'] }}</td>
                            <td class="px-4 py-3.5">{{ $email['golongan'] }}</td>
                            <td class="px-4 py-3.5">{{ $email['jabatan'] }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">{{ $email['phone'] }}</td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('pegawai.emails.index', array_filter(['edit' => $email['id'], 'search' => request('search')])) }}" class="rounded-lg border border-[#cfd9d2] px-2.5 py-1.5 font-semibold hover:bg-[#edf2ed]">Edit</a>
                                    <form method="POST" action="{{ route('pegawai.emails.destroy', $email['id']) }}" data-confirm-submit="Hapus data email {{ $email['email'] }}?">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_filter_search" value="{{ request('search', '') }}">
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-xs text-[#3f5249]">
                                {{ $dataset['available'] ? 'Belum ada data email untuk instansi ini.' : 'Data email belum tersedia.' }}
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
