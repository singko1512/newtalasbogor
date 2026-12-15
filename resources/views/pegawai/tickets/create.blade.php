@extends('layouts.portal')

@section('title', 'Ajukan Layanan / Tanya Diskominfo')
@section('header', 'Ajukan Layanan atau Tanya Pegawai Diskominfo')
@section('subheader', 'Lengkapi formulir permohonan domain, server, SSL, atau pertanyaan layanan resmi ke Diskominfo')

@section('content')
    @php
        $selectedCatId = old('category_id', $preselectedCategory?->id);
        $selectedType = old('ticket_type', $preselectedType ?? 'service_request');
        $isQuestionMode = $selectedType === \App\Models\Ticket::TYPE_INCIDENT;
    @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('pegawai.tickets.store') }}" enctype="multipart/form-data" class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] overflow-hidden">
                @csrf

                <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-[#10231b]">Formulir Pengajuan E-Tiket Layanan</h2>
                        <p class="mt-0.5 text-xs text-[#3f5249]">Nomor e-tiket otomatis (<span class="font-mono font-semibold text-[#10231b]">HD-{{ now()->format('Y') }}-XXXXX</span>) dibuat setelah formulir dikirim.</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-200/80">
                    <!-- Section 1: Jenis & Kategori -->
                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-bold text-[#10231b]">1. Jenis Pengajuan <span class="text-red-600">*</span></label>
                            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#cfd9d2] bg-white p-3.5 transition hover:border-slate-400 has-[:checked]:border-[#1b4332] has-[:checked]:bg-[#edf2ed]/60 has-[:checked]:ring-2 has-[:checked]:ring-[#1b4332]/15">
                                    <input type="radio" name="ticket_type" value="service_request" @checked($selectedType === 'service_request') class="mt-0.5 text-[#1b4332] focus:ring-[#1b4332]">
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">Pengajuan Layanan Baru</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[#3f5249]">Pembelian domain, subdomain, hosting VPS, sertifikat SSL, atau email dinas</p>
                                    </div>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#cfd9d2] bg-white p-3.5 transition hover:border-slate-400 has-[:checked]:border-[#1b4332] has-[:checked]:bg-[#edf2ed]/60 has-[:checked]:ring-2 has-[:checked]:ring-[#1b4332]/15">
                                    <input type="radio" name="ticket_type" value="incident" @checked($selectedType === 'incident') class="mt-0.5 text-[#1b4332] focus:ring-[#1b4332]">
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">Pertanyaan / Konsultasi / Kendala</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[#3f5249]">Bertanya langsung ke pegawai Diskominfo atau melaporkan gangguan teknis</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div data-service-category-group class="space-y-5 {{ $isQuestionMode ? 'hidden' : '' }}">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="ticket-category-select" class="block text-xs font-semibold text-slate-700">Kategori Layanan <span class="text-red-600">*</span></label>
                                    <select id="ticket-category-select" name="category_id" @required(! $isQuestionMode) @disabled($isQuestionMode)
                                        class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                        <option value="">-- Pilih Kategori --</option>
                                        @foreach ($categories as $category)
                                            @php
                                                $defaultUnit = match ($category->slug) {
                                                    'siklus-pengembangan-aplikasi',
                                                    'perubahan-website-aplikasi',
                                                    'perubahan-operator',
                                                    'email-bogorkab' => 'Aplikasi Informatika',
                                                    'penutupan-domain',
                                                    'pengaktifan-domain' => 'Persandian & Keamanan Informasi',
                                                    default => 'Infrastruktur & Jaringan',
                                                };
                                            @endphp
                                            <option value="{{ $category->id }}" data-default-unit="{{ $defaultUnit }}" @selected($selectedCatId == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="ticket-subcategory-select" class="block text-xs font-semibold text-slate-700">Subkategori</label>
                                    <select id="ticket-subcategory-select" name="subcategory_id" data-selected="{{ old('subcategory_id') }}" @disabled($isQuestionMode)
                                        class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                        <option value="">-- Pilih Kategori Terlebih Dahulu --</option>
                                    </select>
                                </div>
                            </div>

                            <p id="ticket-routing-hint" class="hidden rounded-lg border border-[#1b4332]/20 bg-[#edf2ed]/70 px-3.5 py-2 text-xs text-[#10231b]">
                                Otomatis ditujukan ke bidang: <strong data-routing-unit class="font-bold text-[#1b4332]"></strong>
                            </p>
                        </div>
                    </div>

                    <!-- Section 2: Rincian Layanan / Form Pertanyaan -->
                    <div class="p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p data-ticket-section-heading class="text-xs font-bold text-[#10231b]">
                                {{ $isQuestionMode ? '2. Formulir Pertanyaan ke Pegawai Diskominfo' : '2. Rincian Permohonan Layanan' }}
                            </p>
                            <span data-ticket-mode-badge class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isQuestionMode ? 'bg-[#fbf4e4] text-[#784f14]' : 'bg-[#edf2ed] text-[#1b4332]' }}">
                                {{ $isQuestionMode ? 'Mode Bertanya & Konsultasi' : 'Mode Pengajuan Layanan' }}
                            </span>
                        </div>

                        {{-- Panel Khusus Tampilan Bertanya (Aktif saat memilih Pertanyaan / Konsultasi / Kendala) --}}
                        <div data-question-panel class="{{ $isQuestionMode ? '' : 'hidden' }} rounded-xl border border-[#1b4332]/25 bg-[#edf2ed]/60 p-4 space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-xs font-bold text-white">?</span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-[#10231b]">Tanyakan Langsung ke Petugas Diskominfo</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-[#3f5249]">
                                        Gunakan ruang ini untuk bertanya seputar persyaratan layanan, konsultasi teknis, atau kendala sistem. Lampiran dokumen bersifat opsional.
                                    </p>
                                </div>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-[#3f5249]">Pilih topik cepat (opsional):</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach ([
                                        ['label' => 'Tanya Syarat Layanan', 'title' => 'Pertanyaan persyaratan pengajuan layanan ', 'prompt' => 'Halo tim Diskominfo, kami ingin menanyakan syarat dan kelengkapan berkas untuk pengajuan layanan ini.'],
                                        ['label' => 'Konsultasi Domain / SSL', 'title' => 'Konsultasi teknis pengaturan domain dan SSL ', 'prompt' => 'Halo tim Diskominfo, mohon arahan teknis terkait konfigurasi DNS/subdomain/SSL pada sistem kami.'],
                                        ['label' => 'Kendala Aplikasi / Web', 'title' => 'Laporan kendala akses website atau aplikasi ', 'prompt' => 'Halo tim Diskominfo, saat ini layanan kami mengalami kendala akses/error dengan kronologi sebagai berikut: '],
                                        ['label' => 'Tanya Email / Operator', 'title' => 'Pertanyaan akun email @bogorkab.go.id atau operator ', 'prompt' => 'Halo tim Diskominfo, kami ingin menanyakan prosedur pengelolaan akun email kedinasan / operator website instansi kami.'],
                                    ] as $topic)
                                        <button type="button"
                                                data-question-template
                                                data-template-title="{{ $topic['title'] }}"
                                                data-template-body="{{ $topic['prompt'] }}"
                                                class="rounded-lg border border-[#cfd9d2] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#1b4332] transition hover:border-[#1b4332] hover:bg-[#1b4332] hover:text-white cursor-pointer">
                                            {{ $topic['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="title" class="block text-xs font-semibold text-slate-700">
                                <span data-title-label-text>{{ $isQuestionMode ? 'Judul Pertanyaan / Kendala' : 'Judul Pengajuan Layanan' }}</span>
                                <span class="text-red-600">*</span>
                            </label>
                            <input id="title" type="text" name="title" value="{{ old('title') }}" required maxlength="255"
                                placeholder="{{ $isQuestionMode ? 'Contoh: Bagaimana syarat dan prosedur pengajuan subdomain baru?' : 'Contoh: Pengajuan Domain baru simkes.dinkes.bogorkab.go.id' }}"
                                class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                        </div>

                        <div data-service-metadata-group class="grid grid-cols-1 gap-4 sm:grid-cols-3 {{ $isQuestionMode ? 'hidden' : '' }}">
                            <div>
                                <span class="block text-xs font-semibold text-slate-700">Dinas / OPD Pemohon <span class="text-red-600">*</span></span>
                                <div class="mt-1.5 flex min-h-[38px] items-center rounded-lg border border-[#cfd9d2] bg-[#f8faf8] px-3 py-2 text-sm font-semibold text-[#10231b]"
                                     aria-readonly="true"
                                     data-locked-department>
                                    <span class="truncate">{{ $user->department?->name ?? $user->name }}</span>
                                </div>
                            </div>

                            <div>
                                <label for="location_detail" class="block text-xs font-semibold text-slate-700">Target Domain / Sistem</label>
                                <input id="location_detail" type="text" name="location_detail" value="{{ old('location_detail') }}" @disabled($isQuestionMode)
                                    placeholder="mis. dinkes.pemda.go.id"
                                    class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                            </div>

                            <div>
                                <label for="urgency" class="block text-xs font-semibold text-slate-700">Tingkat Kebutuhan <span class="text-red-600">*</span></label>
                                <select id="urgency" name="urgency" @required(! $isQuestionMode) @disabled($isQuestionMode)
                                    class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] bg-white px-3 py-2 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">
                                    <option value="low" @selected(old('urgency') === 'low')>Normal</option>
                                    <option value="medium" @selected(old('urgency', 'medium') === 'medium')>Sedang</option>
                                    <option value="high" @selected(old('urgency') === 'high')>Prioritas</option>
                                    <option value="critical" @selected(old('urgency') === 'critical')>Mendesak</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-xs font-semibold text-slate-700">
                                <span data-description-label-text>{{ $isQuestionMode ? 'Pertanyaan ke Pegawai Diskominfo' : 'Penjelasan Detail' }}</span>
                                <span class="text-red-600">*</span>
                            </label>
                            <textarea id="description" name="description" rows="5" required
                                placeholder="{{ $isQuestionMode ? 'Tuliskan pertanyaan lengkap Anda kepada pegawai Diskominfo atau kronologi kendala yang dialami...' : 'Tuliskan penjelasan detail kebutuhan domain/hosting, spesifikasi layanan, atau target penggunaan aplikasi...' }}"
                                class="mt-1.5 block w-full rounded-lg border border-[#cfd9d2] px-3 py-2.5 text-sm shadow-2xs focus:border-[#1b4332] focus:outline-none focus:ring-2 focus:ring-[#1b4332]/15">{{ old('description') }}</textarea>
                        </div>

                        <div>
                            <label for="attachments" class="block text-xs font-semibold text-slate-700">
                                <span data-attachment-label-text>{{ $isQuestionMode ? '3. Lampiran Screenshot / Dokumen (Opsional saat Bertanya)' : '3. Dokumen Pendukung (Surat Permohonan / SK / Screenshot)' }}</span>
                                <span data-attachment-required-mark class="text-red-600 {{ $isQuestionMode ? 'hidden' : '' }}">*</span>
                            </label>
                            <div class="mt-1.5 rounded-xl border border-dashed border-[#cfd9d2] bg-[#f8faf8] p-4">
                                <input id="attachments" type="file" name="attachments[]" multiple @required(! $isQuestionMode)
                                    data-file-input data-file-preview="create-file-preview"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"
                                    class="block w-full text-xs text-[#3f5249] file:mr-3 file:rounded-lg file:border file:border-[#cfd9d2] file:bg-white file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-[#10231b] file:shadow-2xs hover:file:bg-slate-100 cursor-pointer">
                                <p data-attachment-help-text class="mt-2 text-[11px] text-[#3f5249]">
                                    {{ $isQuestionMode ? 'Opsional saat bertanya/konsultasi. Anda dapat melampirkan screenshot kendala atau dokumen pendukung (maks. 5 file, @ 5 MB).' : 'Wajib melampirkan minimal 1 dokumen. Maksimal 5 file (PDF, JPG, PNG, DOC, DOCX, XLS, XLSX), masing-masing maks. 5 MB.' }}
                                </p>
                                <div id="create-file-preview" class="mt-2.5 space-y-1.5"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                    <a href="{{ route('pegawai.dashboard') }}" class="rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-100">
                        Batal
                    </a>
                    <button type="submit" data-ticket-submit-btn class="rounded-lg bg-[#1b4332] px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#143325] cursor-pointer">
                        {{ $isQuestionMode ? 'Kirim Pertanyaan ke Diskominfo' : 'Kirim E-Tiket Permohonan' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Sticky Guidelines Sidebar -->
        <div class="space-y-5">
            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] border-t-[3px] border-t-[#1b4332] p-5">
                <h3 class="text-sm font-bold text-[#10231b]">Persyaratan Umum Domain</h3>
                <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-[#3f5249]">
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1b4332]"></span>
                        <span>Surat permohonan resmi yang ditandatangani Kepala Dinas/OPD (PDF/gambar).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1b4332]"></span>
                        <span>Nama domain atau subdomain usulan beserta penanggung jawab teknis instansi.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1b4332]"></span>
                        <span>Ingin menanyakan syarat atau biaya terlebih dahulu? Pilih jenis <strong>Pertanyaan / Konsultasi</strong>.</span>
                    </li>
                </ul>
                <a href="{{ route('pegawai.faq.index') }}" class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-[#1b4332] hover:underline">
                    Baca panduan lengkap &rarr;
                </a>
            </div>

            <div class="rounded-xl border border-[#d6ded7] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.04)] p-5">
                <h3 class="text-sm font-bold text-[#10231b]">Alur Setelah E-Tiket Dikirim</h3>
                <ol class="mt-3 space-y-2.5 text-xs text-[#3f5249]">
                    <li class="flex items-start gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-[10px] text-[#10231b]">1</span>
                        <span>Tim Diskominfo memverifikasi permohonan &amp; menunjuk petugas bidang terkait.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-[10px] text-[#10231b]">2</span>
                        <span>Anda dapat saling berbalas pertanyaan langsung di halaman detail e-tiket.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-[10px] text-[#10231b]">3</span>
                        <span>Setiap perubahan status tercatat otomatis hingga layanan dinyatakan selesai.</span>
                    </li>
                </ol>
            </div>
        </div>
    </div>
@endsection
