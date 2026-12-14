{{-- Modal Rincian Layanan --}}
<div id="modal-detail-layanan"
     data-modal="service"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-layanan-judul"
     aria-hidden="true"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0b2017]/75 p-3 backdrop-blur-xs sm:p-5">
    <div data-modal-backdrop class="fixed inset-0" aria-hidden="true"></div>
    <div data-modal-panel
         tabindex="-1"
         class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
        {{-- Kepala Dokumen Layanan --}}
        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-[#d6ded7] bg-[#f8faf8] px-4 py-3.5 sm:px-7 sm:py-5">
            <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                <img data-modal-service-icon
                     src="{{ asset('images/icons/layanan/domain-bogorkab.svg') }}"
                     alt=""
                     width="40"
                     height="40"
                     class="mt-0.5 h-10 w-10 shrink-0 select-none sm:h-11 sm:w-11">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span data-modal-service-kategori class="font-bold text-[#784f14]">
                            Layanan TALAS BOGOR
                        </span>
                        <span class="text-[#c5d1c8]" aria-hidden="true">&middot;</span>
                        <span data-modal-service-kode class="font-mono text-[11px] font-bold tabular-nums text-[#1b4332]">
                            SOP
                        </span>
                    </div>
                    <h2 id="modal-layanan-judul"
                        data-modal-service-nama
                        class="mt-1 font-display text-lg font-bold leading-snug tracking-tight text-[#10231b] sm:text-xl">
                        Rincian Layanan
                    </h2>
                </div>
            </div>

            <button type="button"
                    data-close-modal
                    aria-label="Tutup rincian layanan"
                    class="talas-transition inline-flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
            </button>
        </div>

        {{-- Isi Spesifikasi, Berkas, & Alur Prosedur --}}
        <div data-modal-scroll class="flex-1 space-y-5 overflow-y-auto px-4 py-4 sm:px-7 sm:py-5">
            <div data-modal-service-error
                 role="alert"
                 class="hidden rounded-xl border border-[#b45309]/40 bg-[#fffbeb] p-4 text-xs leading-relaxed text-[#78350f]"></div>

            <p data-modal-service-ringkasan class="text-sm leading-relaxed text-[#3f5249]"></p>

            <dl class="grid gap-3 rounded-xl border border-[#d6ded7] bg-[#f8faf8] p-4 text-xs sm:grid-cols-2 sm:gap-4">
                <div>
                    <dt class="font-bold tracking-wide text-[#3f5249] uppercase">Sasaran Pengguna</dt>
                    <dd data-modal-service-sasaran class="mt-1 text-sm font-semibold text-[#10231b]"></dd>
                </div>
                <div>
                    <dt class="font-bold tracking-wide text-[#3f5249] uppercase">Pelaksana Layanan</dt>
                    <dd data-modal-service-pelaksana class="mt-1 text-sm font-semibold text-[#10231b]"></dd>
                </div>
                <div class="border-t border-[#e5ebe6] pt-3">
                    <dt class="font-bold tracking-wide text-[#3f5249] uppercase">Rujukan Prosedur</dt>
                    <dd data-modal-service-sop class="mt-1 font-semibold text-[#1b4332]"></dd>
                </div>
                <div class="border-t border-[#e5ebe6] pt-3">
                    <dt class="font-bold tracking-wide text-[#3f5249] uppercase">Ringkasan Mutu Baku</dt>
                    <dd data-modal-service-mutu class="mt-1 font-semibold text-[#10231b]"></dd>
                </div>
            </dl>

            <section data-modal-sop-section aria-labelledby="modal-sop-docs-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="modal-sop-docs-heading" class="font-display text-sm font-bold text-[#10231b]">
                        Dokumen SOP Resmi (PDF)
                    </h3>
                    <span data-modal-sop-note class="hidden rounded border border-[#d6ded7] bg-[#f8faf8] px-2 py-0.5 text-[11px] font-semibold text-[#3f5249]"></span>
                </div>
                <div data-modal-service-sop-list class="mt-2.5 grid gap-2 sm:grid-cols-2"></div>
            </section>

            <section aria-labelledby="modal-kelengkapan-heading">
                <h3 id="modal-kelengkapan-heading" class="font-display text-sm font-bold text-[#10231b]">
                    Persyaratan &amp; Kelengkapan Berkas
                </h3>
                <ul data-modal-service-kelengkapan class="mt-2.5 space-y-2 text-sm text-[#3f5249]"></ul>
            </section>

            <section aria-labelledby="modal-alur-heading">
                <h3 id="modal-alur-heading" class="font-display text-sm font-bold text-[#10231b]">
                    Tahapan Prosedur &amp; Waktu Penyelesaian
                </h3>
                <p data-modal-service-alur-empty
                   class="mt-2.5 hidden rounded-lg border border-dashed border-[#d6ded7] bg-[#f8faf8] px-3.5 py-2.5 text-xs leading-relaxed text-[#3f5249]">
                    Tahapan prosedur belum dirinci pada ringkasan ini. Silakan unduh dokumen SOP resmi atau akses portal pengajuan.
                </p>
                <ol data-modal-service-alur class="mt-2.5 space-y-2 text-sm"></ol>
            </section>

            <div class="rounded-xl border border-[#d6ded7] bg-[#edf2ed]/50 p-4 text-xs leading-relaxed text-[#3f5249]">
                <p class="font-bold text-[#10231b]">Catatan Prosedur &amp; Dasar Hukum</p>
                <p data-modal-service-syarat class="mt-1"></p>
                <p data-modal-service-dasar class="mt-1.5 font-medium text-[#1b4332]"></p>
            </div>
        </div>

        {{-- Kaki Aksi: Arsip Fallback & Portal Pengajuan --}}
        <div class="flex shrink-0 flex-col gap-2 border-t border-[#d6ded7] bg-[#f8faf8] px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-4">
            <a data-modal-service-archive-fallback
               href="{{ $sopArchiveUrl ?? 'https://talas.bogorkab.go.id/index.php?pgtype=soplayanan' }}"
               target="_blank"
               rel="noopener noreferrer"
               class="talas-transition hidden min-h-[44px] items-center justify-center rounded-lg border border-[#d6ded7] bg-white px-3 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] sm:px-4">
                Arsip {{ $sopCount ?? 10 }} SOP
            </a>

            <div class="flex items-center gap-2 sm:ml-auto">
                <button type="button"
                        data-close-modal
                        class="talas-transition inline-flex min-h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[#d6ded7] bg-white px-4 text-xs font-semibold text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
                    Tutup
                </button>
                <a href="{{ $meta['login_url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="talas-transition inline-flex min-h-[44px] flex-1 items-center justify-center whitespace-nowrap rounded-lg bg-[#1b4332] px-4 text-xs font-semibold text-white hover:bg-[#143325] sm:flex-none sm:w-auto">
                    Ajukan via Login Portal
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Modal Panduan Akses & Login Portal Operator / Admin --}}
@php
    $loginOptionsData = $portalLoginOptions ?? config('talas_login', []);
    $portalLoginErrors = $errors->getBag('portalLogin');
    $shouldAutoOpenPortal = (bool) session('portal_open', false) || $portalLoginErrors->any() || session()->has('portal_status');
    $initialPortalRole = (string) old('role', session('portal_role', 'skpd'));
    if (! array_key_exists($initialPortalRole, $loginOptionsData)) {
        $initialPortalRole = 'skpd';
    }
    $initialRoleConfig = $loginOptionsData[$initialPortalRole] ?? ['placeholder' => '--- PILIH ---', 'options' => []];
    $initialSelectedInstansi = (string) old('instansi', '');
    $initialSelectedMatch = collect($initialRoleConfig['options'] ?? [])->firstWhere('value', $initialSelectedInstansi);
    $initialPlaceholderLabel = match ($initialPortalRole) {
        'skpd' => 'Pilih SKPD / Perangkat Daerah...',
        'kec' => 'Pilih Wilayah Kecamatan...',
        'desa' => 'Pilih Pemerintah Desa...',
        'admin' => 'Pilih Bidang Pengelola...',
        default => 'Pilih Instansi...',
    };
    $initialSelectedLabel = is_array($initialSelectedMatch)
        ? (string) ($initialSelectedMatch['label'] ?? $initialPlaceholderLabel)
        : $initialPlaceholderLabel;
@endphp
<div id="modal-akses-portal"
     data-modal="portal"
     data-portal-auto-open="{{ $shouldAutoOpenPortal ? 'true' : 'false' }}"
     data-portal-initial-role="{{ $initialPortalRole }}"
     data-portal-initial-instansi="{{ $initialSelectedInstansi }}"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-portal-judul"
     aria-describedby="modal-portal-deskripsi"
     aria-hidden="true"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#081710]/80 p-3 backdrop-blur-xs sm:p-5">
    <div data-modal-backdrop class="fixed inset-0" aria-hidden="true"></div>
    <div data-modal-panel
         tabindex="-1"
         class="relative z-10 flex max-h-[92dvh] w-full max-w-4xl flex-col overflow-hidden rounded-lg border border-[#d6ded7] border-t-4 border-t-[#1b4332] bg-white shadow-[0_28px_70px_-28px_rgba(0,0,0,0.5)]">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-[#d6ded7] bg-[#f8faf8] px-4 py-3 sm:px-7 sm:py-3.5">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/logo-pemkab-bogor.png') }}"
                     alt=""
                     width="40"
                     height="46"
                     class="h-9 w-auto shrink-0 object-contain sm:h-10">
                <div class="min-w-0">
                    <p class="font-display text-base font-bold leading-tight tracking-tight text-[#10231b] sm:text-lg">TALAS BOGOR</p>
                    <p class="mt-0.5 text-xs leading-snug text-[#3f5249]">Portal Layanan dan Tiket, Diskominfo Kabupaten Bogor</p>
                </div>
            </div>

            <button type="button"
                    data-close-modal
                    aria-label="Tutup panduan masuk portal"
                    class="talas-transition inline-flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-md border border-[#d6ded7] bg-white text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
            </button>
        </div>

        <div data-modal-scroll class="flex-1 overflow-y-auto overscroll-contain px-4 py-4 sm:px-7 sm:py-5">
            <div>
                <h2 id="modal-portal-judul" class="font-display text-xl font-bold tracking-tight text-[#10231b] sm:text-2xl">
                    Masuk portal operator
                </h2>
                <p id="modal-portal-deskripsi" class="mt-1 max-w-2xl text-sm leading-relaxed text-[#3f5249]">
                    Pilih peran dan instansi Anda untuk masuk ke portal atau memeriksa cakupan layanan resmi.
                </p>
            </div>

            <div data-glide-portal-roles
                 class="relative mt-4 grid grid-cols-2 overflow-hidden rounded-lg border border-[#d6ded7] bg-white sm:grid-cols-4"
                 role="tablist"
                 aria-label="Pilih peran operator portal">
                @foreach ($portalRoles as $role)
                    @php
                        $roleKey = $role['key'] ?? 'role-' . $loop->index;
                        $isSelectedRole = $roleKey === $initialPortalRole;
                        $cellBorder = ($loop->odd ? 'border-r border-[#e5ebe6] ' : 'sm:border-r sm:border-[#e5ebe6] ')
                            . ($loop->index < 2 ? 'border-b border-[#e5ebe6] sm:border-b-0 ' : '')
                            . ($loop->last ? 'sm:border-r-0 ' : '');
                    @endphp
                    <button type="button"
                            id="portal-tab-{{ $roleKey }}"
                            role="tab"
                            aria-selected="{{ $isSelectedRole ? 'true' : 'false' }}"
                            aria-controls="portal-panel-{{ $roleKey }}"
                            tabindex="{{ $isSelectedRole ? '0' : '-1' }}"
                            data-portal-role="{{ $roleKey }}"
                            class="talas-transition {{ $cellBorder }}relative z-10 flex min-h-[48px] w-full cursor-pointer items-center gap-2 px-3 py-2.5 text-left text-xs font-bold sm:px-3.5 sm:text-sm {{ $isSelectedRole ? 'bg-[#edf2ed] text-[#10231b] shadow-[inset_3px_0_0_#784f14]' : 'bg-white text-[#3f5249] hover:bg-[#f6f5f0]/70 hover:text-[#10231b]' }}">
                        <i data-lucide="{{ $role['ikon'] ?? 'users' }}" class="h-4 w-4 shrink-0 text-[#784f14] sm:h-[18px] sm:w-[18px]" aria-hidden="true"></i>
                        <span class="truncate">{{ $role['tab_label'] ?? $role['peran'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Kolom Kiri: Cakupan Layanan Peran --}}
                <div class="relative lg:col-span-6" data-portal-role-stage>
                    @foreach ($portalRoles as $role)
                        @php
                            $roleKey = $role['key'] ?? 'role-' . $loop->index;
                            $isSelectedRole = $roleKey === $initialPortalRole;
                        @endphp
                        <section id="portal-panel-{{ $roleKey }}"
                                 role="tabpanel"
                                 aria-labelledby="portal-tab-{{ $roleKey }}"
                                 tabindex="0"
                                 data-portal-role-panel="{{ $roleKey }}"
                                 {{ $isSelectedRole ? '' : 'hidden' }}>
                            <h3 class="font-display text-lg font-bold tracking-tight text-[#10231b] sm:text-xl">
                                Layanan untuk {{ $role['tab_label'] ?? $role['peran'] }}
                            </h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#3f5249]">{{ $role['pengguna'] ?? $role['keterangan'] }}</p>

                            @if (! empty($role['unit_bidang']))
                                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-bold text-[#784f14]">Unit pengelola:</span>
                                    @foreach ($role['unit_bidang'] as $unit)
                                        <span class="rounded border border-[#d6ded7] bg-[#f6f5f0] px-2.5 py-0.5 text-xs font-semibold text-[#10231b]">{{ $unit }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <h4 class="mt-4 text-xs font-bold text-[#784f14]">Cakupan layanan</h4>
                            <ul class="mt-2 grid gap-x-4 gap-y-2 sm:grid-cols-2 lg:grid-cols-1">
                                @foreach ($role['layanan'] ?? [] as $layanan)
                                    <li class="flex gap-2.5 text-sm leading-snug text-[#10231b]">
                                        <span class="mt-[0.55rem] h-1 w-1 shrink-0 bg-[#784f14]" aria-hidden="true"></span>
                                        <span>{{ $layanan }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <p class="mt-4 border-t border-[#d6ded7] pt-3 text-xs leading-relaxed text-[#3f5249]">
                                <strong class="font-bold text-[#10231b]">Rujukan:</strong> {{ $role['rujukan'] ?? '' }}
                            </p>

                            @if (! empty($role['alt_login_url']))
                                <p class="mt-1.5 text-xs">
                                    <a href="{{ $role['alt_login_url'] }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center font-semibold text-[#1b4332] hover:underline">
                                        {{ $role['alt_login_label'] ?? 'Login Admin' }}
                                    </a>
                                </p>
                            @endif
                        </section>
                    @endforeach
                </div>

                {{-- Kolom Kanan: Form Autentikasi Portal (SKPD / KEC / DESA / ADMIN + Password + Captcha) --}}
                <div class="rounded-xl border border-[#d6ded7] bg-[#f8faf8] p-4 sm:p-5 lg:col-span-6">
                    <div class="border-b border-[#e5ebe6] pb-3">
                        <p class="text-[11px] font-bold tracking-wide text-[#784f14] uppercase">Autentikasi Akun</p>
                        <h3 data-portal-form-heading class="font-display text-base font-bold text-[#10231b]">
                            Login Portal
                        </h3>
                    </div>

                    @if (session('portal_status'))
                        <div data-portal-status-banner role="status" class="mt-3 rounded-lg border border-[#1b4332]/30 bg-[#edf2ed] px-3.5 py-2.5 text-xs font-medium text-[#10231b] transition-opacity duration-300">
                            {{ session('portal_status') }}
                        </div>
                    @endif

                    @if ($portalLoginErrors->any())
                        <div data-portal-error-box role="alert" class="mt-3 rounded-lg border border-[#b45309]/40 bg-[#fffbeb] px-3.5 py-2.5 text-xs leading-relaxed text-[#78350f]">
                            {{ $portalLoginErrors->first() }}
                        </div>
                    @else
                        <div data-portal-error-box role="alert" class="mt-3 hidden rounded-lg border border-[#b45309]/40 bg-[#fffbeb] px-3.5 py-2.5 text-xs leading-relaxed text-[#78350f]"></div>
                    @endif

                    <form action="{{ route('portal.login') }}"
                          method="POST"
                          data-portal-login-form
                          class="mt-3.5 space-y-3.5">
                        @csrf
                        <input type="hidden" name="role" value="{{ $initialPortalRole }}" data-portal-login-role-input>

                        <div>
                            <label for="portal-login-instansi-trigger"
                                   data-portal-instansi-label
                                   class="block text-xs font-semibold text-[#10231b]">
                                Instansi / Unit Pengelola
                            </label>

                            <div class="relative mt-1.5" data-portal-combobox data-open="false">
                                <select id="portal-login-instansi"
                                        name="instansi"
                                        data-portal-instansi-select
                                        tabindex="-1"
                                        aria-hidden="true"
                                        class="sr-only">
                                    <option value="0">{{ $initialRoleConfig['placeholder'] ?? '--- PILIH ---' }}</option>
                                    @foreach ($initialRoleConfig['options'] ?? [] as $option)
                                        <option value="{{ $option['value'] }}" {{ $initialSelectedInstansi === $option['value'] ? 'selected' : '' }}>
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                </select>

                                <div class="group flex min-h-[46px] w-full items-center rounded-xl border border-[#c5d2ca] bg-white shadow-[0_1px_2px_rgba(16,35,27,0.05)] transition-all duration-150 hover:border-[#1b4332]/65 hover:bg-[#fcfdfc] focus-within:border-[#1b4332] focus-within:ring-2 focus-within:ring-[#1b4332]/15"
                                     data-portal-combobox-control>
                                    <button type="button"
                                            id="portal-login-instansi-trigger"
                                            data-portal-combobox-trigger
                                            aria-haspopup="listbox"
                                            aria-expanded="false"
                                            aria-controls="portal-login-instansi-listbox"
                                            class="flex min-h-[44px] min-w-0 flex-1 cursor-pointer items-center justify-between gap-2.5 px-2.5 py-2 text-left focus:outline-none">
                                        <span class="flex min-w-0 flex-1 items-center gap-2.5">
                                            <span data-portal-combobox-icon
                                                  class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition-colors {{ is_array($initialSelectedMatch) ? 'bg-[#1b4332] text-white' : 'bg-[#edf2ed] text-[#1b4332]' }}">
                                                @foreach (['skpd' => 'landmark', 'kec' => 'building', 'desa' => 'house', 'admin' => 'users'] as $iconRoleKey => $iconName)
                                                    <i data-lucide="{{ $iconName }}"
                                                       data-portal-combobox-role-icon="{{ $iconRoleKey }}"
                                                       class="{{ $initialPortalRole === $iconRoleKey ? '' : 'hidden ' }}h-3.5 w-3.5 shrink-0"
                                                       aria-hidden="true"></i>
                                                @endforeach
                                            </span>
                                            <span data-portal-combobox-label
                                                  class="truncate text-sm {{ is_array($initialSelectedMatch) ? 'font-semibold text-[#10231b]' : 'font-medium text-[#55685e]' }}">
                                                {{ $initialSelectedLabel }}
                                            </span>
                                        </span>
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#f3f6f4] text-[#3f5249] transition-colors group-hover:bg-[#edf2ed] group-hover:text-[#1b4332]">
                                            <i data-lucide="chevron-down" data-portal-combobox-chevron class="h-4 w-4 shrink-0 transition-transform duration-150" aria-hidden="true"></i>
                                        </span>
                                    </button>

                                    <button type="button"
                                            data-portal-combobox-clear
                                            aria-label="Hapus pilihan instansi"
                                            class="{{ is_array($initialSelectedMatch) ? 'inline-flex' : 'hidden' }} mr-2 h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[#3f5249] transition-colors hover:bg-[#edf2ed] hover:text-[#10231b]">
                                        <i data-lucide="x" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div data-portal-combobox-panel
                                     class="absolute right-0 left-0 z-30 mt-2 hidden overflow-hidden rounded-xl border border-[#b9c8be] bg-white shadow-[0_20px_42px_-14px_rgba(16,35,27,0.3)]">
                                    <div class="border-b border-[#e5ebe6] bg-[#f6f8f6] p-2.5">
                                        <div class="relative">
                                            <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-[#3f5249]" aria-hidden="true"></i>
                                            <input type="search"
                                                   id="portal-login-filter"
                                                   data-portal-instansi-filter
                                                   placeholder="Ketik nama instansi atau desa..."
                                                   autocomplete="off"
                                                   aria-label="Cari nama instansi atau desa"
                                                   class="min-h-[38px] w-full rounded-lg border border-[#cfd9d2] bg-white pr-3 pl-9 text-xs text-[#10231b] placeholder:text-[#6b7d73] focus:border-[#1b4332] focus:outline-none">
                                        </div>
                                    </div>
                                    <ul id="portal-login-instansi-listbox"
                                        role="listbox"
                                        data-portal-combobox-list
                                        class="max-h-56 space-y-0.5 overflow-y-auto overscroll-contain p-1.5 text-sm"></ul>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="portal-login-password" class="block text-xs font-semibold text-[#10231b]">
                                Password
                            </label>
                            <div class="relative mt-1.5">
                                <input type="password"
                                       id="portal-login-password"
                                       name="password"
                                       data-portal-password-input
                                       placeholder="Password"
                                       autocomplete="current-password"
                                       required
                                       class="min-h-[44px] w-full rounded-lg border border-[#cfd9d2] bg-white pr-11 pl-3 text-sm text-[#10231b] placeholder:text-[#6b7d73] focus:border-[#1b4332] focus:outline-2 focus:outline-offset-0 focus:outline-[#1b4332]">
                                <button type="button"
                                        data-portal-password-toggle
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        aria-pressed="false"
                                        class="talas-transition absolute top-1/2 right-1 inline-flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b]">
                                    <i data-lucide="eye" data-eye-show class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <i data-lucide="eye-off" data-eye-hide class="hidden h-4 w-4 shrink-0" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="portal-login-captcha" class="block text-xs font-semibold text-[#10231b]">
                                Captcha
                            </label>
                            <input type="text"
                                   id="portal-login-captcha"
                                   name="captcha"
                                   data-portal-captcha-input
                                   placeholder="Captcha"
                                   inputmode="numeric"
                                   maxlength="6"
                                   autocomplete="off"
                                   required
                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border border-[#cfd9d2] bg-white px-3 text-sm text-[#10231b] placeholder:text-[#6b7d73] focus:border-[#1b4332] focus:outline-2 focus:outline-offset-0 focus:outline-[#1b4332]">

                            <div class="mt-2.5 flex flex-wrap items-center gap-3">
                                <span class="text-xs font-semibold text-[#3f5249]">Captcha</span>
                                <img src="{{ route('portal.captcha') }}"
                                     data-portal-captcha-img
                                     data-captcha-src="{{ route('portal.captcha') }}"
                                     alt="Kode Captcha"
                                     width="112"
                                     height="38"
                                     class="h-[38px] w-[112px] shrink-0 rounded border border-[#cfd9d2] bg-[#0f4c9a] object-cover select-none">
                                <button type="button"
                                        data-portal-captcha-reload
                                        class="talas-transition inline-flex min-h-[38px] cursor-pointer items-center gap-1.5 rounded-md border border-[#d6ded7] bg-white px-3 text-xs font-semibold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#edf2ed]">
                                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                                    <span>Reload</span>
                                </button>
                            </div>
                        </div>

                        <button type="submit"
                                class="talas-transition inline-flex min-h-[46px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg border-b-2 border-[#0b2017] bg-[#1b4332] px-5 text-sm font-bold text-white hover:bg-[#143325] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b4332] active:translate-y-px">
                            <i data-lucide="log-in" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span>Login</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="mt-4 flex gap-2.5 border-t border-[#d6ded7] pt-3.5 sm:mt-5 sm:pt-4">
                <i data-lucide="lock" class="mt-0.5 h-4 w-4 shrink-0 text-[#926018]" aria-hidden="true"></i>
                <p class="text-xs leading-relaxed text-[#3f5249] sm:text-[13px]">
                    <strong class="font-bold text-[#10231b]">Portal Resmi TALAS BOGOR.</strong>
                    Anda juga dapat mengakses laman autentikasi produksi di
                    <a href="{{ $meta['login_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1b4332] underline hover:text-[#10231b]">talas.bogorkab.go.id</a>.
                </p>
            </div>
        </div>

        <div class="grid shrink-0 grid-cols-2 gap-2 border-t border-[#d6ded7] bg-[#f8faf8] px-4 py-3 sm:flex sm:flex-row sm:items-center sm:justify-end sm:px-7 sm:py-3.5">
            <button type="button"
                    data-close-modal
                    class="talas-transition inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-md border border-[#d6ded7] bg-white px-4 text-sm font-semibold text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b] sm:border-transparent sm:bg-transparent sm:px-5 sm:hover:border-transparent sm:hover:bg-[#edf2ed]">
                Tutup
            </button>
            <a href="{{ $meta['admin_login_url'] }}"
               target="_blank"
               rel="noopener noreferrer"
               class="talas-transition inline-flex min-h-[44px] items-center justify-center gap-2 rounded-md border border-[#d6ded7] bg-white px-4 text-sm font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#f6f5f0]">
                <i data-lucide="shield" class="h-4 w-4 shrink-0 text-[#926018]" aria-hidden="true"></i>
                <span>Login Admin Resmi</span>
            </a>
            <a href="{{ $meta['login_url'] }}"
               target="_blank"
               rel="noopener noreferrer"
               class="talas-transition col-span-2 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-md border border-[#1b4332]/30 bg-[#edf2ed] px-5 text-sm font-bold text-[#1b4332] hover:border-[#1b4332] hover:bg-[#e1ebe2]">
                <i data-lucide="globe" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Buka Portal Resmi TALAS</span>
            </a>
        </div>
    </div>
</div>
<script id="talas-login-options-json" type="application/json">@json($loginOptionsData)</script>

{{-- Modal Rincian Aspek & Indikator per Domain SPBE --}}
@php
    $spbeModalDomains = $spbe['domain_detail'] ?? config('talas.spbe.domain_detail', []);
    $spbeModalYear = $spbe['tahun'] ?? config('talas.spbe.tahun', '2025');
@endphp
@if (! empty($spbeModalDomains))
    <div id="modal-detail-domain-spbe"
         data-modal="spbe-domain"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-spbe-domain-judul"
         aria-hidden="true"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0b2017]/75 p-3 backdrop-blur-xs sm:p-5">
        <div data-modal-backdrop class="fixed inset-0" aria-hidden="true"></div>
        <div data-modal-panel
             tabindex="-1"
             class="relative z-10 flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] bg-white shadow-2xl">
            {{-- Kepala Modal Domain SPBE --}}
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-[#d6ded7] bg-[#f8faf8] px-4 py-3.5 sm:px-7 sm:py-5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span data-modal-spbe-kode class="font-bold text-[#784f14]">Domain 1</span>
                        <span class="text-[#c5d1c8]" aria-hidden="true">&middot;</span>
                        <span data-modal-spbe-bobot class="font-semibold tabular-nums text-[#1b4332]">Bobot 13%</span>
                        <span data-modal-spbe-cakupan-sep class="text-[#c5d1c8]" aria-hidden="true">&middot;</span>
                        <span data-modal-spbe-cakupan class="font-medium tabular-nums text-[#3f5249]">10 Indikator (#1 - #10)</span>
                    </div>
                    <h2 id="modal-spbe-domain-judul"
                        data-modal-spbe-nama
                        class="mt-1 font-display text-lg font-bold leading-snug tracking-tight text-[#10231b] sm:text-xl">
                        Kebijakan Internal
                    </h2>
                </div>

                <div class="flex shrink-0 items-center gap-3 sm:gap-4">
                    <div class="hidden text-right tabular-nums sm:block">
                        <span class="block text-[11px] font-semibold text-[#3f5249]">Nilai Domain {{ $spbeModalYear }}</span>
                        <div class="mt-0.5 flex items-baseline justify-end gap-2">
                            <span data-modal-spbe-nilai class="font-display text-xl font-bold leading-none text-[#10231b]">4,80</span>
                            <span data-modal-spbe-selisih class="text-xs font-semibold text-[#166534]">+0,80</span>
                        </div>
                    </div>

                    <button type="button"
                            data-close-modal
                            aria-label="Tutup rincian domain SPBE"
                            class="talas-transition inline-flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-[#3f5249] hover:border-[#1b4332] hover:text-[#10231b]">
                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Isi Tabel Aspek & Indikator per Domain --}}
            <div data-modal-scroll class="flex-1 overflow-y-auto px-4 py-4 sm:px-7 sm:py-5">
                @foreach ($spbeModalDomains as $domainId => $domainDetail)
                    <div data-spbe-domain-panel="{{ $domainId }}" class="{{ $loop->first ? '' : 'hidden' }} space-y-6">
                        @foreach ($domainDetail['aspek'] ?? [] as $aspekGroup)
                            <section class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#e5ebe6] bg-[#f4f6f4] px-4 py-2.5">
                                    <h3 class="text-xs font-bold tracking-wide text-[#10231b] uppercase sm:mx-auto sm:pl-16">
                                        {{ $aspekGroup['judul'] }}
                                    </h3>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-[#10231b]">
                                        Nilai: <strong class="font-bold">{{ $aspekGroup['nilai'] }}</strong>
                                    </span>
                                </div>

                                <div class="overflow-x-auto rounded-lg border border-[#e5ebe6] bg-white">
                                    <table class="min-w-[680px] w-full divide-y divide-[#e5ebe6] text-xs">
                                        <thead class="bg-[#fafaf7] text-[11px] font-semibold tracking-wide text-[#3f5249] uppercase">
                                            <tr>
                                                <th scope="col" class="w-24 px-3 py-2.5 text-center whitespace-nowrap">Indikator</th>
                                                <th scope="col" class="px-3.5 py-2.5 text-left">Uraian</th>
                                                <th scope="col" class="w-44 px-3 py-2.5 text-center">Koord.</th>
                                                <th scope="col" class="w-44 px-3 py-2.5 text-center">Kolab.</th>
                                                <th scope="col" class="w-16 px-2.5 py-2.5 text-center leading-tight whitespace-nowrap text-[#10231b]">
                                                    <span class="block font-bold">[ L ]</span>
                                                    <span class="block font-bold">{{ $spbeModalYear }}</span>
                                                </th>
                                                <th scope="col" class="w-16 px-2.5 py-2.5 text-center leading-tight whitespace-nowrap text-[#3f5249]">
                                                    <span class="block font-normal">[ L ]</span>
                                                    <span class="block font-normal">2024</span>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#eef2ef] text-[#10231b]">
                                            @foreach ($aspekGroup['indikator'] ?? [] as $ind)
                                                <tr class="hover:bg-[#fafaf7]">
                                                    <td class="px-3 py-3 text-center font-mono font-semibold tabular-nums whitespace-nowrap text-[#3f5249]">
                                                        #{{ $ind['no'] }}
                                                    </td>
                                                    <td class="px-3.5 py-3 leading-relaxed text-[#10231b]">
                                                        {{ $ind['uraian'] }}
                                                    </td>
                                                    <td class="px-3 py-3 text-center leading-snug text-[#3f5249]">
                                                        {{ $ind['koord'] }}
                                                    </td>
                                                    <td class="px-3 py-3 text-center leading-snug text-[#3f5249]">
                                                        {{ $ind['kolab'] }}
                                                    </td>
                                                    <td class="bg-[#f6f5f0]/45 px-2.5 py-3 text-center font-display text-sm font-bold tabular-nums text-[#10231b]">
                                                        {{ $ind['l_2025'] }}
                                                    </td>
                                                    <td class="px-2.5 py-3 text-center tabular-nums text-[#3f5249]">
                                                        {{ $ind['l_2024'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Kaki Modal Domain SPBE --}}
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#d6ded7] bg-[#f8faf8] px-4 py-3 sm:px-7 sm:py-3.5">
                <span class="text-xs text-[#3f5249]">
                    <strong class="font-semibold text-[#10231b]">[ L ]</strong> = Level tingkat kematangan indikator SPBE (skala 1 s.d. 5)
                </span>
                <div class="flex w-full items-center justify-end sm:w-auto">
                    <button type="button"
                            data-close-modal
                            class="talas-transition inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-lg bg-[#1b4332] px-5 text-xs font-semibold text-white hover:bg-[#143325]">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Modal Pop-up Pratinjau PDF SOP (Tampilan Native Browser PDF Viewer) --}}
<div id="modal-preview-pdf"
     data-modal="pdf-preview"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-pdf-judul"
     aria-hidden="true"
     class="fixed inset-0 z-[60] hidden items-center justify-center bg-[#0b2017]/80 p-2 backdrop-blur-xs sm:p-5">
    <div data-modal-backdrop class="fixed inset-0" aria-hidden="true"></div>
    <div data-modal-panel
         tabindex="-1"
         class="relative z-10 flex h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl border border-white/15 bg-[#323639] shadow-2xl">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-black/30 bg-[#323639] px-4 py-2 text-white">
            <p id="modal-pdf-judul"
               data-pdf-preview-title
               class="truncate text-xs font-medium text-[#e8eaed] sm:text-sm">
                Pratinjau Dokumen PDF
            </p>
            <button type="button"
                    data-close-modal
                    aria-label="Tutup pratinjau dokumen PDF"
                    class="talas-transition inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-[#e8eaed] hover:bg-white/15 hover:text-white">
                <i data-lucide="x" class="h-4.5 w-4.5 shrink-0" aria-hidden="true"></i>
            </button>
        </div>
        <iframe data-pdf-preview-frame
                title="Pratinjau Dokumen SOP PDF"
                class="h-full w-full flex-1 border-0 bg-[#525659]"></iframe>
    </div>
</div>
