<footer id="kontak" class="overflow-hidden border-t border-[#d49b35]/35 bg-[#10231b] text-[#e8efe9]">
    <div data-scroll-section data-scroll-fade-only class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start lg:gap-12">
            {{-- Kolom 1: Identitas Resmi Diskominfo Kabupaten Bogor --}}
            <div class="min-w-0 lg:col-span-6">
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

                <p class="mt-2 max-w-xl text-sm leading-relaxed text-[#c7d7cd]">
                    Pengelola layanan domain, hosting, email kedinasan, dan pengamanan aplikasi Pemerintah Kabupaten Bogor.
                </p>
            </div>

            {{-- Kolom 2: Informasi Kontak Resmi --}}
            <div class="min-w-0 lg:col-span-6">
                <h2 class="font-display text-sm font-bold tracking-[0.01em] text-white">
                    Informasi Kontak
                </h2>

                <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-4 text-xs text-[#c7d7cd] sm:grid-cols-2">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <dt class="font-semibold text-white">Alamat Kantor</dt>
                            <dd class="mt-0.5 leading-relaxed">{{ $meta['kontak']['alamat'] }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="phone" class="mt-0.5 h-4 w-4 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <dt class="font-semibold text-white">Telepon</dt>
                            <dd class="mt-0.5">
                                <a href="tel:{{ preg_replace('/\D+/', '', $meta['kontak']['telepon']) }}" class="inline-flex items-center rounded-xs underline decoration-white/30 hover:text-white focus-visible:outline-[#e7c172]">{{ $meta['kontak']['telepon'] }}</a>
                            </dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <dt class="font-semibold text-white">Email Resmi</dt>
                            <dd class="mt-0.5 break-all">
                                <a href="mailto:{{ $meta['kontak']['email'] }}" class="inline-flex items-center rounded-xs underline decoration-white/30 hover:text-white focus-visible:outline-[#e7c172]">{{ $meta['kontak']['email'] }}</a>
                            </dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-[#e7c172]" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <dt class="font-semibold text-white">Jam Layanan</dt>
                            <dd class="mt-0.5 leading-relaxed">{{ $meta['kontak']['jam_layanan'] }}</dd>
                        </div>
                    </div>
                </dl>
            </div>
        </div>

        <div class="mt-8 flex flex-col gap-2 border-t border-white/15 pt-5 text-xs text-[#c7d7cd] sm:flex-row sm:items-center sm:justify-between">
            <p>{{ $meta['instansi'] }} &copy; {{ $meta['hak_cipta'] }}</p>
        </div>
    </div>
</footer>
