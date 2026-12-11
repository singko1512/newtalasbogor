<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            $table->unsignedBigInteger('legacy_instansi_id')->nullable()->unique()->after('id');
            $table->string('instansi_type', 30)->nullable()->index()->after('name');
            $table->string('full_name')->nullable()->after('instansi_type');
            $table->string('domain', 150)->nullable()->after('location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropUnique(['legacy_instansi_id']);
            $table->dropIndex(['instansi_type']);
            $table->dropColumn([
                'legacy_instansi_id',
                'instansi_type',
                'full_name',
                'domain',
            ]);
        });
    }
};
