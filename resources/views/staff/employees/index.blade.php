@extends('layouts.portal')

@section('title', 'Akun Dinas & Pegawai Diskominfo')
@section('header', 'Manajemen Akun Dinas Pemohon & Pegawai')
@section('subheader', 'Verifikasi pendaftar operator dinas baru serta kelola akun internal, teknisi, dan supervisor')

@section('content')
    @php($isSupervisor = auth()->user()->isSupervisor())

    <!-- Filter Bar & Actions -->
    <div class="mb-5 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] flex flex-col gap-4 p-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('staff.employees.index') }}" class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs {{ $statusFilter === '' && $roleFilter === '' ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
                Semua Akun
            </a>
            <a href="{{ route('staff.employees.index', ['status' => 'pending']) }}" class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs {{ $statusFilter === 'pending' ? 'border-amber-600 bg-amber-600 text-white' : 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                Menunggu Aktivasi ({{ $pendingCount }})
            </a>
            <a href="{{ route('staff.employees.index', ['role' => 'pegawai']) }}" class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs {{ $roleFilter === 'pegawai' ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
                Dinas Pemohon
            </a>
            <a href="{{ route('staff.employees.index', ['role' => 'petugas']) }}" class="rounded-lg border px-3.5 py-1.5 text-xs font-semibold shadow-2xs {{ $roleFilter === 'petugas' ? 'border-[#1b4332] bg-[#1b4332] text-white' : 'border-[#d6ded7] bg-white text-slate-700 hover:bg-slate-50' }}">
                Pegawai Diskominfo
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('staff.employees.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIP, atau email..."
                    class="rounded-lg border border-[#cfd9d2] px-3 py-1.5 text-xs shadow-2xs focus:border-[#1b4332] focus:outline-none">
                <button type="submit" class="rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
            @if ($isSupervisor)
                <button type="button" data-modal-open="create-user-modal" class="rounded-lg bg-[#1b4332] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#143325] cursor-pointer">
                    + Tambah Akun
                </button>
            @endif
        </div>
    </div>

    <!-- Users Table -->
    <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                    <tr>
                        <th class="px-5 py-3">Nama &amp; NIP</th>
                        <th class="px-5 py-3">Email &amp; Kontak</th>
                        <th class="px-5 py-3">Instansi / Jabatan</th>
                        <th class="px-5 py-3">Role / Keahlian</th>
                        <th class="px-5 py-3">Status Akun</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $emp)
                        @php($badge = $emp->statusBadge())
                        <tr class="transition hover:bg-[#f8faf8]">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 border border-[#d6ded7] text-[11px] font-bold text-[#10231b]">
                                        {{ $emp->initials() }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $emp->name }}</p>
                                        <p class="font-mono text-[11px] text-[#3f5249] tabular-nums">NIP {{ $emp->nip }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-slate-800">{{ $emp->email }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $emp->phone ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $emp->department?->name ?? '-' }}</p>
                                <p class="text-[11px] text-[#3f5249]">{{ $emp->position ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-semibold text-[#10231b]">{{ $emp->role?->name }}</span>
                                @if ($emp->technician)
                                    <p class="text-[11px] font-medium text-[#1b4332]">{{ $emp->technician->specialty }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($emp->account_status === \App\Models\User::STATUS_PENDING)
                                        <form method="POST" action="{{ route('staff.employees.approve', $emp) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                                Aktifkan
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('staff.employees.reject', $emp) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                                                Tolak
                                            </button>
                                        </form>
                                    @elseif ($isSupervisor && $emp->id !== auth()->id())
                                        <button type="button" data-modal-open="edit-user-modal-{{ $emp->id }}" class="rounded-lg border border-[#b9c8be] bg-[#edf2ed] px-2.5 py-1 text-[11px] font-semibold text-[#143325] hover:bg-[#d6ded7] cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('staff.employees.toggle', $emp) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-[#d6ded7] bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                                {{ $emp->account_status === \App\Models\User::STATUS_ACTIVE ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @elseif ($isSupervisor)
                                        <button type="button" data-modal-open="edit-user-modal-{{ $emp->id }}" class="rounded-lg border border-[#b9c8be] bg-[#edf2ed] px-2.5 py-1 text-[11px] font-semibold text-[#143325] hover:bg-[#d6ded7] cursor-pointer">
                                            Edit
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-[#3f5249]">Tidak ada data akun ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-[#e5ebe6] px-5 py-3.5">{{ $users->links() }}</div>
        @endif
    </div>

    @if ($isSupervisor)
        <!-- Create User Modal -->
        <div id="create-user-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 backdrop-blur-[1px] p-4">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-6 py-4">
                    <h3 class="text-sm font-bold text-[#10231b]">Tambah Akun Internal / OPD Baru</h3>
                    <button type="button" data-modal-close class="text-lg leading-none text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('staff.employees.store') }}" class="p-6 space-y-3.5 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="font-semibold text-slate-700">Nama Lengkap</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                        <div>
                            <label class="font-semibold text-slate-700">NIP</label>
                            <input type="text" name="nip" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="font-semibold text-slate-700">Email Dinas</label>
                            <input type="email" name="email" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                        <div>
                            <label class="font-semibold text-slate-700">No. HP / WhatsApp</label>
                            <input type="text" name="phone" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="font-semibold text-slate-700">Role</label>
                            <select name="role_id" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="font-semibold text-slate-700">Instansi / Bidang</label>
                            <select name="department_id" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="font-semibold text-slate-700">Jabatan</label>
                            <input type="text" name="position" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                        <div>
                            <label class="font-semibold text-slate-700">Keahlian (jika Pegawai Diskominfo)</label>
                            <select name="specialty" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                @foreach (\App\Models\Technician::SPECIALTIES as $spec)
                                    <option value="{{ $spec }}">{{ $spec }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="font-semibold text-slate-700">Kata Sandi Awal</label>
                        <input type="password" name="password" required minlength="8" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" data-modal-close class="rounded-lg border border-[#cfd9d2] px-4 py-2 font-semibold text-slate-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 font-semibold text-white hover:bg-[#143325] cursor-pointer">Buat Akun Aktif</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit User Modals -->
        @foreach ($users as $emp)
            <div id="edit-user-modal-{{ $emp->id }}" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 backdrop-blur-[1px] p-4">
                <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-6 py-4">
                        <h3 class="text-sm font-bold text-[#10231b]">Edit Data: {{ $emp->name }}</h3>
                        <button type="button" data-modal-close class="text-lg leading-none text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('staff.employees.update', $emp) }}" class="p-6 space-y-3.5 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="font-semibold text-slate-700">Nama Lengkap</label>
                                <input type="text" name="name" value="{{ $emp->name }}" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                            </div>
                            <div>
                                <label class="font-semibold text-slate-700">No. HP / WhatsApp</label>
                                <input type="text" name="phone" value="{{ $emp->phone }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="font-semibold text-slate-700">Role</label>
                                <select name="role_id" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($emp->role_id === $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="font-semibold text-slate-700">Instansi / Bidang</label>
                                <select name="department_id" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                    @foreach ($departments as $dept)
                                        <option value="{{ $dept->id }}" @selected($emp->department_id === $dept->id)>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="font-semibold text-slate-700">Jabatan</label>
                                <input type="text" name="position" value="{{ $emp->position }}" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                            </div>
                            <div>
                                <label class="font-semibold text-slate-700">Keahlian Pegawai</label>
                                <select name="specialty" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2">
                                    @foreach (\App\Models\Technician::SPECIALTIES as $spec)
                                        <option value="{{ $spec }}" @selected($emp->technician?->specialty === $spec)>{{ $spec }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="font-semibold text-slate-700">Reset Kata Sandi (Opsional)</label>
                            <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak ingin mengubah kata sandi" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                        </div>
                        @if ($emp->technician)
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_available" value="1" @checked($emp->technician->is_available) class="rounded border-[#cfd9d2] text-[#1b4332]">
                                <span>Petugas tersedia menerima penugasan</span>
                            </label>
                        @endif
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" data-modal-close class="rounded-lg border border-[#cfd9d2] px-4 py-2 font-semibold text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 font-semibold text-white hover:bg-[#143325] cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endsection
