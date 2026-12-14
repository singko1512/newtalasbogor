<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\TalasHelpdeskSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TalasHelpdeskSeeder::class);
    }

    public function test_admin_dashboard_renders_four_main_menus_and_six_website_submenus(): void
    {
        $admin = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();

        $this->actingAs($admin, 'staff');

        $response = $this->get(route('staff.dashboard'));

        $response->assertOk();
        $response->assertSee('Data Tiket Layanan');
        $response->assertSee('Data Aplikasi');
        $response->assertSee('Data Website Instansi');
        $response->assertSee('Data Email Bogorkab');

        $response->assertSee('Website Kabupaten');
        $response->assertSee('Website Dinas');
        $response->assertSee('Website Kecamatan');
        $response->assertSee('Website Kelurahan');
        $response->assertSee('Website Desa');
        $response->assertSee('Website Lainnya');
    }

    public function test_admin_website_submenus_query_each_category_from_database_and_mask_credentials(): void
    {
        $this->seedLegacyAdminTables();
        $admin = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();

        $this->actingAs($admin, 'staff');

        $overview = $this->get(route('staff.websites.index'));
        $overview->assertOk();
        $overview->assertSee('Data Website Instansi Kabupaten Bogor');
        $overview->assertSee('Website Kabupaten');
        $overview->assertSee('Website Lainnya');

        $cases = [
            'kabupaten' => ['label' => 'Website Kabupaten', 'see' => ['BOGORKAB', 'bogorkab.go.id'], 'dont_see' => ['DISKOMINFO UJI', 'KECAMATAN UJI']],
            'dinas' => ['label' => 'Website Dinas', 'see' => ['DISKOMINFO UJI', 'diskominfo.bogorkab.go.id'], 'dont_see' => ['BOGORKAB', 'DESA SENTUL UJI']],
            'kecamatan' => ['label' => 'Website Kecamatan', 'see' => ['KECAMATAN UJI', 'kecamatanuji.bogorkab.go.id'], 'dont_see' => ['KELURAHAN UJI']],
            'kelurahan' => ['label' => 'Website Kelurahan', 'see' => ['KELURAHAN UJI', 'kelurahanuji.bogorkab.go.id'], 'dont_see' => ['DESA SENTUL UJI']],
            'desa' => ['label' => 'Website Desa', 'see' => ['DESA SENTUL UJI', 'sentul-uji.desa.id', 'SIDEKA-NG'], 'dont_see' => ['Korpri Kabupaten Bogor']],
            'lainnya' => ['label' => 'Website Lainnya', 'see' => ['Korpri Kabupaten Bogor', 'korpri.bogorkab.go.id'], 'dont_see' => ['DISKOMINFO UJI']],
        ];

        foreach ($cases as $slug => $expected) {
            $page = $this->get(route('staff.websites.category', $slug));
            $page->assertOk();
            $page->assertSee($expected['label']);

            foreach ($expected['see'] as $text) {
                $page->assertSee($text);
            }
            foreach ($expected['dont_see'] as $absent) {
                $page->assertDontSee($absent);
            }

            $page->assertDontSee('RAHASIA_HASH_UJI');
        }

        // Uji filter domain terdaftar vs belum terdaftar pada Website Dinas
        $filteredEmpty = $this->get(route('staff.websites.category', ['kategori' => 'dinas', 'domain_status' => 'belum']));
        $filteredEmpty->assertOk();
        $filteredEmpty->assertSee('DINAS BARU TANPA DOMAIN');
        $filteredEmpty->assertDontSee('DISKOMINFO UJI');

        // Kategori invalid harus 404
        $this->get('/staff/websites/tidak-valid')->assertNotFound();
    }

    public function test_admin_aplikasi_emails_and_offtask_modules_query_database_records(): void
    {
        $this->seedLegacyAdminTables();
        $admin = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();

        $this->actingAs($admin, 'staff');

        // Menu Utama 1: Riwayat Tiket Layanan DB (app_md_offtask)
        $offtask = $this->get(route('staff.tickets.offtask', ['status' => 'complete']));
        $offtask->assertOk();
        $offtask->assertSee('REQ-0101');
        $offtask->assertSee('Permohonan Sub Domain Bogorkab');
        $offtask->assertDontSee('REQ-0102');

        // Menu Utama 2: Data Aplikasi (app_md_webdata)
        $apps = $this->get(route('staff.aplikasi.index', ['state' => 'Aktif']));
        $apps->assertOk();
        $apps->assertSee('SIM TALAS UJI');
        $apps->assertSee('simtalas.bogorkab.go.id');
        $apps->assertDontSee('APLIKASI NONAKTIF UJI');

        // Menu Utama 4: Data Email Bogorkab (app_md_maildata)
        $emails = $this->get(route('staff.emails.index', ['search' => 'budi.santoso']));
        $emails->assertOk();
        $emails->assertSee('BUDI SANTOSO');
        $emails->assertSee('budi.santoso@bogorkab.go.id');
        $emails->assertSee('III/C (Penata)');
        $emails->assertDontSee('3201011234560001');
    }

    public function test_admin_modules_degrade_gracefully_without_legacy_tables(): void
    {
        $admin = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();

        $this->actingAs($admin, 'staff');

        $this->get(route('staff.dashboard'))->assertOk();
        $this->get(route('staff.tickets.offtask'))->assertOk()->assertSee('app_md_offtask belum tersedia');
        $this->get(route('staff.aplikasi.index'))->assertOk()->assertSee('app_md_webdata belum tersedia');
        $this->get(route('staff.websites.category', 'kabupaten'))->assertOk()->assertSee('app_md_instansi belum tersedia');
        $this->get(route('staff.emails.index'))->assertOk()->assertSee('app_md_maildata belum tersedia');
    }

    public function test_non_staff_operator_cannot_access_admin_database_modules(): void
    {
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();

        $this->actingAs($operator, 'pegawai');

        $this->get(route('staff.aplikasi.index'))->assertRedirect(route('login'));
        $this->get(route('staff.websites.index'))->assertRedirect(route('login'));
        $this->get(route('staff.websites.category', 'kabupaten'))->assertRedirect(route('login'));
        $this->get(route('staff.emails.index'))->assertRedirect(route('login'));
        $this->get(route('staff.tickets.offtask'))->assertRedirect(route('login'));

        $this->actingAs($operator, 'web');

        $this->get(route('staff.aplikasi.index'))->assertForbidden();
        $this->get(route('staff.websites.category', 'kabupaten'))->assertForbidden();
        $this->get(route('staff.emails.index'))->assertForbidden();
        $this->get(route('staff.tickets.offtask'))->assertForbidden();
    }

    private function seedLegacyAdminTables(): void
    {
        Schema::create('app_md_kec', function (Blueprint $table): void {
            $table->integer('id_kec')->primary();
            $table->string('name_kec');
        });

        Schema::create('app_md_kel', function (Blueprint $table): void {
            $table->integer('id_kel')->primary();
            $table->integer('id_kec');
            $table->string('name_kel');
        });

        Schema::create('app_md_instansi', function (Blueprint $table): void {
            $table->integer('id_instansi')->primary();
            $table->string('name_instansi');
            $table->string('comt_instansi')->default('-');
            $table->string('type_instansi', 100);
            $table->string('str_pswd')->default('-');
            $table->string('str_pswd_hsh')->default('RAHASIA_HASH_UJI');
            $table->string('opd_web')->nullable();
            $table->string('opd_oprnama')->default('-');
            $table->string('opd_oprtelp')->default('-');
            $table->string('opd_oprjab')->default('-');
            $table->string('opd_webnote')->default('-');
            $table->integer('idx_kec')->nullable();
            $table->integer('idx_kel')->nullable();
            $table->integer('jum_konten')->default(0);
            $table->integer('jum_inovasi')->default(0);
            $table->dateTime('last_update')->nullable();
            $table->dateTime('tgl_data')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_dat_webdesa', function (Blueprint $table): void {
            $table->integer('id_webdesa')->primary();
            $table->integer('id_kec');
            $table->integer('id_kel');
            $table->string('web_addr')->nullable();
            $table->integer('reg_thn')->default(2020);
            $table->string('web_form')->default('SIDEKA-NG');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_webdata', function (Blueprint $table): void {
            $table->integer('id_webdata')->primary();
            $table->integer('id_instansi');
            $table->string('app_name');
            $table->string('app_desc')->default('-');
            $table->integer('app_year')->default(2025);
            $table->string('app_dev')->default('Internal');
            $table->string('app_mode')->default('Web');
            $table->string('app_web')->default('-');
            $table->string('app_smartcity')->default('Smart Governance');
            $table->string('app_host')->default('Server Diskominfo');
            $table->string('app_ip')->default('10.10.1.1');
            $table->string('app_state')->default('Aktif');
            $table->string('app_user')->default('ASN');
            $table->string('mod_apptype')->default('Layanan');
            $table->string('mod_crud')->default('Ya');
            $table->string('mod_api')->default('Tidak');
            $table->string('pic_name')->default('Admin');
            $table->string('pic_hp')->default('08123456');
            $table->string('comt_webdata')->default('-');
            $table->string('app_anggaran')->default('APBD');
            $table->string('app_tindaklanjut')->default('-');
            $table->string('app_siaspbe')->default('Terdaftar');
            $table->string('app_laypemdi')->default('LAYANAN PRIORITAS');
            $table->dateTime('tgl_data')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_golongan', function (Blueprint $table): void {
            $table->integer('id_golongan')->primary();
            $table->string('code_golongan');
            $table->string('name_golongan');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_maildata', function (Blueprint $table): void {
            $table->integer('id_maildata')->primary();
            $table->integer('id_instansi');
            $table->string('data_name');
            $table->string('data_nip')->default('-');
            $table->string('data_nik')->default('-');
            $table->integer('id_golongan')->default(11);
            $table->string('data_jab')->default('-');
            $table->string('data_mail');
            $table->string('data_phone')->default('-');
            $table->string('comt_maildata')->default('-');
            $table->dateTime('tgl_data')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_offtask', function (Blueprint $table): void {
            $table->integer('id_offtask')->primary();
            $table->integer('id_instansi');
            $table->dateTime('tgl_offtask')->nullable();
            $table->string('jam_offtask')->nullable();
            $table->string('cap_offtask');
            $table->string('note_offtask')->default('-');
            $table->string('reply_state')->nullable();
            $table->string('followup_state')->nullable();
            $table->string('followup_note')->nullable();
            $table->dateTime('tgl_followup')->nullable();
            $table->string('jam_followup')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        DB::table('app_md_kec')->insert(['id_kec' => 10, 'name_kec' => 'BABAKAN MADANG']);
        DB::table('app_md_kel')->insert(['id_kel' => 20, 'id_kec' => 10, 'name_kel' => 'SENTUL']);
        DB::table('app_md_golongan')->insert([
            'id_golongan' => 11,
            'code_golongan' => 'III/C',
            'name_golongan' => 'Penata',
            'flag_del' => 0,
        ]);

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 1,
                'name_instansi' => 'BOGORKAB',
                'type_instansi' => 'PEMKAB',
                'opd_web' => 'bogorkab.go.id',
                'opd_oprnama' => 'Operator Pemkab',
                'idx_kec' => null,
                'idx_kel' => null,
                'jum_konten' => 12,
                'jum_inovasi' => 2,
                'last_update' => '2026-10-01 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 2,
                'name_instansi' => 'DISKOMINFO UJI',
                'type_instansi' => 'SKPD',
                'opd_web' => 'diskominfo.bogorkab.go.id',
                'opd_oprnama' => 'Operator Diskominfo',
                'idx_kec' => null,
                'idx_kel' => null,
                'jum_konten' => 120,
                'jum_inovasi' => 8,
                'last_update' => '2026-11-10 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 3,
                'name_instansi' => 'DINAS BARU TANPA DOMAIN',
                'type_instansi' => 'SKPD',
                'opd_web' => '',
                'opd_oprnama' => '-',
                'idx_kec' => null,
                'idx_kel' => null,
                'jum_konten' => 0,
                'jum_inovasi' => 0,
                'last_update' => null,
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 4,
                'name_instansi' => 'KECAMATAN UJI',
                'type_instansi' => 'KECAMATAN',
                'opd_web' => 'kecamatanuji.bogorkab.go.id',
                'opd_oprnama' => 'Operator Kec',
                'idx_kec' => 10,
                'idx_kel' => null,
                'jum_konten' => 310,
                'jum_inovasi' => 5,
                'last_update' => '2026-09-12 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 5,
                'name_instansi' => 'KELURAHAN UJI',
                'type_instansi' => 'KELURAHAN',
                'opd_web' => 'kelurahanuji.bogorkab.go.id',
                'opd_oprnama' => 'Operator Kel',
                'idx_kec' => 10,
                'idx_kel' => null,
                'jum_konten' => 75,
                'jum_inovasi' => 3,
                'last_update' => '2026-08-20 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 6,
                'name_instansi' => 'DESA SENTUL UJI',
                'type_instansi' => 'DESA',
                'opd_web' => 'sentul-uji.desa.id',
                'opd_oprnama' => 'Operator Desa',
                'idx_kec' => 10,
                'idx_kel' => 20,
                'jum_konten' => 0,
                'jum_inovasi' => 0,
                'last_update' => null,
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 7,
                'name_instansi' => 'Korpri Kabupaten Bogor',
                'type_instansi' => 'LAINNYA',
                'opd_web' => 'korpri.bogorkab.go.id',
                'opd_oprnama' => 'Operator Korpri',
                'idx_kec' => null,
                'idx_kel' => null,
                'jum_konten' => 15,
                'jum_inovasi' => 1,
                'last_update' => '2026-07-01 00:00:00',
                'flag_del' => 0,
            ],
        ]);

        DB::table('app_dat_webdesa')->insert([
            'id_webdesa' => 1,
            'id_kec' => 10,
            'id_kel' => 20,
            'web_addr' => 'sentul-uji.desa.id',
            'reg_thn' => 2019,
            'web_form' => 'SIDEKA-NG',
            'flag_del' => 0,
        ]);

        DB::table('app_md_webdata')->insert([
            [
                'id_webdata' => 10,
                'id_instansi' => 2,
                'app_name' => 'SIM TALAS UJI',
                'app_desc' => 'Aplikasi aktif untuk pengujian',
                'app_year' => 2025,
                'app_web' => 'simtalas.bogorkab.go.id',
                'app_state' => 'Aktif',
                'app_host' => 'Server Diskominfo',
                'app_ip' => '10.10.2.15',
                'app_laypemdi' => 'LAYANAN PRIORITAS',
                'app_smartcity' => 'Smart Governance',
                'pic_name' => 'Rina Sari',
                'pic_hp' => '081299990000',
                'flag_del' => 0,
            ],
            [
                'id_webdata' => 11,
                'id_instansi' => 2,
                'app_name' => 'APLIKASI NONAKTIF UJI',
                'app_desc' => 'Aplikasi tidak aktif',
                'app_year' => 2020,
                'app_web' => 'legacy.bogorkab.go.id',
                'app_state' => 'Tidak Aktif',
                'app_host' => 'Server Dinas',
                'app_ip' => '10.10.2.16',
                'app_laypemdi' => 'LAYANAN INSTANSIONAL',
                'app_smartcity' => 'Smart Economy',
                'pic_name' => 'Joko',
                'pic_hp' => '081288880000',
                'flag_del' => 0,
            ],
        ]);

        DB::table('app_md_maildata')->insert([
            'id_maildata' => 50,
            'id_instansi' => 2,
            'data_name' => 'BUDI SANTOSO',
            'data_nip' => '198801012015031001',
            'data_nik' => '3201011234560001',
            'id_golongan' => 11,
            'data_jab' => 'Pranata Komputer Muda',
            'data_mail' => 'budi.santoso@bogorkab.go.id',
            'data_phone' => '081234567890',
            'comt_maildata' => 'Aktif',
            'tgl_data' => '2026-06-01 00:00:00',
            'flag_del' => 0,
        ]);

        DB::table('app_md_offtask')->insert([
            [
                'id_offtask' => 101,
                'id_instansi' => 2,
                'tgl_offtask' => '2026-11-01 00:00:00',
                'jam_offtask' => '09:00',
                'cap_offtask' => 'Permohonan Sub Domain Bogorkab',
                'note_offtask' => 'Permohonan aktivasi domain layanan publik.',
                'reply_state' => 'COMPLETE',
                'followup_state' => 'COMPLETE',
                'followup_note' => 'Sudah aktif dan terverifikasi.',
                'tgl_followup' => '2026-11-02 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_offtask' => 102,
                'id_instansi' => 4,
                'tgl_offtask' => '2026-11-20 00:00:00',
                'jam_offtask' => '10:30',
                'cap_offtask' => 'Permohonan Email Baru',
                'note_offtask' => 'Permohonan akun email camat.',
                'reply_state' => '',
                'followup_state' => '',
                'followup_note' => 'Diteruskan ke tim infrastruktur.',
                'tgl_followup' => null,
                'flag_del' => 0,
            ],
        ]);
    }
}
