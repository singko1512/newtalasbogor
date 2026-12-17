<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel master lookup combo Data Aplikasi (app_md_lookup) bila belum tersedia.
     */
    public function up(): void
    {
        if (App::runningUnitTests() || Schema::hasTable('app_md_lookup')) {
            return;
        }

        Schema::create('app_md_lookup', function (Blueprint $table): void {
            $table->integer('id_lookup')->primary();
            $table->string('code_lookup');
            $table->string('value_lookup');
            $table->integer('order_lookup');
            $table->integer('id_user');
            $table->dateTime('tgl_data');
            $table->tinyInteger('flag_del')->default(0);
        });
    }

    /**
     * Dibiarkan non-destruktif agar rollback migrasi tidak menghapus tabel master eksisting.
     */
    public function down(): void
    {
        // Sengaja dikosongkan demi keamanan data talasdb.
    }
};
