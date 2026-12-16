<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AplikasiLookupSeeder extends Seeder
{
    /** @var array<string, array<int, string>> */
    private const LOOKUP_GROUPS = [
        'APP_MODE' => [
            'Website',
            'Mobile',
            'Dekstop',
            'Lainnya',
        ],
        'APP_HOST' => [
            'PC/Localhost',
            'Server Dinas',
            'Server Diskominfo',
            'Hosting Lainnya',
            'Colocation Data Center',
            'Colocation Luar',
        ],
        'APP_STATE' => [
            'Aktif',
            'Tidak Aktif',
            'Tidak Digunakan',
        ],
        'APP_USER' => [
            'Lingkup Dinas',
            'Kecamatan/Desa/Kelurahan',
            'Komunitas',
            'Publik/Masyarakat',
            'Lainnya',
        ],
        'MOD_APPTYPE' => [
            'Administrasi Pemerintahan',
            'Perencanaan/Keuangan/Penganggaran',
            'Pengelolaan Barang/Jasa/Aset',
            'Kepegawaian/Kinerja',
            'Pengaduan/Pengawasan',
            'Publikasi/Informasi Digital',
            'Kearsipan',
            'Pelayanan Publik',
            'Aplikasi Khusus',
        ],
        'MOD_CRUD' => [
            'Login',
            'Tambah Data',
            'Edit Data',
            'Hapus Data',
            'Cetak',
            'Download',
            'Upload',
            'Validasi',
            'Approval',
        ],
        'MOD_API' => [
            'vs Aplikasi Pusat',
            'vs Aplikasi Provinsi',
            'vs Aplikasi Dinas Lain',
            'vs Aplikasi Satu Dinas',
            'Tidak Ada Interface',
        ],
        'APP_ANGGARAN' => [
            'APBD',
            'NON APBD',
            'NB',
        ],
        'APP_SMARTCITY' => [
            'Smart Branding',
            'Smart Economy',
            'Smart Environment',
            'Smart Governance',
            'Smart Living',
            'Smart Society',
            '-',
        ],
        'APP_TINDAKLANJUT' => [
            'RUNNING APPLICATION',
            'SUSPEND DOMAIN',
            'TAKE DOWN DOMAIN',
            'EVALUATE / HOLD',
        ],
        'APP_SIASPBE' => [
            '-',
            '01.01 Aplikasi Layanan Publik',
            '01.02 Aplikasi Administrasi Pemerintahan',
            '02.01 Aplikasi Misi Tertentu',
            '02.02 Aplikasi Fungsi Tertentu',
        ],
        'APP_LAYPEMDI' => [
            'LAYANAN PRIORITAS',
            'LAYANAN TEMATIK',
            'LAYANAN INSTANSIONAL',
            'LAINNYA',
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('app_pmd_lookup')) {
            throw new RuntimeException('Tabel app_pmd_lookup tidak ditemukan. Seeder lookup tidak dapat dijalankan.');
        }

        DB::transaction(function (): void {
            $nextId = ((int) DB::table('app_pmd_lookup')
                ->orderByDesc('id_lookup')
                ->lockForUpdate()
                ->value('id_lookup')) + 1;
            $timestamp = now()->format('Y-m-d H:i:s');

            foreach (self::LOOKUP_GROUPS as $code => $values) {
                foreach ($values as $index => $value) {
                    $existing = DB::table('app_pmd_lookup')
                        ->where('code_lookup', $code)
                        ->where('value_lookup', $value)
                        ->first(['id_lookup', 'order_lookup']);

                    if ($existing !== null) {
                        $order = $index + 1;
                        if ((int) $existing->order_lookup !== $order) {
                            DB::table('app_pmd_lookup')
                                ->where('id_lookup', $existing->id_lookup)
                                ->update(['order_lookup' => $order]);
                        }

                        continue;
                    }

                    DB::table('app_pmd_lookup')->insert([
                        'id_lookup' => $nextId++,
                        'code_lookup' => $code,
                        'value_lookup' => $value,
                        'order_lookup' => $index + 1,
                        'id_user' => 1,
                        'tgl_data' => $timestamp,
                        'flag_del' => 0,
                    ]);
                }
            }
        });
    }
}
