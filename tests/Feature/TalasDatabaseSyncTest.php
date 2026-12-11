<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TalasDatabaseService;
use App\Services\TalasSnapshotSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TalasDatabaseSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_dynamically_reads_metrics_and_directory_from_talas_tables_when_present(): void
    {
        $this->createMockLegacyTables();

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 1,
                'name_instansi' => 'BOGORKAB',
                'comt_instansi' => 'Pemerintah Kabupaten Bogor',
                'type_instansi' => 'PEMKAB',
                'opd_web' => 'bogorkab.go.id',
                'opd_oprnama' => 'Operator Utama',
                'opd_oprtelp' => '08123456789',
                'opd_oprjab' => 'Admin Pemkab',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 2,
                'name_instansi' => 'DISKOMINFO',
                'comt_instansi' => 'Dinas Komunikasi dan Informatika',
                'type_instansi' => 'SKPD',
                'opd_web' => 'diskominfo.bogorkab.go.id',
                'opd_oprnama' => 'Novando',
                'opd_oprtelp' => '081218008101',
                'opd_oprjab' => 'Pranata Komputer',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 18,
                'name_instansi' => 'DISKANAK',
                'comt_instansi' => 'Dinas Peternakan dan Perikanan',
                'type_instansi' => 'SKPD',
                'opd_web' => 'diskanak.bogorkab.go.id',
                'opd_oprnama' => 'Operator Diskanak',
                'opd_oprtelp' => '081299998888',
                'opd_oprjab' => 'Pengelola Web',
                'flag_del' => 0,
            ],
        ]);

        DB::table('app_md_webdata')->insert([
            [
                'id_webdata' => 1,
                'id_instansi' => 2,
                'app_name' => 'SIAGA112',
                'app_smartcity' => 'Smart Society',
                'app_host' => 'Server Diskominfo',
                'app_state' => 'Aktif',
                'app_laypemdi' => 'LAYANAN PRIORITAS',
                'flag_del' => 0,
            ],
            [
                'id_webdata' => 2,
                'id_instansi' => 18,
                'app_name' => 'SIPETAK',
                'app_smartcity' => 'Smart Economy',
                'app_host' => 'Server Dinas',
                'app_state' => 'Tidak Aktif',
                'app_laypemdi' => 'LAYANAN TEMATIK',
                'flag_del' => 0,
            ],
            [
                'id_webdata' => 3,
                'id_instansi' => 18,
                'app_name' => 'UPT BBI',
                'app_smartcity' => 'Smart Economy',
                'app_host' => 'Server Diskominfo',
                'app_state' => 'Aktif',
                'app_laypemdi' => 'LAYANAN INSTANSIONAL',
                'flag_del' => 0,
            ],
        ]);

        DB::table('app_pmd_assesment')->insert([
            ['id_assesment' => 1, 'id_webdata' => 1, 'flag_del' => 0],
        ]);

        DB::table('app_md_kec')->insert([
            ['id_kec' => 5, 'name_kec' => 'BABAKAN MADANG'],
        ]);
        DB::table('app_md_kel')->insert([
            ['id_kel' => 383, 'name_kel' => 'BABAKAN MADANG'],
            ['id_kel' => 378, 'name_kel' => 'SENTUL'],
        ]);
        DB::table('app_dat_webdesa')->insert([
            ['id_webdesa' => 1, 'id_kec' => 5, 'id_kel' => 383, 'web_addr' => 'babakanmadang-babakanmadang.desa.id', 'reg_thn' => 2018, 'web_form' => 'SIDEKA-NG', 'flag_del' => 0],
            ['id_webdesa' => 2, 'id_kec' => 5, 'id_kel' => 378, 'web_addr' => 'sentul-babakanmadang.desa.id', 'reg_thn' => 2019, 'web_form' => 'SIDEKA-NG', 'flag_del' => 0],
        ]);

        DB::table('app_md_spbedomain')->insert([
            ['id_spbedomain' => 1, 'val_spbedomain' => 4.85, 'flag_del' => 0],
        ]);
        DB::table('app_md_spbeaspek')->insert([
            ['id_spbeaspek' => 1, 'flag_del' => 0],
        ]);
        DB::table('app_md_spbeindikator')->insert([
            ['id_spbeindikator' => 1, 'flag_del' => 0],
        ]);

        app(TalasDatabaseService::class)->flushRuntimeCache();

        $response = $this->get('/');

        $response->assertStatus(200);
        // 3 aplikasi + 3 website + 2 desa.id = 8 total layanan dinamis dari database simulasi
        $response->assertSee('Telusuri Direktori (8)');
        $response->assertSee('Rekapitulasi Layanan (8)');
        $response->assertSee('Sebaran 3 Aplikasi per Dimensi');
        $response->assertSee('Smart Economy');
        $response->assertSee('4,85');
        $response->assertSee('2018 (1)');
        $response->assertSee('2019 (1)');

        // Login options tetap terjaga sesuai konfigurasi portal (hanya 3 bidang admin)
        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('/<script id="talas-login-options-json" type="application\/json">(.*?)<\/script>/s', $html, $loginMatch));
        /** @var array<string, array{options: array<int, array{value: string, label: string}>}> $loginPayload */
        $loginPayload = json_decode(html_entity_decode($loginMatch[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(3, $loginPayload['admin']['options']);

        $this->assertSame(1, preg_match('/<script type="application\/json" id="talas-directory-data">(.*?)<\/script>/s', $html, $dirMatch));
        /** @var array<string, array<int, array<string, mixed>>> $dirPayload */
        $dirPayload = json_decode(html_entity_decode($dirMatch[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(2, $dirPayload['aplikasi']);
        $this->assertSame('DISKANAK', $dirPayload['aplikasi'][0]['instansi']);
        $this->assertSame(2, $dirPayload['aplikasi'][0]['jumlah']);
        $this->assertCount(3, $dirPayload['website']);
        $this->assertCount(2, $dirPayload['desaid']);
    }

    public function test_sync_command_synchronizes_instansi_metadata_idempotently_and_preserves_passwords_and_tickets(): void
    {
        $this->createMockLegacyTables();

        DB::table('app_md_instansi')->insert([
            [
                'id_instansi' => 11,
                'name_instansi' => 'DINKES',
                'comt_instansi' => 'Dinas Kesehatan',
                'type_instansi' => 'SKPD',
                'opd_web' => 'dinkes.bogorkab.go.id',
                'opd_oprnama' => 'Budi Santoso',
                'opd_oprtelp' => '081233344455',
                'opd_oprjab' => 'Pranata Komputer',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 1,
                'name_instansi' => 'BOGORKAB',
                'comt_instansi' => 'Pemerintah Kabupaten Bogor',
                'type_instansi' => 'PEMKAB',
                'opd_web' => 'bogorkab.go.id',
                'opd_oprnama' => 'Admin Pemkab',
                'opd_oprtelp' => '081211112222',
                'opd_oprjab' => 'Operator Utama',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 450,
                'name_instansi' => 'KELURAHAN CIBINONG [CIBINONG] ',
                'comt_instansi' => 'Kelurahan Cibinong Kecamatan Cibinong',
                'type_instansi' => 'KELURAHAN',
                'opd_web' => 'kel-cibinong.bogorkab.go.id',
                'opd_oprnama' => 'Operator Kelurahan',
                'opd_oprtelp' => '081277776666',
                'opd_oprjab' => 'Kasi Pelayanan',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 517,
                'name_instansi' => 'Korpri Kabupaten Bogor',
                'comt_instansi' => 'Korpri Kabupaten Bogor',
                'type_instansi' => 'LAINNYA',
                'opd_web' => 'korpri.bogorkab.go.id',
                'opd_oprnama' => '-',
                'opd_oprtelp' => '-',
                'opd_oprjab' => '-',
                'flag_del' => 0,
            ],
            [
                'id_instansi' => 518,
                'name_instansi' => 'BANKEU-KORWIL1',
                'comt_instansi' => 'Diskominfo Korwil 1',
                'type_instansi' => 'ADMIN',
                'opd_web' => '',
                'opd_oprnama' => 'Korwil 1',
                'opd_oprtelp' => '-',
                'opd_oprjab' => '-',
                'flag_del' => 0,
            ],
        ]);

        $pegawaiRole = Role::query()->create(['slug' => Role::PEGAWAI, 'name' => 'Operator Instansi']);
        $dinkesDept = Department::query()->create([
            'code' => 'SKPD-0009',
            'name' => 'DINKES',
            'location' => 'Pemkab Bogor',
            'is_active' => true,
        ]);
        $dinkesUser = User::query()->create([
            'role_id' => $pegawaiRole->id,
            'department_id' => $dinkesDept->id,
            'nip' => '199500000000000009',
            'name' => 'DINKES',
            'email' => 'dinkes@skpd.bogorkab.go.id',
            'phone' => '081200000009',
            'position' => 'Operator SKPD',
            'account_status' => User::STATUS_ACTIVE,
            'verified_at' => now(),
            'password' => Hash::make('custom-secret-pw'),
        ]);
        $category = Category::query()->create([
            'name' => 'Pendaftaran dan Perubahan Domain Bogorkab',
            'slug' => 'domain-bogorkab',
            'is_active' => true,
        ]);
        $ticket = Ticket::query()->create([
            'ticket_number' => 'HD-2026-00099',
            'user_id' => $dinkesUser->id,
            'department_id' => $dinkesDept->id,
            'category_id' => $category->id,
            'title' => 'Tiket Eksisting Harus Tetap Aman',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'priority' => Ticket::PRIORITY_MEDIUM,
            'status' => Ticket::STATUS_OPEN,
            'description' => 'Memastikan sinkronisasi tidak menghapus tiket yang sudah ada.',
        ]);

        $this->artisan('talas:sync-database')->assertSuccessful();
        $this->artisan('talas:sync-database')->assertSuccessful();

        $dinkesDept->refresh();
        $dinkesUser->refresh();

        $this->assertSame(11, $dinkesDept->legacy_instansi_id);
        $this->assertSame('SKPD', $dinkesDept->instansi_type);
        $this->assertSame('Dinas Kesehatan', $dinkesDept->full_name);
        $this->assertSame('dinkes.bogorkab.go.id', $dinkesDept->domain);
        $this->assertSame('081233344455', $dinkesUser->phone);
        $this->assertSame('Pranata Komputer - Budi Santoso', $dinkesUser->position);
        $this->assertTrue(Hash::check('custom-secret-pw', $dinkesUser->password));

        $this->assertDatabaseHas('departments', ['name' => 'BOGORKAB', 'instansi_type' => 'PEMKAB']);
        $this->assertDatabaseHas('departments', ['name' => 'KELURAHAN CIBINONG [CIBINONG]', 'instansi_type' => 'KELURAHAN']);
        $this->assertDatabaseHas('departments', ['name' => 'Korpri Kabupaten Bogor', 'instansi_type' => 'LAINNYA']);
        $this->assertDatabaseMissing('departments', ['name' => 'BANKEU-KORWIL1']);
        $this->assertDatabaseMissing('users', ['name' => 'BANKEU-KORWIL1']);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'title' => 'Tiket Eksisting Harus Tetap Aman']);
        $this->assertSame(4, Department::query()->count());
        $this->assertSame(4, User::query()->count());
    }

    public function test_snapshot_sync_service_generates_delta_migration_and_applies_changes_safely(): void
    {
        $this->createMockLegacyTables();

        DB::table('app_md_instansi')->insert([
            'id_instansi' => 2,
            'name_instansi' => 'DISKOMINFO',
            'comt_instansi' => 'Dinas Komunikasi dan Informatika',
            'type_instansi' => 'SKPD',
            'str_pswd' => 'RAHASIA123',
            'str_pswd_hsh' => 'HASHRAHASIA',
            'opd_web' => 'diskominfo.bogorkab.go.id',
            'flag_del' => 0,
        ]);

        DB::table('app_md_webdata')->insert([
            ['id_webdata' => 1, 'id_instansi' => 2, 'app_name' => 'SIAGA112', 'app_state' => 'Aktif', 'flag_del' => 0],
            ['id_webdata' => 2, 'id_instansi' => 2, 'app_name' => 'OLDAPP', 'app_state' => 'Tidak Aktif', 'flag_del' => 0],
        ]);

        $role = Role::query()->create(['slug' => Role::PEGAWAI, 'name' => 'Operator Instansi']);
        $dept = Department::query()->create(['code' => 'SKPD-0017', 'name' => 'DISKOMINFO', 'is_active' => true]);
        $user = User::query()->create([
            'role_id' => $role->id,
            'department_id' => $dept->id,
            'nip' => '199500000000000017',
            'name' => 'DISKOMINFO',
            'email' => 'diskominfo@skpd.bogorkab.go.id',
            'account_status' => User::STATUS_ACTIVE,
            'password' => Hash::make('custom-pw'),
        ]);

        $tempRoot = storage_path('framework/testing/talas_snapshot_test_'.uniqid('', true));
        $snapDir = $tempRoot.DIRECTORY_SEPARATOR.'snapshots';
        $migDir = $tempRoot.DIRECTORY_SEPARATOR.'migrations';

        try {
            $service = app(TalasSnapshotSyncService::class)->useDirectories($snapDir, $migDir);
            $baseline = $service->saveBaselineSnapshot();
            $this->assertFileExists($baseline['baseline_path']);

            $rawBaseline = (string) gzdecode((string) file_get_contents($baseline['baseline_path']));
            $this->assertStringNotContainsString('RAHASIA123', $rawBaseline);
            $this->assertStringNotContainsString('HASHRAHASIA', $rawBaseline);

            // Ubah data DB lokal: update baris 1, hapus baris 2, tambah baris 3, dan tambah kategori baru
            DB::table('app_md_webdata')->where('id_webdata', 1)->update(['app_name' => 'SIAGA112 V2']);
            DB::table('app_md_webdata')->where('id_webdata', 2)->delete();
            DB::table('app_md_webdata')->insert([
                'id_webdata' => 3,
                'id_instansi' => 2,
                'app_name' => 'NEWAPP',
                'app_state' => 'Aktif',
                'flag_del' => 0,
            ]);
            Category::query()->create(['name' => 'Layanan Baru', 'slug' => 'layanan-baru', 'is_active' => true]);

            $delta = $service->createDeltaMigration('ubah data webdata', false);
            $this->assertTrue($delta['has_changes']);
            $this->assertNotNull($delta['migration_path']);
            $this->assertNotNull($delta['delta_file']);
            $this->assertFileExists($delta['migration_path']);

            // Simulasikan database target milik teman yang baru berada di kondisi baseline lalu terapkan delta
            DB::table('app_md_webdata')->delete();
            Category::query()->where('slug', 'layanan-baru')->delete();
            $service->applyBaseline();
            $this->assertSame('SIAGA112', DB::table('app_md_webdata')->where('id_webdata', 1)->value('app_name'));

            $service->applyDeltaFile((string) $delta['delta_file']);

            $this->assertSame('SIAGA112 V2', DB::table('app_md_webdata')->where('id_webdata', 1)->value('app_name'));
            $this->assertNull(DB::table('app_md_webdata')->where('id_webdata', 2)->first());
            $this->assertSame('NEWAPP', DB::table('app_md_webdata')->where('id_webdata', 3)->value('app_name'));
            $this->assertDatabaseHas('categories', ['slug' => 'layanan-baru']);

            // Pastikan password dan kredensial lokal tidak tertimpa
            $user->refresh();
            $this->assertTrue(Hash::check('custom-pw', $user->password));
            $this->assertSame('RAHASIA123', DB::table('app_md_instansi')->where('id_instansi', 2)->value('str_pswd'));
        } finally {
            File::deleteDirectory($tempRoot);
        }
    }

    private function createMockLegacyTables(): void
    {
        Schema::create('app_md_instansi', function (Blueprint $table): void {
            $table->integer('id_instansi')->primary();
            $table->string('name_instansi')->nullable();
            $table->string('comt_instansi')->nullable();
            $table->string('type_instansi')->nullable();
            $table->string('str_pswd')->nullable();
            $table->string('str_pswd_hsh')->nullable();
            $table->string('opd_web')->nullable();
            $table->string('opd_oprnama')->nullable();
            $table->string('opd_oprtelp')->nullable();
            $table->string('opd_oprjab')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_webdata', function (Blueprint $table): void {
            $table->integer('id_webdata')->primary();
            $table->integer('id_instansi');
            $table->string('app_name')->nullable();
            $table->string('app_smartcity')->nullable();
            $table->string('app_host')->nullable();
            $table->string('app_state')->nullable();
            $table->string('app_laypemdi')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_pmd_assesment', function (Blueprint $table): void {
            $table->integer('id_assesment')->primary();
            $table->integer('id_webdata');
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_kec', function (Blueprint $table): void {
            $table->integer('id_kec')->primary();
            $table->string('name_kec')->nullable();
        });

        Schema::create('app_md_kel', function (Blueprint $table): void {
            $table->integer('id_kel')->primary();
            $table->string('name_kel')->nullable();
        });

        Schema::create('app_dat_webdesa', function (Blueprint $table): void {
            $table->integer('id_webdesa')->primary();
            $table->integer('id_kec');
            $table->integer('id_kel');
            $table->string('web_addr')->nullable();
            $table->integer('reg_thn')->nullable();
            $table->string('web_form')->nullable();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_spbedomain', function (Blueprint $table): void {
            $table->integer('id_spbedomain')->primary();
            $table->decimal('val_spbedomain', 6, 2)->default(0);
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_spbeaspek', function (Blueprint $table): void {
            $table->integer('id_spbeaspek')->primary();
            $table->tinyInteger('flag_del')->default(0);
        });

        Schema::create('app_md_spbeindikator', function (Blueprint $table): void {
            $table->integer('id_spbeindikator')->primary();
            $table->tinyInteger('flag_del')->default(0);
        });
    }
}
