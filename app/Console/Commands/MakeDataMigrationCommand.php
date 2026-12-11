<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TalasSnapshotSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('talas:make-data-migration {name? : Deskripsi singkat perubahan data} {--baseline : Rekam ulang snapshot baseline awal dari database aktif}')]
#[Description('Buat migration delta otomatis dari perubahan data database lokal agar rekan tim cukup menjalankan php artisan migrate')]
class MakeDataMigrationCommand extends Command
{
    public function handle(TalasSnapshotSyncService $snapshotService): int
    {
        if ((bool) $this->option('baseline')) {
            $result = $snapshotService->saveBaselineSnapshot();
            $this->info('Snapshot baseline berhasil disimpan: '.basename($result['baseline_path']));
            foreach ($result['counts'] as $table => $count) {
                $this->line(" - {$table}: {$count} baris");
            }

            return self::SUCCESS;
        }

        $nameArg = $this->argument('name');
        $description = is_string($nameArg) ? $nameArg : null;
        $delta = $snapshotService->createDeltaMigration($description);

        if (! $delta['has_changes']) {
            if ($delta['delta_file'] !== null) {
                $this->info("Snapshot baseline awal dibuat ({$delta['delta_file']}).");
            } else {
                $this->info('Tidak ada perubahan data antara database aktif dan snapshot terakhir.');
            }

            return self::SUCCESS;
        }

        $this->info("Migration delta dibuat: {$delta['migration_name']}.php");
        $this->line("Patch data: database/snapshots/deltas/{$delta['delta_file']}");

        foreach ($delta['summary'] as $table => $stats) {
            $this->line(" - {$table}: +{$stats['upserts']} diubah/ditambah, -{$stats['deletes']} dihapus");
        }

        $this->comment('Langkah berikutnya: git add . && git commit && git push, lalu rekan tim cukup jalankan git pull && php artisan migrate.');

        return self::SUCCESS;
    }
}
