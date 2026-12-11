<?php

declare(strict_types=1);

use App\Services\TalasSnapshotSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\App;

return new class extends Migration
{
    /**
     * Terapkan snapshot data baseline TALAS BOGOR agar database rekan tim langsung selaras lewat migrate.
     */
    public function up(): void
    {
        if (App::runningUnitTests()) {
            return;
        }

        app(TalasSnapshotSyncService::class)->applyBaseline();
    }

    public function down(): void
    {
        // Snapshot baseline tidak melakukan penghapusan data saat rollback.
    }
};
