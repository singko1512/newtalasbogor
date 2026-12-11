<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TalasDatabaseService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('talas:sync-database {--dry-run : Simulasi sinkronisasi tanpa menyimpan perubahan ke database}')]
#[Description('Selaraskan master departemen dan operator instansi dengan tabel app_md_instansi pada database talasdb')]
class SyncTalasDatabaseCommand extends Command
{
    /**
     * Jalankan sinkronisasi data master TALAS BOGOR.
     */
    public function handle(TalasDatabaseService $databaseService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $databaseService->syncMasterData($dryRun);

        if ($result['skipped']) {
            $this->warn('Tabel sumber app_md_instansi tidak ditemukan pada koneksi database aktif. Sinkronisasi dilewati.');

            return self::SUCCESS;
        }

        $modeLabel = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$modeLabel}Sinkronisasi talasdb selesai: {$result['synced_departments']} departemen ({$result['created_departments']} baru) dan {$result['synced_users']} operator ({$result['created_users']} baru).");

        foreach ($result['by_type'] as $type => $total) {
            $this->line(" - {$type}: {$total} instansi");
        }

        return self::SUCCESS;
    }
}
