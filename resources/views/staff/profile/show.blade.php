@extends('layouts.portal')

@section('title', 'Profil Pegawai Diskominfo')
@section('header', 'Profil Pegawai & Ketersediaan Penugasan')
@section('subheader', 'Perbarui identitas, kontak, status kesiapan penanganan e-tiket, dan kata sandi')

@section('content')
    <!-- Identity Summary Card -->
    <div class="mb-6 rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] flex flex-col gap-4 border-l-4 border-l-[#1b4332] p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#1b4332] text-base font-bold text-white shadow-sm">
                {{ $user->initials() }}
            </span>
            <div>
                <h2 class="text-base font-bold text-[#10231b]">{{ $user->name }}</h2>
                <p class="text-xs text-[#3f5249]">{{ $user->position }} &middot; {{ $user->department?->name ?? 'Diskominfo' }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono font-semibold text-slate-700">NIP {{ $user->nip }}</span>
                    <span class="rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-[#143325]">{{ $user->role?->name }}</span>
                    @if ($user->technician)
                        <span class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">{{ $user->technician->specialty }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Update Profile -->
        <form method="POST" action="{{ route('staff.profile.update') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-[#10231b]">Informasi Pegawai Diskominfo</h2>
                <p class="mt-0.5 text-xs text-[#3f5249]">Perbarui kontak atau status ketersediaan penugasan layanan.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                    class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-[#3f5249]">NIP</label>
                    <input type="text" value="{{ $user->nip }}" disabled class="mt-1.5 block w-full rounded-lg border border-[#d6ded7] bg-slate-50 px-3 py-2 text-sm text-[#3f5249] tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#3f5249]">Email Dinas</label>
                    <input type="text" value="{{ $user->email }}" disabled class="mt-1.5 block w-full rounded-lg border border-[#d6ded7] bg-slate-50 px-3 py-2 text-sm text-[#3f5249]">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Bidang / Unit Kerja</label>
                    <select name="department_id" required class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(old('department_id', $user->department_id) == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Jabatan</label>
                    <input type="text" name="position" value="{{ old('position', $user->position) }}" required
                        class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">No. HP / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                    class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>

            @if ($user->technician)
                <label class="flex items-center gap-2.5 rounded-xl border border-[#d6ded7] bg-slate-50 px-4 py-3 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="hidden" name="is_available" value="0">
                    <input type="checkbox" name="is_available" value="1" @checked($user->technician->is_available) class="h-4 w-4 rounded border-[#cfd9d2] text-[#1b4332]">
                    <span>Status Tersedia Menerima Penugasan E-Tiket ({{ $user->technician->specialty }})</span>
                </label>
            @endif

            <button type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325] cursor-pointer">
                Simpan Perubahan Profil
            </button>
        </form>

        <!-- Update Password -->
        <form method="POST" action="{{ route('staff.profile.password') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-[#10231b]">Keamanan Akun &amp; Kata Sandi</h2>
                <p class="mt-0.5 text-xs text-[#3f5249]">Perbarui kata sandi secara berkala untuk menjaga keamanan data layanan.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8" class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required minlength="8" class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none">
            </div>

            <button type="submit" class="rounded-lg bg-[#1b4332] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#143325] cursor-pointer">
                Perbarui Kata Sandi
            </button>
        </form>
    </div>
@endsection
