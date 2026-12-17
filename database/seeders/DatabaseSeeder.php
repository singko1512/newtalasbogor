<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            TalasHelpdeskSeeder::class,
        ]);

        if (Schema::hasTable('app_md_lookup')) {
            $this->call([
                AplikasiLookupSeeder::class,
            ]);
        }
    }
}
