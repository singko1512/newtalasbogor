<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AplikasiLookupSeeder;
use Database\Seeders\TalasHelpdeskSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function test_staff_can_create_edit_update_and_delete_bogorkab_emails_with_database_dropdowns(): void
    {
        $this->seedLegacyAdminTables();
        $petugas = User::query()->where('name', 'INFRASTRUKTUR TEKNOLOGI')->firstOrFail();

        $this->actingAs($petugas, 'staff');

        // 1. Halaman index menampilkan tombol + Tambah Email di baris filter (tanpa Filter/Reset dan tanpa strip atas) + pop-up tersembunyi default
        $indexResponse = $this->get(route('staff.emails.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('+ Tambah Email');
        $indexResponse->assertDontSee('Tampilkan Form');
        $indexResponse->assertDontSee('>Filter</button>', false);
        $indexResponse->assertDontSee('>Reset</a>', false);
        $indexResponse->assertSee('fixed inset-0 z-50 hidden', false);
        $indexResponse->assertSee('TAMBAH EMAIL');
        $indexResponse->assertSee('DESKRIPSI');
        $indexResponse->assertSee('KETERANGAN');
        $indexResponse->assertSee('DINAS BARU TANPA DOMAIN (SKPD)');
        $indexResponse->assertSee('III/C - Penata');
        $indexResponse->assertSee('III/D - Penata Tingkat I');

        // 2. Create (POST /staff/emails) lengkap + pertahankan filter instansi
        $storeResponse = $this->post(route('staff.emails.store'), [
            '_filter_instansi_id' => 2,
            'id_instansi' => 2,
            'data_name' => 'Siti Aminah',
            'data_mail' => 'Siti.Aminah@bogorkab.go.id',
            'data_nip' => '199002022020122001',
            'data_nik' => '3201029988776655',
            'id_golongan' => 12,
            'data_jab' => 'Analis Sistem Informasi',
            'data_phone' => '081398765432',
            'comt_maildata' => 'Akun dinas aktif',
        ]);
        $storeResponse->assertRedirect(route('staff.emails.index', ['instansi_id' => 2]));
        $storeResponse->assertSessionHas('success');

        $created = DB::table('app_md_maildata')
            ->where('data_mail', 'siti.aminah@bogorkab.go.id')
            ->first();
        $this->assertNotNull($created);
        $this->assertSame(51, (int) $created->id_maildata);
        $this->assertSame(2, (int) $created->id_instansi);
        $this->assertSame('Siti Aminah', $created->data_name);
        $this->assertSame('199002022020122001', $created->data_nip);
        $this->assertSame('3201029988776655', $created->data_nik);
        $this->assertSame(12, (int) $created->id_golongan);
        $this->assertSame('Analis Sistem Informasi', $created->data_jab);
        $this->assertSame('081398765432', $created->data_phone);
        $this->assertSame('Akun dinas aktif', $created->comt_maildata);
        $this->assertSame(0, (int) $created->flag_del);

        // 3. Create dengan field opsional kosong (golongan fallback ke '-') dan domain lainnya
        $minimalResponse = $this->post(route('staff.emails.store'), [
            'id_instansi' => 4,
            'data_name' => 'Operator Kecamatan',
            'data_mail' => 'operator.kec@gmail.com',
            'data_nip' => '',
            'data_nik' => '',
            'id_golongan' => '',
            'data_jab' => '',
            'data_phone' => '',
            'comt_maildata' => '',
        ]);
        $minimalResponse->assertRedirect(route('staff.emails.index'));
        $minimalCreated = DB::table('app_md_maildata')
            ->where('data_mail', 'operator.kec@gmail.com')
            ->first();
        $this->assertNotNull($minimalCreated);
        $this->assertSame(17, (int) $minimalCreated->id_golongan);
        $this->assertSame('-', $minimalCreated->data_nip);
        $this->assertSame('-', $minimalCreated->data_nik);
        $this->assertSame('-', $minimalCreated->data_jab);
        $this->assertSame('-', $minimalCreated->data_phone);
        $this->assertSame('-', $minimalCreated->comt_maildata);

        // 3b. Filter kontekstual: memilih Instansi = 2 menyaring tabel serta opsi Golongan & Domain yang relevan, sedangkan KPI ringkasan atas tetap global
        $filteredByInstansi = $this->get(route('staff.emails.index', ['instansi_id' => 2]));
        $filteredByInstansi->assertOk();
        $filteredByInstansi->assertSee('BUDI SANTOSO');
        $filteredByInstansi->assertSee('Siti Aminah');
        $filteredByInstansi->assertDontSee('Operator Kecamatan');
        // Di instansi 2 (hanya @bogorkab.go.id), opsi Domain Lainnya tidak muncul di filter Domain Email
        $filteredByInstansi->assertViewHas('dataset', function (array $dataset): bool {
            $domainValues = collect($dataset['domain_options'])->pluck('value')->all();

            return $dataset['rows']->total() === 2
                && $dataset['summary']['total'] === 3
                && $dataset['summary']['instansi_count'] === 2
                && $domainValues === ['bogorkab'];
        });

        // Memilih Golongan = 12 menyaring tabel dan opsi Instansi pada filter hanya menyisakan DISKOMINFO UJI, KPI ringkasan tetap global
        $filteredByGolongan = $this->get(route('staff.emails.index', ['golongan_id' => 12]));
        $filteredByGolongan->assertOk();
        $filteredByGolongan->assertSee('Siti Aminah');
        $filteredByGolongan->assertDontSee('BUDI SANTOSO');
        $filteredByGolongan->assertViewHas('dataset', function (array $dataset): bool {
            $instansiNames = collect($dataset['instansi_options'])->pluck('name')->all();

            return $dataset['rows']->total() === 1
                && $dataset['summary']['total'] === 3
                && $instansiNames === ['DISKOMINFO UJI'];
        });

        // 4. Edit view prefill (?edit=51) otomatis membuka pop-up modal (class flex)
        $editPage = $this->get(route('staff.emails.index', ['edit' => 51]));
        $editPage->assertOk();
        $editPage->assertSee('fixed inset-0 z-50 flex', false);
        $editPage->assertSee('EDIT EMAIL');
        $editPage->assertSee('Siti Aminah');
        $editPage->assertSee('3201029988776655');

        // 5. Update validasi gagal menjaga _edit_id
        $invalidUpdate = $this->from(route('staff.emails.index', ['edit' => 51]))
            ->put(route('staff.emails.update', 51), [
                '_edit_id' => 51,
                'id_instansi' => 3,
                'data_name' => 'Siti Aminah',
                'data_mail' => 'bukan-email-valid',
            ]);
        $invalidUpdate->assertRedirect(route('staff.emails.index', ['edit' => 51]));
        $invalidUpdate->assertSessionHasErrors('data_mail');

        // 6. Update (PUT /staff/emails/51)
        $updateResponse = $this->put(route('staff.emails.update', 51), [
            '_edit_id' => 51,
            'id_instansi' => 3,
            'data_name' => 'Siti Aminah M.Kom',
            'data_mail' => 'siti.aminah@bogorkab.go.id',
            'data_nip' => '199002022020122001',
            'data_nik' => '3201029988776655',
            'id_golongan' => 11,
            'data_jab' => 'Pranata Komputer Ahli Muda',
            'data_phone' => '081300001111',
            'comt_maildata' => 'Diperbarui ke Dinas Baru',
        ]);
        $updateResponse->assertRedirect(route('staff.emails.index'));
        $updateResponse->assertSessionHas('success');

        $updated = DB::table('app_md_maildata')->where('id_maildata', 51)->first();
        $this->assertNotNull($updated);
        $this->assertSame(3, (int) $updated->id_instansi);
        $this->assertSame('Siti Aminah M.Kom', $updated->data_name);
        $this->assertSame(11, (int) $updated->id_golongan);
        $this->assertSame('Pranata Komputer Ahli Muda', $updated->data_jab);

        // 7. Delete (DELETE /staff/emails/51) menghapus permanen baris di app_md_maildata
        $deleteResponse = $this->delete(route('staff.emails.destroy', 51));
        $deleteResponse->assertRedirect(route('staff.emails.index'));
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('app_md_maildata', ['id_maildata' => 51]);

        $afterDeletePage = $this->get(route('staff.emails.index', ['search' => 'siti.aminah']));
        $afterDeletePage->assertOk();
        $afterDeletePage->assertDontSee('siti.aminah@bogorkab.go.id');
    }

    public function test_non_staff_cannot_mutate_bogorkab_emails(): void
    {
        $this->seedLegacyAdminTables();
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();

        $payload = [
            'id_instansi' => 2,
            'data_name' => 'Unauthorized',
            'data_mail' => 'unauthorized@bogorkab.go.id',
        ];

        $this->actingAs($operator, 'pegawai');
        $this->post(route('staff.emails.store'), $payload)->assertRedirect(route('login'));
        $this->put(route('staff.emails.update', 50), $payload)->assertRedirect(route('login'));
        $this->delete(route('staff.emails.destroy', 50))->assertRedirect(route('login'));

        $this->actingAs($operator, 'web');
        $this->post(route('staff.emails.store'), $payload)->assertForbidden();
        $this->put(route('staff.emails.update', 50), $payload)->assertForbidden();
        $this->delete(route('staff.emails.destroy', 50))->assertForbidden();

        $this->assertSame(0, (int) DB::table('app_md_maildata')->where('id_maildata', 50)->value('flag_del'));
        $this->assertDatabaseMissing('app_md_maildata', ['data_mail' => 'unauthorized@bogorkab.go.id']);
    }

    public function test_staff_can_create_edit_update_and_delete_website_instansi_per_category(): void
    {
        $this->seedLegacyAdminTables();
        $petugas = User::query()->where('name', 'INFRASTRUKTUR TEKNOLOGI')->firstOrFail();

        $this->actingAs($petugas, 'staff');

        // 1. Website Dinas: tombol + Tambah Website tampil di baris filter, tanpa Jalankan Query/Reset, dan tanpa field Data Email
        $dinasPage = $this->get(route('staff.websites.category', 'dinas'));
        $dinasPage->assertOk();
        $dinasPage->assertSee('+ Tambah Website');
        $dinasPage->assertDontSee('Jalankan Query');
        $dinasPage->assertDontSee('>Reset</a>', false);
        $dinasPage->assertSee('fixed inset-0 z-50 hidden', false);
        $dinasPage->assertSee('TAMBAH WEBSITE DINAS');
        $dinasPage->assertSee('Jumlah Konten');
        $dinasPage->assertDontSee('Golongan');
        $dinasPage->assertDontSee('Nama</label>', false);

        // 1b. Ringkasan 5 KPI tetap menampilkan total kategori walaupun tabel difilter (domain_status=belum menyaring rows saja)
        $filteredEmpty = $this->get(route('staff.websites.category', ['kategori' => 'dinas', 'domain_status' => 'belum']));
        $filteredEmpty->assertOk();
        $filteredEmpty->assertViewHas('dataset', function (array $dataset): bool {
            return $dataset['rows']->total() === 1
                && $dataset['summary']['total'] === 2
                && $dataset['summary']['with_domain'] === 1
                && $dataset['summary']['without_domain'] === 1
                && $dataset['summary']['total_konten'] === 120;
        });

        // 2. Create Website Dinas (POST /staff/websites/dinas) + pertahankan filter
        $storeDinas = $this->post(route('staff.websites.store', 'dinas'), [
            '_filter_domain_status' => 'terdaftar',
            'name_instansi' => 'DINSOS UJI',
            'comt_instansi' => 'Dinas Sosial Kabupaten Bogor',
            'opd_web' => 'https://dinsos.bogorkab.go.id/',
            'opd_oprnama' => 'Ahmad Fauzi',
            'opd_oprjab' => 'Pranata Komputer',
            'opd_oprtelp' => '081277778888',
            'opd_webnote' => 'Aktif beroperasi',
            'jum_konten' => 45,
            'jum_inovasi' => 3,
            'last_update' => '2026-12-10',
            'portal_password' => 'dinsos-secret',
        ]);
        $storeDinas->assertRedirect(route('staff.websites.category', ['kategori' => 'dinas', 'domain_status' => 'terdaftar']));
        $storeDinas->assertSessionHas('success');

        $createdDinas = DB::table('app_md_instansi')->where('name_instansi', 'DINSOS UJI')->first();
        $this->assertNotNull($createdDinas);
        $this->assertSame(8, (int) $createdDinas->id_instansi);
        $this->assertSame('SKPD', $createdDinas->type_instansi);
        $this->assertSame('dinsos.bogorkab.go.id', $createdDinas->opd_web);
        $this->assertSame(45, (int) $createdDinas->jum_konten);
        $this->assertSame(3, (int) $createdDinas->jum_inovasi);
        $this->assertSame(0, (int) $createdDinas->flag_del);
        $originalHash = (string) $createdDinas->str_pswd_hsh;
        $this->assertTrue(Hash::check('dinsos-secret', $originalHash));

        // 3. Edit view (?edit=8) membuka modal & tidak membocorkan password hash
        $editDinas = $this->get(route('staff.websites.category', ['kategori' => 'dinas', 'edit' => 8]));
        $editDinas->assertOk();
        $editDinas->assertSee('fixed inset-0 z-50 flex', false);
        $editDinas->assertSee('EDIT WEBSITE DINAS');
        $editDinas->assertSee('DINSOS UJI');
        $editDinas->assertDontSee($originalHash);

        // 4. Update tanpa mengisi portal_password menjaga hash login lama tetap utuh
        $updateDinas = $this->put(route('staff.websites.update', ['kategori' => 'dinas', 'instansiId' => 8]), [
            'name_instansi' => 'DINSOS UJI V2',
            'comt_instansi' => 'Dinas Sosial Pemkab Bogor',
            'opd_web' => 'dinsos-v2.bogorkab.go.id',
            'opd_oprnama' => 'Ahmad Fauzi',
            'opd_oprjab' => 'Analis Sistem',
            'opd_oprtelp' => '081200009999',
            'opd_webnote' => 'Domain baru aktif',
            'jum_konten' => 60,
            'jum_inovasi' => 4,
            'portal_password' => '',
        ]);
        $updateDinas->assertRedirect(route('staff.websites.category', 'dinas'));

        $updatedDinas = DB::table('app_md_instansi')->where('id_instansi', 8)->first();
        $this->assertNotNull($updatedDinas);
        $this->assertSame('DINSOS UJI V2', $updatedDinas->name_instansi);
        $this->assertSame('dinsos-v2.bogorkab.go.id', $updatedDinas->opd_web);
        $this->assertSame(60, (int) $updatedDinas->jum_konten);
        $this->assertSame($originalHash, $updatedDinas->str_pswd_hsh);

        // 5. Hapus permanen Website Dinas (DELETE FROM app_md_instansi)
        $deleteDinas = $this->delete(route('staff.websites.destroy', ['kategori' => 'dinas', 'instansiId' => 8]));
        $deleteDinas->assertRedirect(route('staff.websites.category', 'dinas'));
        $this->assertDatabaseMissing('app_md_instansi', ['id_instansi' => 8]);

        // 6. Website Desa: menampilkan field Kecamatan/Desa + Tahun Registrasi & Platform (tanpa field form Jumlah Konten) + sinkronisasi app_dat_webdesa
        $desaPage = $this->get(route('staff.websites.category', 'desa'));
        $desaPage->assertOk();
        $desaPage->assertSee('TAMBAH WEBSITE DESA');
        $desaPage->assertSee('Tahun Registrasi');
        $desaPage->assertSee('Platform Website');
        $desaPage->assertSee('id="website-form-regthn"', false);
        $desaPage->assertDontSee('id="website-form-konten"', false);

        DB::table('app_md_kel')->insert(['id_kel' => 21, 'id_kec' => 10, 'name_kel' => 'CIPEUJEUH']);
        $storeDesa = $this->post(route('staff.websites.store', 'desa'), [
            'name_instansi' => 'DESA CIPEUJEUH UJI',
            'opd_web' => 'cipeujeuh-uji.desa.id',
            'idx_kec' => 10,
            'idx_kel' => 21,
            'opd_oprnama' => 'Operator Desa',
            'reg_thn' => 2026,
            'web_form' => 'SIDEKA-NG',
        ]);
        $storeDesa->assertRedirect(route('staff.websites.category', 'desa'));

        $this->assertDatabaseHas('app_md_instansi', [
            'name_instansi' => 'DESA CIPEUJEUH UJI',
            'type_instansi' => 'DESA',
            'opd_web' => 'cipeujeuh-uji.desa.id',
            'idx_kec' => 10,
            'idx_kel' => 21,
            'flag_del' => 0,
        ]);
        $this->assertDatabaseHas('app_dat_webdesa', [
            'id_kec' => 10,
            'id_kel' => 21,
            'web_addr' => 'cipeujeuh-uji.desa.id',
            'reg_thn' => 2026,
            'web_form' => 'SIDEKA-NG',
        ]);

        // 7. Hapus permanen Website Desa juga menghapus pasangan barisnya di app_md_instansi & app_dat_webdesa
        $desaId = (int) DB::table('app_md_instansi')
            ->where('name_instansi', 'DESA CIPEUJEUH UJI')
            ->value('id_instansi');
        $deleteDesa = $this->delete(route('staff.websites.destroy', ['kategori' => 'desa', 'instansiId' => $desaId]));
        $deleteDesa->assertRedirect(route('staff.websites.category', 'desa'));
        $this->assertDatabaseMissing('app_md_instansi', ['id_instansi' => $desaId]);
        $this->assertDatabaseMissing('app_dat_webdesa', ['id_kec' => 10, 'id_kel' => 21]);
    }

    public function test_non_staff_cannot_mutate_website_instansi(): void
    {
        $this->seedLegacyAdminTables();
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();

        $payload = [
            'name_instansi' => 'DISKOMINFO PALSU',
            'opd_web' => 'palsu.bogorkab.go.id',
        ];

        $this->actingAs($operator, 'pegawai');
        $this->post(route('staff.websites.store', 'dinas'), $payload)->assertRedirect(route('login'));
        $this->put(route('staff.websites.update', ['kategori' => 'dinas', 'instansiId' => 2]), $payload)->assertRedirect(route('login'));
        $this->delete(route('staff.websites.destroy', ['kategori' => 'dinas', 'instansiId' => 2]))->assertRedirect(route('login'));

        $this->actingAs($operator, 'web');
        $this->post(route('staff.websites.store', 'dinas'), $payload)->assertForbidden();
        $this->put(route('staff.websites.update', ['kategori' => 'dinas', 'instansiId' => 2]), $payload)->assertForbidden();
        $this->delete(route('staff.websites.destroy', ['kategori' => 'dinas', 'instansiId' => 2]))->assertForbidden();

        $this->assertSame(0, (int) DB::table('app_md_instansi')->where('id_instansi', 2)->value('flag_del'));
        $this->assertDatabaseMissing('app_md_instansi', ['name_instansi' => 'DISKOMINFO PALSU']);
    }

    public function test_staff_can_create_edit_update_and_delete_aplikasi_with_connected_combos(): void
    {
        $this->seedLegacyAdminTables();
        Schema::create('app_pmd_lookup', function (Blueprint $table): void {
            $table->integer('id_lookup')->primary();
            $table->string('code_lookup');
            $table->string('value_lookup');
            $table->integer('order_lookup');
            $table->integer('id_user');
            $table->dateTime('tgl_data');
            $table->tinyInteger('flag_del');
        });
        $this->seed(AplikasiLookupSeeder::class);
        DB::table('app_pmd_lookup')->insert([
            'id_lookup' => 1000,
            'code_lookup' => 'APP_SMARTCITY',
            'value_lookup' => 'Inactive Smartcity',
            'order_lookup' => 99,
            'id_user' => 1,
            'tgl_data' => '2025-01-01 00:00:00',
            'flag_del' => 1,
        ]);
        $lookupId = static fn (string $code, string $value): int => (int) DB::table('app_pmd_lookup')
            ->where('code_lookup', $code)
            ->where('value_lookup', $value)
            ->where('flag_del', 0)
            ->value('id_lookup');

        DB::table('app_md_instansi')->insert([
            'id_instansi' => 99,
            'name_instansi' => 'ADMIN-APTIKA',
            'type_instansi' => 'ADMIN',
            'opd_web' => '-',
            'flag_del' => 0,
        ]);

        $petugas = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $this->actingAs($petugas, 'staff');

        // 1. Halaman Data Aplikasi menampilkan tombol + Tambah Aplikasi, auto-filter (tanpa Terapkan Filter & Reset), modal CRUD & semua blok Gambar 2, tanpa ADMIN di dropdown Instansi
        $indexResponse = $this->get(route('staff.aplikasi.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('+ Tambah Aplikasi');
        $indexResponse->assertDontSee('>Terapkan Filter</button>', false);
        $indexResponse->assertDontSee('>Reset</a>', false);
        $indexResponse->assertSee('id="aplikasi-crud-modal"', false);
        $indexResponse->assertSee('TAMBAH APLIKASI');
        $indexResponse->assertSee('DESKRIPSI');
        $indexResponse->assertSee('IMPLEMENTASI');
        $indexResponse->assertSee('FASILITAS');
        $indexResponse->assertSee('KONTAK');
        $indexResponse->assertSee('Kategori Smartcity');
        $indexResponse->assertSee('Arsitektur SPBE');
        $indexResponse->assertSee('<option value="'.$lookupId('APP_SIASPBE', '-').'" selected>-</option>', false);
        $indexResponse->assertSee('Layanan PEMDI');
        $indexResponse->assertSee('Tindak Lanjut');
        $indexResponse->assertSee('Fitur Aplikasi');
        $indexResponse->assertSee('Interface');
        $indexResponse->assertViewHas('dataset', function (array $dataset): bool {
            $instansiNames = collect($dataset['form_options']['instansi'])->pluck('name')->all();

            return ! in_array('ADMIN-APTIKA', $instansiNames, true)
                && in_array('DISKOMINFO UJI', $instansiNames, true)
                && collect($dataset['form_options']['app_mode'])->pluck('value')->all() === ['Website', 'Mobile', 'Dekstop', 'Lainnya']
                && $dataset['form_options']['app_host'][4]['value'] === 'Colocation Data Center'
                && in_array('Smart Governance', collect($dataset['form_options']['app_smartcity'])->pluck('value')->all(), true)
                && ! in_array('Inactive Smartcity', collect($dataset['form_options']['app_smartcity'])->pluck('value')->all(), true)
                && in_array('01.01 Aplikasi Layanan Publik', collect($dataset['form_options']['app_siaspbe'])->pluck('value')->all(), true)
                && in_array('RUNNING APPLICATION', collect($dataset['form_options']['app_tindaklanjut'])->pluck('value')->all(), true)
                && $dataset['lookup_options_ready'];
        });

        // 2. Validasi menolak instansi ADMIN dan pilihan combo tidak sah
        $invalidInstansi = $this->from(route('staff.aplikasi.index'))
            ->post(route('staff.aplikasi.store'), [
                'id_instansi' => 99,
                'app_name' => 'Aplikasi Tidak Sah',
                'app_smartcity' => 999999,
                'app_state' => $lookupId('APP_MODE', 'Website'),
                'mod_crud' => [$lookupId('MOD_API', 'vs Aplikasi Pusat')],
            ]);
        $invalidInstansi->assertRedirect(route('staff.aplikasi.index'));
        $invalidInstansi->assertSessionHasErrors(['id_instansi', 'app_smartcity', 'app_state', 'mod_crud.0']);

        // 3. Create (POST /staff/aplikasi) lengkap dengan seluruh combo + checkbox Fitur & Interface
        $storeResponse = $this->post(route('staff.aplikasi.store'), [
            '_filter_instansi_id' => 1,
            'id_instansi' => 1,
            'app_name' => 'Portal Layanan Terpadu',
            'app_desc' => 'Portal layanan satu pintu Pemkab Bogor',
            'app_year' => 2026,
            'app_dev' => 'Diskominfo Bogor',
            'app_web' => 'https://portal.bogorkab.go.id/',
            'app_smartcity' => $lookupId('APP_SMARTCITY', 'Smart Governance'),
            'app_siaspbe' => $lookupId('APP_SIASPBE', '01.01 Aplikasi Layanan Publik'),
            'app_laypemdi' => $lookupId('APP_LAYPEMDI', 'LAYANAN PRIORITAS'),
            'app_anggaran' => $lookupId('APP_ANGGARAN', 'APBD'),
            'app_mode' => $lookupId('APP_MODE', 'Website'),
            'app_host' => $lookupId('APP_HOST', 'Server Diskominfo'),
            'app_ip' => '103.180.125.148',
            'app_state' => $lookupId('APP_STATE', 'Aktif'),
            'app_user' => $lookupId('APP_USER', 'Publik/Masyarakat'),
            'mod_apptype' => $lookupId('MOD_APPTYPE', 'Pelayanan Publik'),
            'app_tindaklanjut' => $lookupId('APP_TINDAKLANJUT', 'RUNNING APPLICATION'),
            'mod_crud' => [
                $lookupId('MOD_CRUD', 'Login'),
                $lookupId('MOD_CRUD', 'Tambah Data'),
                $lookupId('MOD_CRUD', 'Approval'),
            ],
            'mod_api' => [
                $lookupId('MOD_API', 'vs Aplikasi Pusat'),
                $lookupId('MOD_API', 'vs Aplikasi Dinas Lain'),
            ],
            'pic_name' => 'Andi Wijaya',
            'pic_hp' => '081211112222',
            'comt_webdata' => 'Sudah terhubung SSO',
        ]);
        $storeResponse->assertRedirect(route('staff.aplikasi.index', ['instansi_id' => 1]));
        $storeResponse->assertSessionHas('success');
        $this->get(route('staff.aplikasi.index', ['instansi_id' => 1]))
            ->assertOk()
            ->assertSee('Portal Layanan Terpadu');

        $created = DB::table('app_md_webdata')->where('app_name', 'Portal Layanan Terpadu')->first();
        $this->assertNotNull($created);
        $this->assertSame(12, (int) $created->id_webdata);
        $this->assertSame(1, (int) $created->id_instansi);
        $this->assertSame('portal.bogorkab.go.id', $created->app_web);
        $this->assertSame('01.01 Aplikasi Layanan Publik', $created->app_siaspbe);
        $this->assertSame('Login;Tambah Data;Approval;', $created->mod_crud);
        $this->assertSame('vs Aplikasi Pusat;vs Aplikasi Dinas Lain;', $created->mod_api);
        $this->assertSame(0, (int) $created->flag_del);

        // 4. Filter kontekstual: filter host="Server Dinas" menyaring tabel & opsi status ("Tidak Aktif"), sedangkan 6 KPI atas tetap global
        $filteredByHost = $this->get(route('staff.aplikasi.index', ['host' => 'Server Dinas']));
        $filteredByHost->assertOk();
        $filteredByHost->assertSee('APLIKASI NONAKTIF UJI');
        $filteredByHost->assertDontSee('Portal Layanan Terpadu');
        $filteredByHost->assertViewHas('dataset', function (array $dataset): bool {
            return $dataset['rows']->total() === 1
                && $dataset['summary']['total'] === 3
                && $dataset['summary']['aktif'] === 2
                && $dataset['summary']['nonaktif'] === 1
                && $dataset['options']['states'] === ['Tidak Aktif'];
        });

        // 5. Mode Edit (?edit=12) otomatis membuka pop-up modal dengan nilai terisi & checkbox tercentang
        $editResponse = $this->get(route('staff.aplikasi.index', ['edit' => 12]));
        $editResponse->assertOk();
        $editResponse->assertSee('EDIT APLIKASI');
        $editResponse->assertSee('Portal Layanan Terpadu');
        $editResponse->assertSee('Sudah terhubung SSO');
        $this->assertMatchesRegularExpression(
            '/name="mod_crud\[\]"\s+value="'.$lookupId('MOD_CRUD', 'Login').'"\s+checked/',
            $editResponse->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/name="mod_api\[\]"\s+value="'.$lookupId('MOD_API', 'vs Aplikasi Pusat').'"\s+data-aplikasi-interface-checkbox\s+checked/',
            $editResponse->getContent()
        );

        // 6. Update (PUT /staff/aplikasi/12)
        $updateResponse = $this->put(route('staff.aplikasi.update', 12), [
            '_edit_id' => 12,
            'id_instansi' => 2,
            'app_name' => 'Portal Layanan Terpadu V2',
            'app_desc' => 'Versi pembaruan',
            'app_year' => 2026,
            'app_dev' => 'Diskominfo Bogor',
            'app_web' => 'portalv2.bogorkab.go.id',
            'app_smartcity' => $lookupId('APP_SMARTCITY', 'Smart Society'),
            'app_siaspbe' => $lookupId('APP_SIASPBE', '01.02 Aplikasi Administrasi Pemerintahan'),
            'app_laypemdi' => $lookupId('APP_LAYPEMDI', 'LAYANAN INSTANSIONAL'),
            'app_anggaran' => $lookupId('APP_ANGGARAN', 'NON APBD'),
            'app_mode' => $lookupId('APP_MODE', 'Mobile'),
            'app_host' => $lookupId('APP_HOST', 'Hosting Lainnya'),
            'app_ip' => '10.20.30.40',
            'app_state' => $lookupId('APP_STATE', 'Tidak Aktif'),
            'app_user' => $lookupId('APP_USER', 'Lingkup Dinas'),
            'mod_apptype' => $lookupId('MOD_APPTYPE', 'Administrasi Pemerintahan'),
            'app_tindaklanjut' => $lookupId('APP_TINDAKLANJUT', 'EVALUATE / HOLD'),
            'mod_crud' => [
                $lookupId('MOD_CRUD', 'Login'),
                $lookupId('MOD_CRUD', 'Cetak'),
            ],
            'mod_api' => [$lookupId('MOD_API', 'Tidak Ada Interface')],
            'pic_name' => 'Budi Santoso',
            'pic_hp' => '081355556666',
            'comt_webdata' => 'Evaluasi berkala',
        ]);
        $updateResponse->assertRedirect(route('staff.aplikasi.index'));
        $updateResponse->assertSessionHas('success');

        $updated = DB::table('app_md_webdata')->where('id_webdata', 12)->first();
        $this->assertNotNull($updated);
        $this->assertSame(2, (int) $updated->id_instansi);
        $this->assertSame('Portal Layanan Terpadu V2', $updated->app_name);
        $this->assertSame('Smart Society', $updated->app_smartcity);
        $this->assertSame('Login;Cetak;', $updated->mod_crud);
        $this->assertSame('Tidak Ada Interface;', $updated->mod_api);

        // 7. Delete (DELETE /staff/aplikasi/12) menghapus permanen baris di app_md_webdata
        $deleteResponse = $this->delete(route('staff.aplikasi.destroy', 12));
        $deleteResponse->assertRedirect(route('staff.aplikasi.index'));
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('app_md_webdata', ['id_webdata' => 12]);
        $this->get(route('staff.aplikasi.index', ['search' => 'Portal Layanan Terpadu V2']))
            ->assertOk()
            ->assertDontSee('portalv2.bogorkab.go.id');
    }

    public function test_skpd_operator_manages_only_their_instansi_records_and_admin_can_see_new_entries(): void
    {
        $this->seedLegacyAdminTables();
        Schema::create('app_pmd_lookup', function (Blueprint $table): void {
            $table->integer('id_lookup')->primary();
            $table->string('code_lookup');
            $table->string('value_lookup');
            $table->integer('order_lookup');
            $table->integer('id_user');
            $table->dateTime('tgl_data');
            $table->tinyInteger('flag_del');
        });
        $this->seed(AplikasiLookupSeeder::class);

        DB::table('app_md_instansi')->insert([
            ['id_instansi' => 8, 'name_instansi' => 'DINKES UJI', 'type_instansi' => 'SKPD', 'flag_del' => 0],
            ['id_instansi' => 9, 'name_instansi' => 'BAPPENDA UJI', 'type_instansi' => 'SKPD', 'flag_del' => 0],
        ]);
        DB::table('app_md_webdata')->insert([
            ['id_webdata' => 90, 'id_instansi' => 8, 'app_name' => 'Aplikasi Milik Dinkes', 'flag_del' => 0],
            ['id_webdata' => 91, 'id_instansi' => 9, 'app_name' => 'Aplikasi Milik Bappenda', 'flag_del' => 0],
        ]);
        DB::table('app_md_maildata')->insert([
            [
                'id_maildata' => 80,
                'id_instansi' => 8,
                'data_name' => 'Email Milik Dinkes',
                'data_nip' => '198801012015031001',
                'data_nik' => '3201011234560001',
                'id_golongan' => 11,
                'data_jab' => 'Pengelola Email',
                'data_mail' => 'dinkes.uji@bogorkab.go.id',
                'data_phone' => '081234567801',
                'flag_del' => 0,
            ],
            [
                'id_maildata' => 81,
                'id_instansi' => 9,
                'data_name' => 'Email Milik Bappenda',
                'data_nip' => '198801012015031002',
                'data_nik' => '3201011234560002',
                'id_golongan' => 11,
                'data_jab' => 'Pengelola Email',
                'data_mail' => 'bappenda.uji@bogorkab.go.id',
                'data_phone' => '081234567802',
                'flag_del' => 0,
            ],
        ]);

        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $operator->department->update([
            'legacy_instansi_id' => 8,
            'instansi_type' => 'SKPD',
        ]);
        $this->actingAs($operator, 'pegawai');

        $dashboard = $this->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertSee('Data Aplikasi')
            ->assertSee('Data Email');
        $dashboard
            ->assertViewHas('applicationsCount', 1)
            ->assertViewHas('emailsCount', 1)
            ->assertViewHas('canManageApplications', true)
            ->assertSee(route('pegawai.aplikasi.index'))
            ->assertSee(route('pegawai.aplikasi.index', ['create' => 1]))
            ->assertSee(route('pegawai.emails.index'));

        $this->get(route('pegawai.emails.index'))
            ->assertOk()
            ->assertSee('Email Milik Dinkes')
            ->assertDontSee('Email Milik Bappenda')
            ->assertSee('Total Email Instansi')
            ->assertDontSee('Instansi Tercakup')
            ->assertDontSee('3201011234560001')
            ->assertViewHas('dataset', fn (array $dataset): bool => $dataset['summary']['total'] === 1
                && $dataset['rows']->total() === 1);

        $this->get(route('pegawai.emails.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('Nama Pemilik Email')
            ->assertSee('Simpan Email')
            ->assertDontSee('Total Email Instansi')
            ->assertDontSee('Email Milik Dinkes');

        $this->get(route('pegawai.emails.index', ['edit' => 81]))->assertNotFound();

        $this->post(route('pegawai.emails.store'), [
            'id_instansi' => 9,
            'data_name' => 'Email Baru Dinkes',
            'data_mail' => 'email.baru.dinkes@bogorkab.go.id',
            'data_nip' => '198801012015031003',
            'data_nik' => '3201011234560003',
            'id_golongan' => 11,
            'data_jab' => 'Pengelola Email',
            'data_phone' => '081234567803',
        ])
            ->assertRedirect(route('pegawai.emails.index'))
            ->assertSessionHas('success');

        $createdEmail = DB::table('app_md_maildata')
            ->where('data_mail', 'email.baru.dinkes@bogorkab.go.id')
            ->first();
        $this->assertNotNull($createdEmail);
        $this->assertSame(8, (int) $createdEmail->id_instansi);

        $admin = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $this->actingAs($admin, 'staff');

        $this->get(route('staff.emails.index', ['search' => 'email.baru.dinkes']))
            ->assertOk()
            ->assertSee('Email Baru Dinkes')
            ->assertSee('email.baru.dinkes@bogorkab.go.id');

        $this->actingAs($operator, 'pegawai');
        $foreignEmailPayload = [
            'id_instansi' => 9,
            'data_name' => 'Email Tidak Boleh Diubah',
            'data_mail' => 'bappenda.uji@bogorkab.go.id',
        ];
        $this->put(route('pegawai.emails.update', 81), $foreignEmailPayload)->assertNotFound();
        $this->delete(route('pegawai.emails.destroy', 81))->assertNotFound();

        $this->put(route('pegawai.emails.update', 80), [
            'id_instansi' => 9,
            'data_name' => 'Email Dinkes Diperbarui',
            'data_mail' => 'dinkes.diperbarui@bogorkab.go.id',
            'id_golongan' => 11,
        ])
            ->assertRedirect(route('pegawai.emails.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('app_md_maildata', [
            'id_maildata' => 80,
            'id_instansi' => 8,
            'data_name' => 'Email Dinkes Diperbarui',
        ]);
        $this->assertDatabaseHas('app_md_maildata', [
            'id_maildata' => 81,
            'id_instansi' => 9,
            'data_name' => 'Email Milik Bappenda',
        ]);

        $this->delete(route('pegawai.emails.destroy', 80))
            ->assertRedirect(route('pegawai.emails.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('app_md_maildata', ['id_maildata' => 80]);

        $this->get(route('pegawai.aplikasi.index'))
            ->assertOk()
            ->assertSee('Aplikasi Milik Dinkes')
            ->assertDontSee('Aplikasi Milik Bappenda')
            ->assertSee('Tambah Aplikasi')
            ->assertDontSee('Fitur Aplikasi')
            ->assertSee('Total Aplikasi Instansi')
            ->assertViewHas('dataset', fn (array $dataset): bool => $dataset['summary']['total'] === 1);

        $this->get(route('pegawai.aplikasi.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('Nama Aplikasi')
            ->assertSee('Fitur Aplikasi')
            ->assertDontSee('Total Aplikasi Instansi')
            ->assertDontSee('Aplikasi Milik Dinkes');

        $this->post(route('pegawai.aplikasi.store'), [
            'id_instansi' => 9,
            'app_name' => 'Aplikasi Baru Dinkes',
            'app_year' => 2026,
        ])
            ->assertRedirect(route('pegawai.aplikasi.index'))
            ->assertSessionHas('success');

        $createdApplication = DB::table('app_md_webdata')->where('app_name', 'Aplikasi Baru Dinkes')->first();
        $this->assertNotNull($createdApplication);
        $this->assertSame(8, (int) $createdApplication->id_instansi);

        $this->actingAs($admin, 'staff');
        $this->get(route('staff.aplikasi.index', ['search' => 'Aplikasi Baru Dinkes']))
            ->assertOk()
            ->assertSee('Aplikasi Baru Dinkes');

        $this->actingAs($operator, 'pegawai');
        $this->put(route('pegawai.aplikasi.update', 91), [
            'app_name' => 'Operator Mengubah Aplikasi Lain',
        ])->assertNotFound();
        $this->delete(route('pegawai.aplikasi.destroy', 91))->assertNotFound();
        $this->get(route('pegawai.aplikasi.index', ['edit' => 91]))->assertNotFound();

        $this->assertDatabaseHas('app_md_webdata', [
            'id_webdata' => 91,
            'id_instansi' => 9,
            'app_name' => 'Aplikasi Milik Bappenda',
        ]);

        $this->put(route('pegawai.aplikasi.update', $createdApplication->id_webdata), [
            'id_instansi' => 9,
            'app_name' => 'Aplikasi Dinkes Diperbarui',
        ])->assertRedirect(route('pegawai.aplikasi.index'));
        $this->assertDatabaseHas('app_md_webdata', [
            'id_webdata' => $createdApplication->id_webdata,
            'id_instansi' => 8,
            'app_name' => 'Aplikasi Dinkes Diperbarui',
        ]);

        $this->delete(route('pegawai.aplikasi.destroy', $createdApplication->id_webdata))
            ->assertRedirect(route('pegawai.aplikasi.index'));
        $this->assertDatabaseMissing('app_md_webdata', ['id_webdata' => $createdApplication->id_webdata]);
    }

    public function test_non_skpd_operator_cannot_access_the_application_management_menu(): void
    {
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $operator->department->update([
            'legacy_instansi_id' => 4,
            'instansi_type' => 'KECAMATAN',
        ]);
        $this->actingAs($operator, 'pegawai');

        $this->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertDontSee('Data Aplikasi')
            ->assertDontSee('Data Email')
            ->assertViewHas('canManageApplications', false)
            ->assertViewHas('applicationsCount', 0);

        $this->get(route('pegawai.aplikasi.index'))->assertForbidden();
        $this->get(route('pegawai.emails.index'))->assertForbidden();
    }

    public function test_aplikasi_form_reports_missing_lookup_options_and_blocks_submissions(): void
    {
        $this->seedLegacyAdminTables();

        $petugas = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $this->actingAs($petugas, 'staff');

        $this->get(route('staff.aplikasi.index'))
            ->assertOk()
            ->assertSee('Pilihan combo Data Aplikasi belum lengkap.')
            ->assertSee('APP_MODE');

        $this->from(route('staff.aplikasi.index'))
            ->post(route('staff.aplikasi.store'), [
                'id_instansi' => 2,
                'app_name' => 'Aplikasi Tanpa Lookup',
            ])
            ->assertRedirect(route('staff.aplikasi.index'))
            ->assertSessionHasErrors('lookup');

        $this->assertDatabaseMissing('app_md_webdata', ['app_name' => 'Aplikasi Tanpa Lookup']);
    }

    public function test_non_staff_cannot_mutate_aplikasi_data(): void
    {
        $this->seedLegacyAdminTables();
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();

        $this->actingAs($operator, 'web');

        $payload = [
            'id_instansi' => 2,
            'app_name' => 'Aplikasi Ilegal',
        ];

        $this->post(route('staff.aplikasi.store'), $payload)->assertForbidden();
        $this->put(route('staff.aplikasi.update', 10), $payload)->assertForbidden();
        $this->delete(route('staff.aplikasi.destroy', 10))->assertForbidden();

        $this->assertSame(0, (int) DB::table('app_md_webdata')->where('id_webdata', 10)->value('flag_del'));
        $this->assertDatabaseMissing('app_md_webdata', ['app_name' => 'Aplikasi Ilegal']);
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
            $table->string('id_user')->default('1');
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
            [
                'id_golongan' => 11,
                'code_golongan' => 'III/C',
                'name_golongan' => 'Penata',
                'flag_del' => 0,
            ],
            [
                'id_golongan' => 12,
                'code_golongan' => 'III/D',
                'name_golongan' => 'Penata Tingkat I',
                'flag_del' => 0,
            ],
            [
                'id_golongan' => 17,
                'code_golongan' => '-',
                'name_golongan' => '-',
                'flag_del' => 0,
            ],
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
