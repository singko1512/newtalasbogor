<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IntegratedModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_chikiber_page_renders_local_assets_and_all_monthly_editions(): void
    {
        foreach ([route('chikiber.index'), route('chikiber.legacy')] as $url) {
            $response = $this->get($url);

            $response->assertStatus(200);
            $response->assertSee('CHIKIBER');
            $response->assertSee('Check Informasi Keamanan Siber');
            $response->assertSee('Kembali ke Portal TALAS');
            $response->assertSee('chikiber-assets/images/bogor.png', false);
            $response->assertSee('chikiber-assets/css/bootstrap.min.css', false);
            $response->assertSee('Edisi Januari');
            $response->assertSee('Edisi Desember');
        }

        $this->assertFileExists(public_path('chikiber-assets/images/bogor.png'));
        $this->assertFileExists(public_path('chikiber-assets/images/01/01.jpeg'));
        $this->assertFileExists(public_path('chikiber-assets/images/12/04.jpeg'));
        $this->assertFileExists(public_path('chikiber-assets/css/bootstrap.min.css'));
        $this->assertFileExists(public_path('chikiber-assets/js/jquery.min.js'));
    }

    public function test_dashboard_layanan_renders_all_modes_with_legacy_tables_and_validates_cdx(): void
    {
        $this->seedMinimalLegacyTables();

        $overview = $this->get(route('dashboardlayanan.index'));
        $overview->assertStatus(200);
        $overview->assertSee('DASHBOARD LAYANAN');
        $overview->assertSee('WEBSITE RESMI PEMERINTAH');
        $overview->assertSee('STATUS LAYANAN/APLIKASI');
        $overview->assertSee('dashboardlayanan-assets/src/images/logo_kab.png', false);

        $legacyOverview = $this->get(route('dashboardlayanan.legacy'));
        $legacyOverview->assertStatus(200);

        $kec = $this->get(route('dashboardlayanan.index', ['xpage' => 'website_kec', 'cdx' => md5('website_kec')]));
        $kec->assertStatus(200);
        $kec->assertSee('WEBSITE KECAMATAN');
        $kec->assertSee('KECAMATAN UJI');
        $kec->assertSee('kecamatanuji.bogorkab.go.id');

        $kel = $this->get(route('dashboardlayanan.index', ['xpage' => 'website_kel', 'cdx' => md5('website_kel')]));
        $kel->assertStatus(200);
        $kel->assertSee('WEBSITE KELURAHAN');
        $kel->assertSee('KELURAHAN UJI');

        $assesment = $this->get(route('dashboardlayanan.index', ['xpage' => 'assesment', 'cdx' => md5('assesment')]));
        $assesment->assertStatus(200);
        $assesment->assertSee('ASSESMENT LAYANAN PEMDI');
        $assesment->assertSee('SIM UJI');
        $assesment->assertSee('DISKOMINFO UJI');

        $detail = $this->get(route('dashboardlayanan.index', ['dtlayanan' => 'SIM UJI']));
        $detail->assertStatus(200);
        $detail->assertSee('DATA ASSESMENT LAYANAN');
        $detail->assertSee('SIM UJI');
        $detail->assertSee('RESIKO');
        $detail->assertSee('Keamanan Dasar');
        $detail->assertSee('Dokumen Terverifikasi');
        $detail->assertSee('Ada');
        $detail->assertSee('Eviden lengkap');

        $invalidCdx = $this->get(route('dashboardlayanan.index', ['xpage' => 'website_kec', 'cdx' => 'invalidhash']));
        $invalidCdx->assertStatus(404);
    }

    public function test_dashboard_layanan_degrades_gracefully_without_legacy_tables(): void
    {
        $response = $this->get(route('dashboardlayanan.index'));

        $response->assertStatus(200);
        $response->assertSee('DASHBOARD LAYANAN');
        $response->assertSee('WEBSITE RESMI PEMERINTAH');

        $statistik = $this->get(route('statistik-layanan'));
        $statistik->assertStatus(404);

        $asesmen = $this->get(route('asesmen-layanan'));
        $asesmen->assertStatus(404);

        $monitorBogorkab = $this->get(route('monitor-web-bogorkab'));
        $monitorBogorkab->assertStatus(404);

        $monitorKecamatan = $this->get(route('monitor-web-kecamatan'));
        $monitorKecamatan->assertStatus(404);

        $monitorKelurahan = $this->get(route('monitor-web-kelurahan'));
        $monitorKelurahan->assertStatus(404);

        $statistikDesaid = $this->get(route('statistik-desaid'));
        $statistikDesaid->assertStatus(404);
    }

    public function test_skm_page_renders_iframe_embedding_official_dashboard(): void
    {
        $response = $this->get(route('skm.index'));

        $response->assertStatus(200);
        $response->assertSee('<iframe', false);
        $response->assertSee('https://devlop.bogorkab.go.id/index-skp/dashboard.php?page_code=D13k0m1nf0', false);
        $response->assertSee('Kembali ke Beranda');
        $response->assertDontSee('Buka Tab Baru');
    }

    private function seedMinimalLegacyTables(): void
    {
        Schema::create('app_md_instansi', function (Blueprint $table): void {
            $table->integer('id_instansi')->primary();
            $table->string('name_instansi');
            $table->string('type_instansi', 100);
            $table->string('opd_web')->nullable();
            $table->integer('jum_konten')->default(0);
            $table->integer('jum_inovasi')->default(0);
            $table->dateTime('last_update')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_webdata', function (Blueprint $table): void {
            $table->integer('id_webdata')->primary();
            $table->integer('id_instansi');
            $table->string('app_name');
            $table->string('app_state')->default('Aktif');
            $table->string('app_host')->default('Server Diskominfo');
            $table->string('mod_apptype')->default('Pelayanan Publik');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_dat_webdesa', function (Blueprint $table): void {
            $table->integer('id_webdesa')->primary();
            $table->integer('reg_thn')->default(2025);
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_pmd_layaspek', function (Blueprint $table): void {
            $table->integer('id_layaspek')->primary();
            $table->string('comt_layaspek');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_pmd_layatrib', function (Blueprint $table): void {
            $table->integer('id_layatrib')->primary();
            $table->integer('id_layaspek');
            $table->string('name_layatrib');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_pmd_layparam', function (Blueprint $table): void {
            $table->integer('id_layparam')->primary();
            $table->integer('id_layatrib');
            $table->string('name_layparam');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_pmd_lookup', function (Blueprint $table): void {
            $table->integer('id_lookup')->primary();
            $table->string('value_lookup');
        });

        Schema::create('app_pmd_assesment', function (Blueprint $table): void {
            $table->integer('id_assesment')->primary();
            $table->integer('id_instansi');
            $table->integer('id_webdata');
            $table->integer('id_layparam');
            $table->integer('id_lookup')->default(0);
            $table->string('note_comment')->default('');
            $table->tinyInteger('flag_del')->default(0);
        });

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 1,
                'name_instansi' => 'DISKOMINFO UJI',
                'type_instansi' => 'SKPD',
                'opd_web' => 'diskominfo.bogorkab.go.id',
                'jum_konten' => 10,
                'jum_inovasi' => 1,
                'last_update' => '2026-12-14 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 2,
                'name_instansi' => 'KECAMATAN UJI',
                'type_instansi' => 'KECAMATAN',
                'opd_web' => 'kecamatanuji.bogorkab.go.id',
                'jum_konten' => 50,
                'jum_inovasi' => 2,
                'last_update' => '2026-12-14 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 3,
                'name_instansi' => 'KELURAHAN UJI',
                'type_instansi' => 'KELURAHAN',
                'opd_web' => 'kelurahanuji.bogorkab.go.id',
                'jum_konten' => 20,
                'jum_inovasi' => 1,
                'last_update' => '2026-12-14 00:00:00',
                'flag_del' => 0,
            ],
        ]);

        DB::table('app_md_webdata')->insert([
            'id_webdata' => 10,
            'id_instansi' => 1,
            'app_name' => 'SIM UJI',
            'app_state' => 'Aktif',
            'app_host' => 'Server Diskominfo',
            'mod_apptype' => 'Pelayanan Publik',
            'flag_del' => 0,
        ]);

        DB::table('app_dat_webdesa')->insert([
            'id_webdesa' => 1,
            'reg_thn' => 2025,
            'flag_del' => 0,
        ]);

        DB::table('app_pmd_layaspek')->insert([
            'id_layaspek' => 1,
            'comt_layaspek' => 'RESIKO',
            'flag_del' => 0,
        ]);

        DB::table('app_pmd_layatrib')->insert([
            'id_layatrib' => 1,
            'id_layaspek' => 1,
            'name_layatrib' => 'Keamanan Dasar',
            'flag_del' => 0,
        ]);

        DB::table('app_pmd_layparam')->insert([
            'id_layparam' => 1,
            'id_layatrib' => 1,
            'name_layparam' => 'Dokumen Terverifikasi',
            'flag_del' => 0,
        ]);

        DB::table('app_pmd_lookup')->insert([
            'id_lookup' => 1,
            'value_lookup' => 'Ada',
        ]);

        DB::table('app_pmd_assesment')->insert([
            'id_assesment' => 1,
            'id_instansi' => 1,
            'id_webdata' => 10,
            'id_layparam' => 1,
            'id_lookup' => 1,
            'note_comment' => 'Eviden lengkap',
            'flag_del' => 0,
        ]);
    }
}
