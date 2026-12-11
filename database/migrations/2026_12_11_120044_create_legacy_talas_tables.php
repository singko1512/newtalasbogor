<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel master TALAS BOGOR (app_*) apabila belum tersedia pada database lokal target.
     */
    public function up(): void
    {
        if (App::runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('app_md_instansi')) {
            Schema::create('app_md_instansi', function (Blueprint $table): void {
                $table->integer('id_instansi')->primary();
                $table->string('name_instansi');
                $table->string('comt_instansi');
                $table->string('type_instansi', 100);
                $table->string('str_pswd')->default('-');
                $table->string('str_foto', 100)->default('-');
                $table->string('opd_web')->nullable()->default('-');
                $table->string('opd_oprnama')->default('-');
                $table->string('opd_oprtelp')->default('-');
                $table->string('opd_oprjab')->default('-');
                $table->string('opd_webnote')->default('-');
                $table->string('id_user', 50)->default('1');
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0)->index();
                $table->string('str_pswd_hsh')->default('');
                $table->integer('idx_kec')->nullable();
                $table->integer('idx_kel')->nullable();
                $table->integer('jum_konten')->default(0);
                $table->integer('jum_inovasi')->default(0);
                $table->dateTime('last_update')->nullable();
            });
        }

        if (! Schema::hasTable('app_md_webdata')) {
            Schema::create('app_md_webdata', function (Blueprint $table): void {
                $table->integer('id_webdata')->primary();
                $table->dateTime('tgl_webdata')->nullable();
                $table->integer('id_instansi')->index();
                $table->string('app_name');
                $table->string('app_desc')->default('-');
                $table->integer('app_year')->default(2026);
                $table->string('app_dev')->default('-');
                $table->string('app_mode')->default('Website');
                $table->string('app_web')->default('-');
                $table->string('app_smartcity', 100)->default('-');
                $table->string('app_host')->default('-');
                $table->string('app_ip')->default('-');
                $table->string('app_state')->default('Aktif');
                $table->string('app_user')->default('');
                $table->string('mod_apptype')->default('-');
                $table->string('mod_crud')->default('-');
                $table->string('mod_api')->default('-');
                $table->string('pic_name')->default('-');
                $table->string('pic_hp')->default('');
                $table->string('comt_webdata')->default('-');
                $table->string('app_anggaran')->default('-');
                $table->string('app_tindaklanjut')->default('-');
                $table->string('app_siaspbe')->default('-');
                $table->string('app_laypemdi')->default('');
                $table->string('id_user', 50)->default('1');
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0)->index();
            });
        }

        if (! Schema::hasTable('app_dat_webdesa')) {
            Schema::create('app_dat_webdesa', function (Blueprint $table): void {
                $table->integer('id_webdesa')->primary();
                $table->integer('id_kec')->index();
                $table->integer('id_kel')->index();
                $table->string('comt_webdesa')->default('-');
                $table->string('web_addr')->nullable();
                $table->string('user_name')->default('');
                $table->string('user_pass')->default('');
                $table->integer('reg_thn')->default(2018);
                $table->string('web_form', 50)->default('SIDEKA-NG');
                $table->integer('id_user')->nullable();
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->nullable()->default(0)->index();
            });
        }

        if (! Schema::hasTable('app_md_kec')) {
            Schema::create('app_md_kec', function (Blueprint $table): void {
                $table->integer('id_kec')->primary();
                $table->integer('id_kab')->default(0)->index();
                $table->string('name_kec');
                $table->integer('code_kec')->default(0);
                $table->string('id_user', 50)->default('1');
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0);
                $table->string('name_upt', 150)->nullable();
                $table->integer('cibraya')->default(0);
            });
        }

        if (! Schema::hasTable('app_md_kel')) {
            Schema::create('app_md_kel', function (Blueprint $table): void {
                $table->integer('id_kel')->primary();
                $table->integer('id_kec')->index();
                $table->string('name_kel');
                $table->integer('code_kel')->default(0);
                $table->string('comt_kel')->default('-');
                $table->dateTime('tgl_data')->nullable();
                $table->string('id_user', 20)->default('1');
                $table->tinyInteger('flag_del')->default(0);
            });
        }

        if (! Schema::hasTable('app_pmd_assesment')) {
            Schema::create('app_pmd_assesment', function (Blueprint $table): void {
                $table->integer('id_assesment')->primary();
                $table->integer('id_instansi')->index();
                $table->integer('id_webdata')->index();
                $table->integer('id_layparam')->default(0);
                $table->integer('id_lookup')->default(0);
                $table->string('note_comment', 300)->default('');
                $table->integer('id_user')->default(1);
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0)->index();
            });
        }

        if (! Schema::hasTable('app_md_spbedomain')) {
            Schema::create('app_md_spbedomain', function (Blueprint $table): void {
                $table->integer('id_spbedomain')->primary();
                $table->string('code_spbedomain');
                $table->string('name_spbedomain');
                $table->string('comt_spbedomain')->default('-');
                $table->decimal('val_spbedomain', 11, 2)->default(0);
                $table->integer('id_user')->default(1);
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0);
            });
        }

        if (! Schema::hasTable('app_md_spbeaspek')) {
            Schema::create('app_md_spbeaspek', function (Blueprint $table): void {
                $table->integer('id_spbeaspek')->primary();
                $table->string('code_spbeaspek');
                $table->string('name_spbeaspek');
                $table->integer('id_spbedomain');
                $table->decimal('val_spbeaspek', 11, 2)->default(0);
                $table->integer('id_user')->default(1);
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0);
            });
        }

        if (! Schema::hasTable('app_md_spbeindikator')) {
            Schema::create('app_md_spbeindikator', function (Blueprint $table): void {
                $table->integer('id_spbeindikator')->primary();
                $table->integer('id_spbedomain');
                $table->integer('id_spbeaspek');
                $table->string('code_spbeindikator');
                $table->string('name_spbeindikator', 500);
                $table->integer('id_bidangsub')->default(0);
                $table->string('comt_kolab', 300)->default('-');
                $table->integer('idx_target')->default(0);
                $table->decimal('val_bobot', 12, 3)->nullable();
                $table->integer('val_hasilspbe')->default(0);
                $table->integer('id_user')->default(1);
                $table->dateTime('tgl_data')->nullable();
                $table->tinyInteger('flag_del')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Dibiarkan non-destruktif agar rollback migrasi Laravel tidak menghapus tabel talasdb eksisting.
    }
};
