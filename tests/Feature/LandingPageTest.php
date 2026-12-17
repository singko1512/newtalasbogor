<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_renders_verified_talas_sections_and_excludes_out_of_scope_content(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('TALAS BOGOR');
        $response->assertSee('Portal Layanan &amp; Aplikasi Digital', false);
        $response->assertSee('Dinas Komunikasi dan Informatika Kabupaten Bogor');
        $response->assertSee('Pusat layanan domain, hosting, email dinas, audit keamanan aplikasi, serta tiket penanganan gangguan resmi Pemerintah Kabupaten Bogor.');
        $response->assertDontSee('Selamat Datang di Portal TALAS BOGOR');
        $response->assertSee('Rekapitulasi Layanan Kabupaten Bogor');
        $response->assertSee('Layanan digital terdata');
        $response->assertSee('bg-[#d49b35]');
        $response->assertSee('images/logo-pemkab-bogor.png');
        $response->assertSee('images/logo-diskominfo-bogorkab.png');
        $response->assertSee('images/hero-bogor.webp');
        $response->assertSee('Semua Layanan');
        $response->assertSee('Menampilkan 10 layanan utama portal');
        $response->assertSee('Standar Teknis Siklus Pengembangan Aplikasi');
        $response->assertSee('Permohonan Layanan Website dan Aplikasi');
        $response->assertSee('Pengembangan dan Perubahan Layanan Website dan Aplikasi');
        $response->assertSee('Penanganan Gangguan dan Pemulihan Layanan Website dan Aplikasi');
        $response->assertSee('Pendaftaran dan Perubahan Domain Bogorkab');
        $response->assertSee('Pendaftaran Domain Desa.id');
        $response->assertSee('Pendaftaran dan Perubahan Operator Website');
        $response->assertSee('Pendaftaran dan Perubahan Email Bogorkab');
        $response->assertSee('Penutupan Domain Bogorkab');
        $response->assertSee('Pengaktifan Domain Bogorkab');
        $response->assertSee('239');
        $response->assertSee('195');
        $response->assertSee('100');
        $response->assertSee('416');
        $response->assertSee('755');
        $response->assertSee('4,34');
        $response->assertSee('MEMUASKAN');
        $response->assertSee('14.737');
        $response->assertSee('SOP 01');
        $response->assertSee('Standar Teknis Siklus Pengembangan Aplikasi');
        $response->assertSee('SOP 10');
        $response->assertSee('Pengaktifan Domain Bogorkab');
        $response->assertSee('Perkembangan Smart City');
        $response->assertSee('Monitor Web Bogor Kab');
        $response->assertSee('Monitor Web Kecamatan');
        $response->assertSee('Monitor Web Kelurahan');
        $response->assertSee('Statistik Desa');
        $response->assertSee('Dashboard SKM dan Buletin Chikiber');
        $response->assertDontSee('Dashboard Monitoring, SKM &amp; Keamanan Siber', false);
        $response->assertSee('Dashboard SKM');
        $response->assertSee('href="'.route('skm.index').'"', false);
        $response->assertDontSee('https://talas.bogorkab.go.id/?pgtype=dashboardskp', false);
        $response->assertDontSee('Akses Portal Operator &amp; Lacak Status Tiket', false);
        $response->assertDontSee('href="#lacak-tiket"', false);
        $response->assertDontSee('Portal Login &amp; Admin', false);
        $response->assertSee('Chikiber');
        $response->assertSee('Buka Buletin Chikiber');
        $response->assertSee('Jalan Tegar Beriman, Cibinong, Kabupaten Bogor');
        $response->assertSee('(021) 8758605');
        $response->assertSee('diskominfo@bogorkab.go.id');
        $response->assertSee('id="modal-detail-layanan"', false);
        $response->assertSeeInOrder([
            'id="modal-detail-layanan"',
            'href="'.route('login').'"',
            'Ajukan via Login Portal',
        ], false);
        $response->assertSee('id="modal-preview-pdf"', false);
        $response->assertSee('data-pdf-preview-frame', false);
        $response->assertDontSee('Unduh PDF SOP');
        $response->assertDontSee('data-modal-service-pdf', false);
        $response->assertSee('id="modal-akses-portal"', false);
        $response->assertSee('id="talas-directory-data"', false);
        $response->assertDontSee('[DATA BELUM TERVERIFIKASI]');
        $response->assertDontSee('Identitas Visual Placeholder');
        $response->assertDontSee('menunggu publikasi resmi');
        $response->assertDontSee('talas-hero-ecosystem.jpg');

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertStringNotContainsString('digidesa', mb_strtolower($html));
        $this->assertStringNotContainsString("\u{2014}", $html);
    }

    public function test_directory_searches_full_verified_dataset_and_handles_invalid_inputs(): void
    {
        $websiteResponse = $this->get('/?tab=website&q=SETDA');

        $websiteResponse->assertStatus(200);
        $websiteResponse->assertSee('setda.bogorkab.go.id');
        $websiteResponse->assertSeeInOrder([
            'id="tab-aplikasi"',
            'aria-selected="false"',
            'id="tab-website"',
            'aria-selected="true"',
        ], false);

        // Pencarian di luar 5 sampel awal (desa ke-258 / CIBINONG) harus ditemukan pada dataset penuh
        $deepDesaResponse = $this->get('/?tab=desaid&q=sentul');
        $deepDesaResponse->assertStatus(200);
        $deepDesaResponse->assertSee('sentul-babakanmadang.desa.id');

        // Pencarian OPD di luar 6 sampel awal
        $deepOpdResponse = $this->get('/?tab=aplikasi&q=DISDUKCAPIL');
        $deepOpdResponse->assertStatus(200);
        $deepOpdResponse->assertSee('DISDUKCAPIL');

        // Filter kategori website & clamp halaman out-of-range
        $catResponse = $this->get('/?tab=website&web_cat=PEMKAB&page=9999');
        $catResponse->assertStatus(200);
        $catResponse->assertSee('bogorkab.go.id');
        $catResponse->assertSee('Hal. 1 / 1');

        $fallbackResponse = $this->get('/?tab=invalid_tab&q=<script>alert(1)</script>&page=-5');

        $fallbackResponse->assertStatus(200);
        $fallbackResponse->assertDontSee('<script>alert(1)</script>', false);
        $fallbackResponse->assertSee('Tidak ditemukan data yang cocok pada direktori');
        $fallbackResponse->assertSeeInOrder([
            'id="tab-aplikasi"',
            'aria-selected="true"',
            'id="tab-website"',
            'aria-selected="false"',
        ], false);
    }

    public function test_directory_search_shows_empty_notice_when_entry_does_not_match(): void
    {
        $response = $this->get('/?tab=desaid&q=tidakmungkinadadicuplikan');

        $response->assertStatus(200);
        $response->assertSee('Tidak ditemukan data yang cocok pada direktori Registrasi Domain Desa.id');
    }

    public function test_services_section_embeds_curated_icons_and_verified_sop_dossier_json(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="talas-services-json"', false);
        $response->assertDontSee('id="layanan-sop"', false);
        $response->assertDontSee('data-sop-jump', false);
        $response->assertDontSee('Lihat 10 dokumen SOP');
        $response->assertDontSee('data-lucide="clipboard-check"', false);
        $response->assertSee('https://talas.bogorkab.go.id/index.php?pgtype=soplayanan', false);
        $response->assertSee('images/icons/layanan/domain-bogorkab.svg');
        $response->assertSee('images/icons/layanan/sop-document.svg');
        $response->assertSee('Webmin');
        $response->assertSee('iRedAdmin');

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('/<script id="talas-services-json" type="application\/json">(.*?)<\/script>/s', $html, $matches));

        /** @var array<string, array<string, mixed>> $servicesPayload */
        $servicesPayload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
        $validSopCodes = collect(config('talas.sop'))->pluck('kode')->all();

        foreach (config('talas.layanan_utama') as $service) {
            $iconRelative = $service['icon_path'] ?? '';
            $this->assertNotSame('', $iconRelative);
            $this->assertFileExists(public_path($iconRelative));
            $this->assertNotEmpty($service['sop_refs']);
            foreach ($service['sop_refs'] as $sopCode) {
                $this->assertContains($sopCode, $validSopCodes);
            }
        }

        $this->assertCount(10, $servicesPayload);
        $this->assertTrue($servicesPayload['siklus-pengembangan-aplikasi']['has_dedicated_sop']);
        $this->assertSame(['SOP 01'], collect($servicesPayload['siklus-pengembangan-aplikasi']['dokumen_sop'])->pluck('kode')->all());
        $this->assertSame(
            '/upl/soplayanan/SOP_PA_05.pdf',
            collect($servicesPayload['domain-bogorkab']['dokumen_sop'])->first()['url'] ?? null,
        );
        $this->assertSame(
            '/upl/soplayanan/SOP_PA_10.pdf',
            collect($servicesPayload['pengaktifan-domain']['dokumen_sop'])->first()['url'] ?? null,
        );
        for ($sopNum = 1; $sopNum <= 10; $sopNum++) {
            $this->assertFileExists(public_path(sprintf('upl/soplayanan/SOP_PA_%02d.pdf', $sopNum)));
        }
        $this->assertNotEmpty($servicesPayload['pemulihan-website']['alur']);
    }

    public function test_ecosystem_places_skm_dashboard_card_before_chikiber_card(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Survei Kepuasan Masyarakat',
            'Buka Dashboard SKM',
            'Buletin Keamanan Siber',
            'Chikiber',
            'href="'.route('chikiber.index', [], false).'"',
            'Buka Buletin Chikiber',
        ], false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('/id="ekosistem".*?<\/section>/s', $html, $ekosistemMatches));
        $this->assertStringNotContainsString('Portal Login &amp; Admin', $ekosistemMatches[0]);
        $this->assertStringNotContainsString('Login Admin Diskominfo', $ekosistemMatches[0]);
    }

    public function test_every_service_card_has_tampilkan_sop_button_opening_pdf_preview(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertIsString($html);

        $this->assertSame(10, substr_count($html, 'data-service-pdf-preview'));
        $this->assertSame(10, substr_count($html, 'Tampilkan SOP'));
        $this->assertStringNotContainsString('Download PDF', $html);

        for ($sopNum = 1; $sopNum <= 10; $sopNum++) {
            $pdfPath = sprintf('/upl/soplayanan/SOP_PA_%02d.pdf', $sopNum);
            $this->assertStringContainsString('href="'.$pdfPath.'"', $html);
            $this->assertStringContainsString('data-open-pdf-modal="'.$pdfPath.'"', $html);
            $this->assertFileExists(public_path(ltrim($pdfPath, '/')));
        }
    }

    public function test_document_links_include_the_application_base_path_when_mounted_in_a_subdirectory(): void
    {
        $request = Request::create('https://devlop.bogorkab.go.id/talasbogor/public/', 'GET', [], [], [], [
            'SCRIPT_FILENAME' => base_path('public/index.php'),
            'SCRIPT_NAME' => '/talasbogor/public/index.php',
        ]);
        URL::setRequest($request);
        $response = app(Kernel::class)->handle($request);
        $html = $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString(
            'href="/talasbogor/public/upl/soplayanan/SOP_PA_01.pdf"',
            $html,
        );
        $this->assertStringContainsString(
            'data-open-pdf-modal="/talasbogor/public/upl/tauval_2022.pdf"',
            $html,
        );
        $this->assertStringContainsString(
            'data-open-pdf-modal="/talasbogor/public/upl/perbup63/perbup_63_2020.pdf"',
            $html,
        );
        $this->assertStringContainsString(
            'href="https://devlop.bogorkab.go.id/talasbogor/public/skm"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/statistik-layanan"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/asesmen-layanan"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/chikiber"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/monitor-web-bogorkab"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/monitor-web-kecamatan"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/monitor-web-kelurahan"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/talasbogor/public/statistik-desaid"',
            $html,
        );
    }

    public function test_service_catalog_fails_fast_when_referencing_unknown_sop_code(): void
    {
        $services = config('talas.layanan_utama');
        $services[0]['sop_refs'] = ['SOP 99'];
        config(['talas.layanan_utama' => $services]);

        $this->withoutExceptionHandling();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SOP 99');

        $this->get('/');
    }

    public function test_landing_page_includes_official_legacy_documents_and_submodules(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        // Rincian Domain & regulasi SPBE resmi
        $response->assertSee('Rekapitulasi Nilai 4 Domain SPBE (2025)');
        $response->assertSee('4,80');
        $response->assertSee('3,181');
        $response->assertSee('data-open-spbe-domain-modal', false);
        $response->assertSee('id="modal-detail-domain-spbe"', false);
        $response->assertSee('data-spbe-domain-panel="1"', false);
        $response->assertSee('data-spbe-domain-panel="2"', false);
        $response->assertSee('data-spbe-domain-panel="3"', false);
        $response->assertSee('data-spbe-domain-panel="4"', false);
        $response->assertSee('ASPEK KEBIJAKAN INTERNAL TATA KELOLA SPBE');
        $response->assertSee('ASPEK PERENCANAAN STRATEGIS SPBE');
        $response->assertSee('ASPEK PENERAPAN MANAJEMEN SPBE');
        $response->assertSee('ASPEK LAYANAN PUBLIK BERBASIS ELEKTRONIK');
        $response->assertSee('#1');
        $response->assertSee('#47');
        $response->assertSee('Katim Tata Kelola Aptika');
        $response->assertSee('DPMPTSP');
        $response->assertSee('https://talas.bogorkab.go.id/index.php?pgtype=spbe', false);
        $response->assertSee('Hasil Penilaian SPBE');
        $response->assertSee('data-open-pdf-modal="/upl/tauval_2022.pdf"', false);
        $response->assertSee('data-open-pdf-modal="/upl/tauval_2023.pdf"', false);
        $response->assertSee('data-open-pdf-modal="/upl/tauval_2024.pdf"', false);
        $response->assertSee('data-open-pdf-modal="/upl/tauval_2025.pdf"', false);
        $response->assertSee('data-open-pdf-modal="/upl/perbup63/perbup_63_2020.pdf"', false);
        $response->assertSee('data-open-pdf-modal="/upl/permen6/permen_6_2025.pdf"', false);
        foreach ([
            'upl/tauval_2022.pdf',
            'upl/tauval_2023.pdf',
            'upl/tauval_2024.pdf',
            'upl/tauval_2025.pdf',
            'upl/perbup63/perbup_63_2020.pdf',
            'upl/permen6/permen_6_2025.pdf',
        ] as $localSpbePdf) {
            $this->assertFileExists(public_path($localSpbePdf));
        }

        // Regulasi, surat evaluasi, & komponen Smart City resmi
        $response->assertDontSee('Halaman Smart City');
        $response->assertDontSee('Data 13 November 2026');
        $response->assertSee('data-open-pdf-modal="https://talas.bogorkab.go.id/talas/upl_doc/perbup_smartcity_2020.pdf"', false);
        $response->assertSee('data-open-pdf-modal="https://talas.bogorkab.go.id/talas/upl_doc/kepbup_dewan_smartcity_2020.pdf"', false);
        $response->assertSee('Baseline 3,96');
        $response->assertSee('B-1003/DJAI/AI.01.04/12/2022');
        $response->assertSee('B-1384/DJAI/AI.01.04/12/2023');
        $response->assertSee('B-1478/DJAI/AI.01.02/11/2024');

        // Scoreweb, Statistik Layanan, Asesmen Layanan, riwayat Desa.id, & tautan folder internal
        $response->assertSee('Statistik Layanan');
        $response->assertSee('href="'.route('statistik-layanan', [], false).'"', false);
        $response->assertSee('Asesmen Layanan');
        $response->assertSee('href="'.route('asesmen-layanan', [], false).'"', false);
        $response->assertSee('href="'.route('chikiber.index', [], false).'"', false);
        $response->assertDontSee('https://talas.bogorkab.go.id/dashboardlayanan', false);
        $response->assertDontSee('https://talas.bogorkab.go.id/chikiber', false);
        $response->assertDontSee('Asesmen 57 Layanan');
        $response->assertDontSee('Rekapitulasi Basis Data');
        $response->assertDontSee('Rekapitulasi jumlah aplikasi domain bogorkab.go.id');
        $response->assertDontSee('Hosting Lainnya: 37');
        $response->assertDontSee('Colocation Luar: 4');
        $response->assertDontSee('Publikasi/Informasi Digital (47)');
        $response->assertSee('Pemkab, Kel. &amp; Lainnya', false);
        $response->assertDontSee('Website resmi instansi Pemerintah Kabupaten Bogor dengan domain bogorkab.go.id');
        $response->assertDontSee('Nilai1 = Jumlah Konten x 60%');
        $response->assertSee('2018 (120)');
        $response->assertSee('2025 (12)');

        // Aritmetika KPI website harus berjumlah tepat 100 (38 SKPD + 40 Kec + 22 Pemkab/Kel/Lainnya)
        $webKpis = collect(config('talas.direktori.website.kartu_kpi'))->keyBy('kode');
        $this->assertSame(
            (int) $webKpis['total']['nilai'],
            (int) $webKpis['skpd']['nilai'] + (int) $webKpis['kecamatan']['nilai'] + (int) $webKpis['lainnya']['nilai'],
        );

        // Footer tanpa Ekosistem Sistem Resmi & SKM/Chikiber breakdown
        $response->assertDontSee('Ekosistem Sistem Resmi');
        $response->assertSee('Aplikasi Informatika');
        $response->assertSee('Infrastruktur Teknologi');
        $response->assertSee('Persandian');
        $response->assertSee('Positif 9.318 (63,2%)');
        $response->assertSeeInOrder(['12', 'Edisi Bulanan']);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(0, preg_match('/<a\b[^>]*>(?:(?!<\/a>).)*<a\b/is', $html), 'Anchor bersarang tidak boleh ada di markup HTML');
        $this->assertStringNotContainsString('digidesa', mb_strtolower($html));
        $this->assertStringNotContainsString("\u{2014}", $html);
    }

    public function test_directory_filter_scopes_web_cat_handles_scientific_page_and_excludes_url_protocols(): void
    {
        // web_cat tidak boleh mengaktifkan status filter atau tombol Reset di tab non-website
        $nonWebsiteResponse = $this->get('/?tab=aplikasi&web_cat=PEMKAB&page=1e999');
        $nonWebsiteResponse->assertStatus(200);
        $nonWebsiteResponse->assertSee('data-active-tab="aplikasi"', false);
        $nonWebsiteResponse->assertSee('data-web-category="SEMUA"', false);
        $nonWebsiteResponse->assertSee('Hal. 1 / 5');

        $nonWebsiteHtml = $nonWebsiteResponse->getContent();
        $this->assertIsString($nonWebsiteHtml);
        $this->assertSame(1, preg_match('/<a\s[^>]*data-dir-reset[^>]*>/s', $nonWebsiteHtml, $resetMatches));
        $this->assertStringContainsString('hidden', $resetMatches[0]);

        // Ketika di tab website + web_cat aktif, tombol Reset harus tampil (tanpa class hidden)
        $websiteCatResponse = $this->get('/?tab=website&web_cat=SKPD');
        $websiteCatResponse->assertStatus(200);
        $websiteCatResponse->assertSee('data-web-category="SKPD"', false);
        $websiteCatHtml = $websiteCatResponse->getContent();
        $this->assertIsString($websiteCatHtml);
        $this->assertSame(1, preg_match('/<a\s[^>]*data-dir-reset[^>]*>/s', $websiteCatHtml, $activeResetMatches));
        $this->assertStringNotContainsString('hidden', $activeResetMatches[0]);

        // Pencarian protokol "https" tidak boleh cocok palsu terhadap kolom URL tersembunyi
        $protocolSearchResponse = $this->get('/?tab=website&q=https');
        $protocolSearchResponse->assertStatus(200);
        $protocolSearchResponse->assertSee('Tidak ditemukan data yang cocok pada direktori Website Resmi bogorkab.go.id');

        // Pencarian halaman nol aman kembali ke Hal. 1
        $zeroPageResponse = $this->get('/?tab=aplikasi&page=0');
        $zeroPageResponse->assertStatus(200);
        $zeroPageResponse->assertSee('Hal. 1 / 5');
    }

    public function test_services_spotlight_attribute_header_login_label_and_hero_composition_are_rendered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(10, preg_match_all('/<article\b[^>]*data-service-card[^>]*>/', $html, $matches));
        foreach ($matches[0] as $cardTag) {
            $this->assertStringContainsString('data-service-spotlight="false"', $cardTag);
            $this->assertStringNotContainsString('md:col-span-2', $cardTag);
        }
        $response->assertSee('<span>Login</span>', false);
        $response->assertDontSee('<span>login</span>', false);
        $response->assertSee('Komposisi 755 layanan: 416 Website desa.id (55,1%), 239 Aplikasi OPD (31,7%), dan 100 Website bogorkab.go.id (13,2%)');
        $response->assertSee('id="portal-tab-admin"', false);
    }

    public function test_ssr_service_grid_balances_unpaired_cards_before_spotlight_and_styles_non_positive_domain_deltas(): void
    {
        $services = config('talas.layanan_utama');
        $regular = $services[0];
        $spotlight = collect($services)->firstWhere('slug', 'pemulihan-website');
        $spotlight['is_spotlight'] = true;
        $secondRegular = $services[1];

        config(['talas.layanan_utama' => [$regular, $spotlight, $secondRegular]]);

        $domains = config('talas.spbe.domain_ringkas');
        $domains[1]['selisih'] = '-0,15';
        $domains[2]['selisih'] = '0,00';
        config(['talas.spbe.domain_ringkas' => $domains]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertIsString($html);

        $matchedCards = preg_match_all('/<article\b[^>]*data-service-card[^>]*>/', $html, $cardMatches);
        $this->assertSame(3, $matchedCards);
        $this->assertStringContainsString('md:col-span-2', $cardMatches[0][0]);
        $this->assertStringContainsString('md:col-span-2', $cardMatches[0][1]);
        $this->assertStringContainsString('md:col-span-2', $cardMatches[0][2]);

        $response->assertSee('text-[#991b1b]">-0,15', false);
        $response->assertSee('text-[#3f5249]">0,00', false);
    }

    public function test_all_rendered_lucide_icons_are_registered_in_frontend_bundle(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertIsString($html);

        preg_match_all('/data-lucide="([a-z0-9-]+)"/i', $html, $matches);
        $usedIcons = array_values(array_unique($matches[1]));
        $this->assertContains('server', $usedIcons);
        $this->assertContains('shield-check', $usedIcons);

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertIsString($appJs);
        $this->assertSame(1, preg_match('/const\s+LUCIDE_ICONS\s*=\s*\{(.*?)\};/s', $appJs, $registryMatch));

        foreach ($usedIcons as $kebabName) {
            $pascalName = str_replace(' ', '', ucwords(str_replace('-', ' ', $kebabName)));
            $this->assertMatchesRegularExpression(
                '/\b'.preg_quote($pascalName, '/').'\b/',
                $registryMatch[1],
                "Ikon Lucide '{$kebabName}' ({$pascalName}) belum didaftarkan di LUCIDE_ICONS pada resources/js/app.js",
            );
        }
    }
}
