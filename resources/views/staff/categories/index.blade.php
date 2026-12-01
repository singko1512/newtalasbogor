@extends('layouts.portal')

@section('title', 'Katalog Layanan & Instansi OPD')
@section('header', 'Katalog Layanan, Subkategori & Instansi OPD')
@section('subheader', 'Kelola daftar layanan domain/infrastruktur Diskominfo beserta pemetaan keahlian pegawai')

@section('content')
    @php($isSupervisor = auth()->user()->isSupervisor())

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Categories & Subcategories List -->
        <div class="lg:col-span-2 space-y-5">
            @foreach ($categories as $category)
                <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3.5">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-sm font-bold text-[#10231b]">{{ $category->name }}</h3>
                                <span class="rounded-full border border-[#d6ded7] bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 tabular-nums">{{ $category->tickets_count }} e-tiket</span>
                            </div>
                            @if ($category->description)
                                <p class="mt-1 text-xs text-[#3f5249]">{{ $category->description }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $category->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-[#d6ded7] bg-slate-100 text-[#3f5249]' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if ($isSupervisor)
                                <button type="button" data-modal-open="edit-category-{{ $category->id }}" class="rounded-lg border border-[#d6ded7] bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 cursor-pointer">
                                    Edit
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($isSupervisor)
                        <div id="edit-category-{{ $category->id }}" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 backdrop-blur-[1px] p-4">
                            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
                                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-6 py-4">
                                    <h3 class="text-sm font-bold text-[#10231b]">Edit Kategori Layanan</h3>
                                    <button type="button" data-modal-close class="text-lg leading-none text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                                </div>
                                <form method="POST" action="{{ route('staff.categories.update', $category) }}" class="p-6 space-y-3.5 text-xs">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="font-semibold text-slate-700">Nama Kategori</label>
                                        <input type="text" name="name" value="{{ $category->name }}" required class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="font-semibold text-slate-700">Deskripsi</label>
                                        <textarea name="description" rows="2" class="mt-1 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2">{{ $category->description }}</textarea>
                                    </div>
                                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-[#cfd9d2] text-[#1b4332]">
                                        <span>Kategori Aktif</span>
                                    </label>
                                    <div class="flex justify-end gap-2 pt-2">
                                        <button type="button" data-modal-close class="rounded-lg border border-[#cfd9d2] px-3.5 py-2 font-semibold text-slate-700 cursor-pointer">Batal</button>
                                        <button type="submit" class="rounded-lg bg-[#1b4332] px-4 py-2 font-semibold text-white hover:bg-[#143325] cursor-pointer">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif

                    <div class="mt-3.5 flex flex-wrap gap-2">
                        @forelse ($category->subcategories as $sub)
                            <div class="inline-flex items-center gap-2 rounded-lg border border-[#d6ded7] bg-[#f8faf8] px-3 py-1.5 text-xs">
                                <span class="font-medium {{ $sub->is_active ? 'text-slate-800' : 'line-through text-slate-400' }}">{{ $sub->name }}</span>
                                @if ($sub->default_specialty)
                                    <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#143325]">{{ $sub->default_specialty }}</span>
                                @endif
                                @if ($isSupervisor)
                                    <form method="POST" action="{{ route('staff.subcategories.toggle', $sub) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-[10px] font-semibold text-[#3f5249] underline hover:text-[#10231b] cursor-pointer">
                                            {{ $sub->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada subkategori.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach

            <!-- Departments Card -->
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
                <div class="border-b border-[#e5ebe6] bg-[#f8faf8] px-5 py-4">
                    <h3 class="text-sm font-bold text-[#10231b]">Daftar Dinas / OPD &amp; Bidang Diskominfo</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-[#f8faf8] text-left text-[11px] font-semibold text-[#3f5249]">
                            <tr>
                                <th class="px-5 py-3">Kode</th>
                                <th class="px-5 py-3">Nama Instansi / Bidang</th>
                                <th class="px-5 py-3">Lokasi</th>
                                <th class="px-5 py-3">Akun / E-Tiket</th>
                                @if ($isSupervisor) <th class="px-5 py-3 text-right">Status</th> @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($departments as $dept)
                                <tr class="transition hover:bg-[#f8faf8]">
                                    <td class="px-5 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 font-mono font-bold text-[#10231b]">{{ $dept->code }}</span></td>
                                    <td class="px-5 py-3 font-semibold text-slate-800">{{ $dept->name }}</td>
                                    <td class="px-5 py-3 text-[#3f5249]">{{ $dept->location ?? '-' }}</td>
                                    <td class="px-5 py-3 tabular-nums text-[#3f5249]">{{ $dept->users_count }} akun &middot; {{ $dept->tickets_count }} e-tiket</td>
                                    @if ($isSupervisor)
                                        <td class="px-5 py-3 text-right">
                                            <form method="POST" action="{{ route('staff.departments.toggle', $dept) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold cursor-pointer {{ $dept->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-[#d6ded7] bg-slate-100 text-[#3f5249]' }}">
                                                    {{ $dept->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Supervisor Add Forms -->
        <div class="space-y-5">
            @if ($isSupervisor)
                <form method="POST" action="{{ route('staff.categories.store') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#10231b]">Tambah Kategori Layanan</h3>
                    <input type="text" name="name" required placeholder="Nama kategori baru" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <textarea name="description" rows="2" placeholder="Deskripsi singkat" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs"></textarea>
                    <input type="number" name="sort_order" value="10" min="0" placeholder="Urutan" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <button type="submit" class="w-full rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">Simpan Kategori</button>
                </form>

                <form method="POST" action="{{ route('staff.subcategories.store') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#10231b]">Tambah Subkategori</h3>
                    <select name="category_id" required class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" required placeholder="Nama subkategori" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <select name="default_specialty" class="block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-xs shadow-2xs">
                        <option value="">-- Rekomendasi Keahlian Pegawai --</option>
                        @foreach (\App\Models\Technician::SPECIALTIES as $spec)
                            <option value="{{ $spec }}">{{ $spec }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-[#143325] cursor-pointer">Simpan Subkategori</button>
                </form>

                <form method="POST" action="{{ route('staff.departments.store') }}" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#10231b]">Tambah Dinas / Bidang</h3>
                    <input type="text" name="code" required placeholder="Kode (mis. DINKES)" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <input type="text" name="name" required placeholder="Nama Dinas / Unit Kerja" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <input type="text" name="location" placeholder="Alamat / Lokasi Gedung" class="block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-xs shadow-2xs">
                    <button type="submit" class="w-full rounded-lg border border-[#1b4332] bg-white px-4 py-2 text-xs font-semibold text-[#10231b] hover:bg-slate-50 cursor-pointer">Simpan Instansi</button>
                </form>
            @else
                <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-slate-400 p-5 text-xs text-[#3f5249]">
                    <p class="font-bold text-[#10231b]">Mode Lihat Saja (Read-Only)</p>
                    <p class="mt-1.5 leading-relaxed">Penambahan atau perubahan data master Kategori Layanan, Subkategori, dan Instansi dikelola penuh oleh Supervisor Diskominfo.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
