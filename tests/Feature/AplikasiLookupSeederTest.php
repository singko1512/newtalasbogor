<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\AplikasiLookupSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AplikasiLookupSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_all_lookup_groups_in_order_without_changing_existing_ids(): void
    {
        $this->createLookupTable();

        DB::table('app_md_lookup')->insert([
            [
                'id_lookup' => 1,
                'code_lookup' => 'CUSTOM_KAT',
                'value_lookup' => 'Aplikasi',
                'order_lookup' => 1,
                'id_user' => 1,
                'tgl_data' => '2025-01-01 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_lookup' => 2,
                'code_lookup' => 'APP_MODE',
                'value_lookup' => 'Website',
                'order_lookup' => 4,
                'id_user' => 8,
                'tgl_data' => '2025-02-01 00:00:00',
                'flag_del' => 0,
            ],
            [
                'id_lookup' => 3,
                'code_lookup' => 'CUSTOM_DAMPAK',
                'value_lookup' => 'Finansial',
                'order_lookup' => 1,
                'id_user' => 1,
                'tgl_data' => '2025-01-01 00:00:00',
                'flag_del' => 0,
            ],
        ]);

        $expectedCounts = [
            'APP_MODE' => 4,
            'APP_HOST' => 6,
            'APP_STATE' => 3,
            'APP_USER' => 5,
            'MOD_APPTYPE' => 9,
            'MOD_CRUD' => 9,
            'MOD_API' => 5,
            'APP_ANGGARAN' => 3,
            'APP_SMARTCITY' => 7,
            'APP_TINDAKLANJUT' => 4,
            'APP_SIASPBE' => 5,
            'APP_LAYPEMDI' => 4,
        ];

        $this->seed(AplikasiLookupSeeder::class);

        foreach ($expectedCounts as $code => $count) {
            $rows = DB::table('app_md_lookup')
                ->where('code_lookup', $code)
                ->orderBy('order_lookup')
                ->get(['value_lookup', 'order_lookup']);

            $this->assertCount($count, $rows);
            $this->assertSame(range(1, $count), $rows->pluck('order_lookup')->map(fn (mixed $order): int => (int) $order)->all());
        }

        $this->assertSame(['Website', 'Mobile', 'Dekstop', 'Lainnya'], $this->lookupValues('APP_MODE'));
        $this->assertSame(64, DB::table('app_md_lookup')->whereIn('code_lookup', array_keys($expectedCounts))->count());
        $this->assertDatabaseHas('app_md_lookup', [
            'id_lookup' => 1,
            'code_lookup' => 'CUSTOM_KAT',
            'value_lookup' => 'Aplikasi',
        ]);
        $this->assertDatabaseHas('app_md_lookup', [
            'id_lookup' => 3,
            'code_lookup' => 'CUSTOM_DAMPAK',
            'value_lookup' => 'Finansial',
        ]);
        $this->assertDatabaseHas('app_md_lookup', [
            'id_lookup' => 2,
            'code_lookup' => 'APP_MODE',
            'value_lookup' => 'Website',
            'order_lookup' => 1,
            'id_user' => 8,
            'tgl_data' => '2025-02-01 00:00:00',
            'flag_del' => 0,
        ]);

        $this->seed(AplikasiLookupSeeder::class);

        $this->assertSame(64, DB::table('app_md_lookup')->whereIn('code_lookup', array_keys($expectedCounts))->count());
    }

    public function test_it_fails_when_the_existing_lookup_table_is_missing(): void
    {
        $this->expectException(RuntimeException::class);

        $this->seed(AplikasiLookupSeeder::class);
    }

    /**
     * @return array<int, string>
     */
    private function lookupValues(string $code): array
    {
        return DB::table('app_md_lookup')
            ->where('code_lookup', $code)
            ->orderBy('order_lookup')
            ->pluck('value_lookup')
            ->all();
    }

    private function createLookupTable(): void
    {
        Schema::create('app_md_lookup', function (Blueprint $table): void {
            $table->integer('id_lookup')->primary();
            $table->string('code_lookup');
            $table->string('value_lookup');
            $table->integer('order_lookup');
            $table->integer('id_user');
            $table->dateTime('tgl_data');
            $table->tinyInteger('flag_del');
        });
    }
}
