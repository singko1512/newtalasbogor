@extends('layouts.portal')

@section('title', 'Data Email Bogorkab')
@section('header', 'Data Email Bogorkab')
@section('subheader', 'Direktori akun email kedinasan @bogorkab.go.id per pegawai dan instansi dari database (app_md_maildata)')

@section('content')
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

    {{-- Form Filter --}}
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
        <form method="GET" action="{{ route('staff.emails.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#3f5249]">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama pegawai, NIP, alamat email, jabatan, atau instansi..."
                       class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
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
                <label class="block text-[11px] font-semibold text-[#3f5249]">Golongan</label>
                <select name="golongan_id" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Golongan</option>
                    @foreach ($dataset['golongan_options'] as $gol)
                        <option value="{{ $gol['id'] }}" @selected((int) request('golongan_id') === $gol['id'])>{{ $gol['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#3f5249]">Domain Email</label>
                <select name="domain" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs">
                    <option value="">Semua Domain</option>
                    <option value="bogorkab" @selected(request('domain') === 'bogorkab')>@bogorkab.go.id</option>
                    <option value="lainnya" @selected(request('domain') === 'lainnya')>Domain Lainnya</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#143325] cursor-pointer">Filter</button>
                <a href="{{ route('staff.emails.index') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-3.5 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed]">Reset</a>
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
@endsection
