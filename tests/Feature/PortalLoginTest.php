<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_modal_renders_login_form_and_embeds_all_slogin_options(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-portal-login-form', false);
        $response->assertSee('data-portal-combobox', false);
        $response->assertSee('data-portal-combobox-trigger', false);
        $response->assertSee('data-portal-combobox-panel', false);
        $response->assertSee('data-portal-combobox-list', false);
        $response->assertSee('id="portal-login-instansi"', false);
        $response->assertSee('id="portal-login-password"', false);
        $response->assertSee('id="portal-login-captcha"', false);
        $response->assertSee('data-portal-captcha-img', false);
        $response->assertSee('data-portal-captcha-reload', false);
        $response->assertSee('id="talas-login-options-json"', false);
        $response->assertSee('--- PILIH SKPD ---');
        $response->assertSee('Pengajuan &amp; pelacakan e-tiket layanan SKPD (10 katalog layanan)', false);
        $response->assertSee('Pengajuan pendaftaran &amp; perpanjangan domain resmi *.desa.id', false);
        $response->assertSee('Data Website Instansi (query Kabupaten, Dinas, Kecamatan, Kelurahan, Desa, &amp; Lainnya)', false);
        $response->assertDontSee('Login Admin Resmi');
        $response->assertDontSee('Buka Portal Resmi TALAS');
        $response->assertDontSee('<strong class="font-bold text-[#10231b]">Rujukan:</strong>', false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(
            1,
            preg_match('/<script id="talas-login-options-json" type="application\/json">(.*?)<\/script>/s', $html, $matches)
        );

        /** @var array<string, array{field: string, placeholder: string, options: array<int, array{value: string, label: string}>}> $payload */
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(38, $payload['skpd']['options']);
        $this->assertCount(40, $payload['kec']['options']);
        $this->assertCount(416, $payload['desa']['options']);
        $this->assertCount(3, $payload['admin']['options']);
        $this->assertSame('--- PILIH KECAMATAN ---', $payload['kec']['placeholder']);
        $this->assertSame('--- PILIH DESA ---', $payload['desa']['placeholder']);
        $this->assertSame('--- PILIH ---', $payload['admin']['placeholder']);
        $this->assertSame('ADMIN-APTIKA', $payload['admin']['options'][0]['value']);
        $this->assertSame('APLIKASI INFORMATIKA', $payload['admin']['options'][0]['label']);
    }

    public function test_portal_captcha_endpoint_returns_svg_and_stores_session_code(): void
    {
        $response = $this->get(route('portal.captcha'));

        $response->assertStatus(200);
        $this->assertStringStartsWith('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<svg', false);

        $code = session('portal_captcha');
        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
    }

    public function test_portal_login_rejects_unselected_instansi_and_invalid_captcha(): void
    {
        $this->get(route('portal.captcha'));

        $missingInstansiResponse = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => '0',
            'password' => 'secret123',
            'captcha' => (string) session('portal_captcha'),
        ]);

        $missingInstansiResponse->assertRedirect('/');
        $missingInstansiResponse->assertSessionHasErrorsIn('portalLogin', ['instansi']);
        $missingInstansiResponse->assertSessionHas('portal_open', true);

        $this->get(route('portal.captcha'));
        $validCode = (string) session('portal_captcha');
        $wrongCode = $validCode === '0000' ? '9999' : '0000';

        $wrongCaptchaResponse = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'DISKOMINFO',
            'password' => 'secret123',
            'captcha' => $wrongCode,
        ]);

        $wrongCaptchaResponse->assertRedirect('/');
        $wrongCaptchaResponse->assertSessionHasErrorsIn('portalLogin', ['captcha']);
        $wrongCaptchaResponse->assertSessionHas('portal_open', true);
        $this->assertNull(session('portal_captcha'));
    }

    public function test_portal_login_authenticates_valid_user_with_matching_captcha(): void
    {
        $user = User::factory()->create([
            'name' => 'DISKOMINFO',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->get(route('portal.captcha'));
        $captchaCode = (string) session('portal_captcha');

        $response = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'DISKOMINFO',
            'password' => 'rahasia123',
            'captcha' => $captchaCode,
        ]);

        $response->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertAuthenticatedAs($user, 'pegawai');
    }

    public function test_portal_login_loads_options_from_app_md_instansi_excluding_korwil_and_deleted_rows(): void
    {
        $this->createLegacyInstansiTable();

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 2,
                'name_instansi' => 'DISKOMINFO DINAMIS',
                'comt_instansi' => 'Dinas Komunikasi dan Informatika',
                'type_instansi' => 'SKPD',
                'str_pswd_hsh' => Hash::make('rahasia-diskominfo'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 3,
                'name_instansi' => 'SKPD NONAKTIF',
                'comt_instansi' => 'Nonaktif',
                'type_instansi' => 'SKPD',
                'str_pswd_hsh' => Hash::make('nonaktif'),
                'flag_del' => 1,
            ],
            [
                'id_instansi' => 10,
                'name_instansi' => 'KECAMATAN CIBINONG',
                'comt_instansi' => 'Kecamatan Cibinong',
                'type_instansi' => 'KECAMATAN',
                'str_pswd_hsh' => Hash::make('rahasia-kec'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 20,
                'name_instansi' => 'DESA SENTUL [BABAKAN MADANG]',
                'comt_instansi' => 'Desa Sentul',
                'type_instansi' => 'DESA',
                'str_pswd_hsh' => Hash::make('rahasia-desa'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 513,
                'name_instansi' => 'ADMIN-APTIKA',
                'comt_instansi' => 'Diskominfo',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => Hash::make('aptika-db-pass'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 514,
                'name_instansi' => 'ADMIN-INFRA',
                'comt_instansi' => 'Diskominfo',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => Hash::make('infra-db-pass'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 524,
                'name_instansi' => 'ADMIN-SANDI',
                'comt_instansi' => 'Diskominfo',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => Hash::make('sandi-db-pass'),
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 518,
                'name_instansi' => 'BANKEU-KORWIL1',
                'comt_instansi' => 'Diskominfo',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => Hash::make('korwil-pass'),
                'flag_del' => 0,
            ],
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertSame(
            1,
            preg_match('/<script id="talas-login-options-json" type="application\/json">(.*?)<\/script>/s', $html, $matches)
        );

        /** @var array<string, array{options: array<int, array{value: string, label: string}>}> $payload */
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([['value' => 'DISKOMINFO DINAMIS', 'label' => 'DISKOMINFO DINAMIS']], $payload['skpd']['options']);
        $this->assertSame([['value' => 'KECAMATAN CIBINONG', 'label' => 'KECAMATAN CIBINONG']], $payload['kec']['options']);
        $this->assertSame([['value' => 'DESA SENTUL [BABAKAN MADANG]', 'label' => 'DESA SENTUL [BABAKAN MADANG]']], $payload['desa']['options']);
        $this->assertCount(3, $payload['admin']['options']);
        $this->assertSame(['ADMIN-APTIKA', 'ADMIN-INFRA', 'ADMIN-SANDI'], collect($payload['admin']['options'])->pluck('value')->all());
        $this->assertStringNotContainsString('BANKEU-KORWIL1', $html);
        $this->assertStringNotContainsString('SKPD NONAKTIF', $html);
    }

    public function test_portal_login_verifies_option_a_strict_password_against_app_md_instansi_and_provisions_users(): void
    {
        $this->createLegacyInstansiTable();

        $skpdHash = Hash::make('BAP05REAL!');
        $adminHash = Hash::make('aptika@realDB');

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 5,
                'name_instansi' => 'BAPPENDA',
                'comt_instansi' => 'Badan Pendapatan Daerah',
                'type_instansi' => 'SKPD',
                'str_pswd_hsh' => $skpdHash,
                'opd_web' => 'bappenda.bogorkab.go.id',
                'opd_oprnama' => 'Rudi Hartono',
                'opd_oprtelp' => '08123456789',
                'opd_oprjab' => 'Operator Bappenda',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 6,
                'name_instansi' => 'SKPD BARU DB',
                'comt_instansi' => 'SKPD Otomatis Provisioning',
                'type_instansi' => 'SKPD',
                'str_pswd_hsh' => $skpdHash,
                'opd_web' => 'skpdbaru.bogorkab.go.id',
                'opd_oprnama' => 'Sari Dewi',
                'opd_oprtelp' => '08120001122',
                'opd_oprjab' => 'Admin SKPD Baru',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 513,
                'name_instansi' => 'ADMIN-APTIKA',
                'comt_instansi' => 'Dinas Komunikasi dan Informatika',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => $adminHash,
                'opd_web' => null,
                'opd_oprnama' => null,
                'opd_oprtelp' => null,
                'opd_oprjab' => null,
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 518,
                'name_instansi' => 'BANKEU-KORWIL1',
                'comt_instansi' => 'Dinas Komunikasi dan Informatika',
                'type_instansi' => 'ADMIN',
                'str_pswd_hsh' => Hash::make('Digidesa26!'),
                'opd_web' => null,
                'opd_oprnama' => null,
                'opd_oprtelp' => null,
                'opd_oprjab' => null,
                'flag_del' => 0,
            ],
        ]);

        // Pre-existing BAPPENDA user in Laravel table still holding legacy seeder password 'password' must be REJECTED (Opsi A)
        $pegawaiRole = Role::query()->create(['slug' => Role::PEGAWAI, 'name' => 'Operator Instansi']);
        $dept = Department::query()->create([
            'code' => 'SKPD-0005',
            'name' => 'BAPPENDA',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'role_id' => $pegawaiRole->id,
            'department_id' => $dept->id,
            'name' => 'BAPPENDA',
            'email' => 'bappenda@skpd.bogorkab.go.id',
            'account_status' => User::STATUS_ACTIVE,
            'password' => Hash::make('password'),
        ]);

        // 1. Mencoba login dengan password lama seeder ('password') -> ditolak karena Opsi A murni database
        $this->get(route('portal.captcha'));
        $rejectedSeederPw = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'BAPPENDA',
            'password' => 'password',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $rejectedSeederPw->assertRedirect('/');
        $rejectedSeederPw->assertSessionHasErrorsIn('portalLogin', ['credentials']);
        $this->assertGuest('pegawai');

        // 2. Mencoba login dengan BANKEU-KORWIL1 pada tab admin -> ditolak (hanya 3 bidang utama)
        $this->get(route('portal.captcha'));
        $rejectedKorwil = $this->from('/')->post(route('portal.login'), [
            'role' => 'admin',
            'instansi' => 'BANKEU-KORWIL1',
            'password' => 'Digidesa26!',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $rejectedKorwil->assertRedirect('/');
        $rejectedKorwil->assertSessionHasErrorsIn('portalLogin', ['instansi']);

        // 3. Login BAPPENDA menggunakan password asli app_md_instansi.str_pswd_hsh -> berhasil & sinkronkan hash users
        $this->get(route('portal.captcha'));
        $validSkpdLogin = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'BAPPENDA',
            'password' => 'BAP05REAL!',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $validSkpdLogin->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($user, 'pegawai');

        $user->refresh();
        $this->assertTrue(Hash::check('BAP05REAL!', $user->password));

        // 4. Login ADMIN-APTIKA menggunakan password asli app_md_instansi.str_pswd_hsh (auto-provision user admin + technician)
        $this->post(route('logout'));
        $this->get(route('portal.captcha'));
        $validAdminLogin = $this->from('/')->post(route('portal.login'), [
            'role' => 'admin',
            'instansi' => 'ADMIN-APTIKA',
            'password' => 'aptika@realDB',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $validAdminLogin->assertRedirect(route('staff.dashboard'));
        $this->assertTrue(auth()->guard('staff')->check());
        $this->assertDatabaseHas('users', [
            'name' => 'APLIKASI INFORMATIKA',
            'email' => 'admin-aptika@diskominfo.bogorkab.go.id',
        ]);

        // 5. Instansi baru hanya ada di app_md_instansi -> auto-provision Department & User Laravel saat login valid
        $this->post(route('logout'));
        $this->get(route('portal.captcha'));
        $newSkpdLogin = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'SKPD BARU DB',
            'password' => 'BAP05REAL!',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $newSkpdLogin->assertRedirect(route('pegawai.dashboard'));
        $this->assertDatabaseHas('departments', ['legacy_instansi_id' => 6, 'name' => 'SKPD BARU DB']);
        $this->assertDatabaseHas('users', ['name' => 'SKPD BARU DB', 'email' => 'skpd-baru-db@skpd.bogorkab.go.id']);
    }

    private function createLegacyInstansiTable(): void
    {
        Schema::create('app_md_instansi', function (Blueprint $table): void {
            $table->integer('id_instansi')->primary();
            $table->string('name_instansi');
            $table->string('comt_instansi')->nullable();
            $table->string('type_instansi', 100);
            $table->string('str_pswd')->nullable();
            $table->string('str_pswd_hsh')->nullable();
            $table->string('opd_web')->nullable();
            $table->string('opd_oprnama')->nullable();
            $table->string('opd_oprtelp')->nullable();
            $table->string('opd_oprjab')->nullable();
            $table->integer('idx_kec')->nullable();
            $table->integer('idx_kel')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });
    }
}
