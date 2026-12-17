<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\TalasDatabaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ScorewebKecamatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_connects_scoreweb_buttons_to_official_dashboard_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Monitor Web Bogor Kab');
        $response->assertSee('Monitor Web Kecamatan');
        $response->assertSee('Monitor Web Kelurahan');
        $response->assertSee('href="/monitor-web-bogorkab"', false);
        $response->assertSee('href="/monitor-web-kecamatan"', false);
        $response->assertSee('href="/monitor-web-kelurahan"', false);
        $response->assertDontSee('https://talas.bogorkab.go.id/dashboardlayanan', false);
        $response->assertDontSee(route('scoreweb.kecamatan'), false);
    }

    public function test_scoreweb_kecamatan_page_renders_all_40_districts_with_verified_formula(): void
    {
        $response = $this->get(route('scoreweb.kecamatan'));

        $response->assertStatus(200);
        $response->assertSee('Data Penilaian Pengelolaan Website Pemerintah');
        $response->assertSee('Kategori Website Kecamatan');
        $response->assertSee('KECAMATAN BABAKANMADANG');
        $response->assertSee('kecamatanbabakanmadang.bogorkab.go.id');
        $response->assertSee('05/08/2026');
        $response->assertSee('189.6');
        $response->assertSee('389.6');
        $response->assertSee('KECAMATAN CILEUNGSI');
        $response->assertSee('919.4');
        $response->assertSee('KECAMATAN TENJOLAYA');

        $html = $response->getContent();
        $this->assertIsString($html);

        preg_match_all('/data-lucide="([a-z0-9-]+)"/i', $html, $matches);
        $usedIcons = array_values(array_unique($matches[1]));
        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertSame(1, preg_match('/const\s+LUCIDE_ICONS\s*=\s*\{(.*?)\};/s', $appJs, $registryMatch));

        foreach ($usedIcons as $kebabName) {
            $pascalName = str_replace(' ', '', ucwords(str_replace('-', ' ', $kebabName)));
            $this->assertMatchesRegularExpression('/\b'.preg_quote($pascalName, '/').'\b/', $registryMatch[1]);
        }
    }

    public function test_scoreweb_kecamatan_supports_search_and_sorting(): void
    {
        $searchResponse = $this->get(route('scoreweb.kecamatan', ['q' => 'Cibinong']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('KECAMATAN CIBINONG');
        $searchResponse->assertDontSee('KECAMATAN BABAKANMADANG');

        $sortedResponse = $this->get(route('scoreweb.kecamatan', ['sort' => 'total_desc']));
        $sortedResponse->assertStatus(200);
        $sortedResponse->assertSeeInOrder([
            'KECAMATAN CILEUNGSI',
            'KECAMATAN CARINGIN',
            'KECAMATAN TAMANSARI',
        ]);
    }

    public function test_scoreweb_kecamatan_reads_live_app_md_instansi_table_when_present(): void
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

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 101,
                'name_instansi' => 'KECAMATAN SIMULASI UJI',
                'type_instansi' => 'KECAMATAN',
                'opd_web' => 'kecamatansimulasi.bogorkab.go.id',
                'jum_konten' => 100,
                'jum_inovasi' => 3,
                'last_update' => '2026-12-10 00:00:00',
                'flag_del' => 0,
            ],
        ]);

        app(TalasDatabaseService::class)->flushRuntimeCache();

        $response = $this->get(route('scoreweb.kecamatan'));
        $response->assertStatus(200);
        $response->assertSee('KECAMATAN SIMULASI UJI');
        $response->assertSee('10/12/2026');
        // Nilai1 = 100 * 0.6 = 60, Nilai2 = 3 * 100 * 0.4 = 120, Total = 180
        $response->assertSee('180');
    }
}
