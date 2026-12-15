@php
    $applicationBaseUrl = rtrim(request()->getBaseUrl(), '/');
    $tautanResmi = [
        ['label' => 'Portal Login Operator', 'url' => $meta['login_url']],
        ['label' => 'Login Admin Diskominfo', 'url' => $meta['admin_login_url']],
        ['label' => 'Dashboard Layanan', 'url' => $applicationBaseUrl.route('dashboardlayanan.index', [], false)],
        ['label' => 'Dashboard SKM', 'url' => route('skm.index')],
        ['label' => 'Buletin Chikiber', 'url' => $applicationBaseUrl.route('chikiber.index', [], false)],
    ];
@endphp

<footer id="kontak" class="overflow-hidden border-t border-[#d49b35]/35 bg-[#10231b] text-[#e8efe9]">
    <div data-scroll-section data-scroll-fade-only class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-14">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
            {{-- Kolom 1: Identitas Resmi & Kontak Diskominfo Kabupaten Bogor --}}
            <div class="min-w-0 lg:col-span-7">
                <a href="#konten-utama" class="inline-flex min-h-[44px] items-center gap-3 focus-visible:outline-[#e7c172]">
                    <img src="{{ asset('images/logo-diskominfo-bogorkab.png') }}"
                         alt="Logo Diskominfo Kabupaten Bogor"
                         width="168"
                         height="42"
                         class="h-9 sm:h-10 w-auto object-contain drop-shadow-sm">
                </a>

                <p class="font-display mt-4 text-base font-bold text-white">
                    Talas Bogor &middot; {{ $meta['kepanjangan'] }}
                </p>

                <p class="mt-2 max-w-lg text-sm leading-relaxed text-[#c7d7cd]">
                    Pengelola layanan domain, hosting, email kedinasan, dan pengamanan aplikasi Pemerintah Kabupaten Bogor.
                </p>

                <dl class="mt-5 space-y-2.5 text-xs text-[#c7d7cd]">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="map-pin" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div>
                            <dt class="inline font-semibold text-white">Alamat Kantor:</dt>
                            <dd class="inline">{{ $meta['kontak']['alamat'] }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="phone" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div>
                            <dt class="inline font-semibold text-white">Telepon:</dt>
                            <dd class="inline">
                                <a href="tel:{{ preg_replace('/\D+/', '', $meta['kontak']['telepon']) }}" class="-my-2.5 inline-flex min-h-[44px] items-center rounded-xs py-2.5 underline decoration-white/30 hover:text-white focus-visible:outline-[#e7c172]">{{ $meta['kontak']['telepon'] }}</a>
                            </dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="mail" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div>
                            <dt class="inline font-semibold text-white">Email Resmi:</dt>
                            <dd class="inline">
                                <a href="mailto:{{ $meta['kontak']['email'] }}" class="-my-2.5 inline-flex min-h-[44px] items-center rounded-xs py-2.5 underline decoration-white/30 hover:text-white focus-visible:outline-[#e7c172]">{{ $meta['kontak']['email'] }}</a>
                            </dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="clock" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div>
                            <dt class="inline font-semibold text-white">Jam Layanan:</dt>
                            <dd class="inline">{{ $meta['kontak']['jam_layanan'] }}</dd>
                        </div>
                    </div>
                </dl>
            </div>

            {{-- Kolom 2: Ekosistem & Tautan Resmi TALAS --}}
            <div class="min-w-0 lg:col-span-5">
                <h2 class="font-display text-sm font-bold tracking-[0.01em] text-white">
                    Ekosistem Sistem Resmi
                </h2>
                <ul class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-1">
                    @foreach ($tautanResmi as $tautan)
                        @php
                            $isExternalLink = str_starts_with((string) $tautan['url'], 'http://') || str_starts_with((string) $tautan['url'], 'https://');
                        @endphp
                        <li>
                            <a href="{{ $tautan['url'] }}"
                               @if ($isExternalLink) target="_blank" rel="noopener noreferrer" @endif
                               class="talas-transition flex min-h-[44px] items-center rounded-lg border border-white/10 bg-white/5 px-3.5 py-2.5 text-xs font-medium text-[#c7d7cd] hover:border-white/25 hover:bg-white/10 hover:text-white focus-visible:outline-[#e7c172]">
                                <span>{{ $tautan['label'] }}</span>
                                @if ($isExternalLink)
                                    <span class="sr-only"> (buka di tab baru)</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-2 border-t border-white/15 pt-6 text-xs text-[#c7d7cd] sm:flex-row sm:items-center sm:justify-between">
            <p>{{ $meta['instansi'] }} &copy; {{ $meta['hak_cipta'] }}</p>
        </div>
    </div>
</footer>
