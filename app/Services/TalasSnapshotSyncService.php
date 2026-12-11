<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\Subcategory;
use App\Models\SystemSetting;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TalasSnapshotSyncService
{
    /**
     * Tabel legacy talasdb yang disinkronkan via migration snapshot.
     *
     * @var array<string, array{pk: string, redact: array<string, string>}>
     */
    private const LEGACY_TABLES = [
        'app_md_instansi' => ['pk' => 'id_instansi', 'redact' => ['str_pswd' => '-', 'str_pswd_hsh' => '']],
        'app_md_webdata' => ['pk' => 'id_webdata', 'redact' => ['app_user' => '', 'pic_hp' => '']],
        'app_dat_webdesa' => ['pk' => 'id_webdesa', 'redact' => ['user_name' => '', 'user_pass' => '']],
        'app_pmd_assesment' => ['pk' => 'id_assesment', 'redact' => []],
        'app_md_spbedomain' => ['pk' => 'id_spbedomain', 'redact' => []],
        'app_md_spbeaspek' => ['pk' => 'id_spbeaspek', 'redact' => []],
        'app_md_spbeindikator' => ['pk' => 'id_spbeindikator', 'redact' => []],
        'app_md_kec' => ['pk' => 'id_kec', 'redact' => []],
        'app_md_kel' => ['pk' => 'id_kel', 'redact' => []],
    ];

    /** @var array<int, string> */
    private const LARAVEL_MASTER_TABLES = [
        'roles',
        'departments',
        'users',
        'technicians',
        'categories',
        'subcategories',
        'sla_policies',
        'faqs',
        'system_settings',
    ];

    private const BOGOR_KAB_ID = 158;

    private ?string $snapshotDirectory = null;

    private ?string $migrationDirectory = null;

    public function useDirectories(string $snapshotDirectory, ?string $migrationDirectory = null): static
    {
        $this->snapshotDirectory = rtrim($snapshotDirectory, '\\/');
        if ($migrationDirectory !== null) {
            $this->migrationDirectory = rtrim($migrationDirectory, '\\/');
        }

        return $this;
    }

    /**
     * Ambil snapshot terkini dari tabel legacy talasdb (disanitasi) dan master Laravel.
     *
     * @return array{
     *     version: int,
     *     generated_at: string,
     *     legacy: array<string, array<int, array<string, mixed>>>,
     *     laravel: array<string, array<int, array<string, mixed>>>
     * }
     */
    public function captureCurrentSnapshot(): array
    {
        $legacy = [];
        foreach (array_keys(self::LEGACY_TABLES) as $table) {
            $legacy[$table] = $this->captureLegacyTable($table);
        }

        $laravel = $this->captureLaravelMasterTables();

        return [
            'version' => 1,
            'generated_at' => now()->toIso8601String(),
            'legacy' => $legacy,
            'laravel' => $laravel,
        ];
    }

    /**
     * Simpan snapshot baseline awal dan snapshot terbaru terkompresi gzip.
     *
     * @return array{baseline_path: string, latest_path: string, counts: array<string, int>}
     */
    public function saveBaselineSnapshot(): array
    {
        $snapshot = $this->captureCurrentSnapshot();
        $baseDir = $this->getSnapshotDirectory();
        File::ensureDirectoryExists($baseDir);

        $baselinePath = $baseDir.DIRECTORY_SEPARATOR.'talas_baseline.json.gz';
        $latestPath = $baseDir.DIRECTORY_SEPARATOR.'talas_latest.json.gz';

        $this->writeCompressedJson($baselinePath, $snapshot);
        $this->writeCompressedJson($latestPath, $snapshot);

        return [
            'baseline_path' => $baselinePath,
            'latest_path' => $latestPath,
            'counts' => $this->summarizeSnapshotCounts($snapshot),
        ];
    }

    /**
     * Terapkan snapshot baseline awal ke database target saat php artisan migrate.
     */
    public function applyBaseline(): void
    {
        $baselinePath = $this->getSnapshotDirectory().DIRECTORY_SEPARATOR.'talas_baseline.json.gz';
        if (! File::exists($baselinePath)) {
            return;
        }

        $snapshot = $this->readCompressedJson($baselinePath);
        if (! is_array($snapshot)) {
            return;
        }

        DB::transaction(function () use ($snapshot): void {
            /** @var array<string, array<int, array<string, mixed>>> $legacy */
            $legacy = $snapshot['legacy'] ?? [];
            foreach (self::LEGACY_TABLES as $table => $config) {
                $rows = $legacy[$table] ?? [];
                if ($rows === [] || ! Schema::hasTable($table)) {
                    continue;
                }

                $this->upsertLegacyRows($table, $config['pk'], $config['redact'], $rows);
            }

            /** @var array<string, array<int, array<string, mixed>>> $laravel */
            $laravel = $snapshot['laravel'] ?? [];
            $this->applyLaravelMasterUpserts($laravel);
        });
    }

    /**
     * Hitung selisih baris (upserts & deletes) antara dua snapshot.
     *
     * @param  array<string, mixed>  $previous
     * @param  array<string, mixed>  $current
     * @return array{
     *     has_changes: bool,
     *     legacy: array<string, array{upserts: array<int, array<string, mixed>>, deletes: array<int, int|string>}>,
     *     laravel: array<string, array{upserts: array<int, array<string, mixed>>, deletes: array<int, string>}>,
     *     summary: array<string, array{upserts: int, deletes: int}>
     * }
     */
    public function computeDelta(array $previous, array $current): array
    {
        $legacyDelta = [];
        $laravelDelta = [];
        $summary = [];
        $hasChanges = false;

        foreach (self::LEGACY_TABLES as $table => $config) {
            $pk = $config['pk'];
            $prevMap = $this->indexByKey($previous['legacy'][$table] ?? [], $pk);
            $currMap = $this->indexByKey($current['legacy'][$table] ?? [], $pk);

            $diff = $this->diffMaps($prevMap, $currMap);
            if ($diff['upserts'] !== [] || $diff['deletes'] !== []) {
                $legacyDelta[$table] = $diff;
                $summary[$table] = ['upserts' => count($diff['upserts']), 'deletes' => count($diff['deletes'])];
                $hasChanges = true;
            }
        }

        foreach (self::LARAVEL_MASTER_TABLES as $table) {
            $prevMap = $this->indexByKey($previous['laravel'][$table] ?? [], fn (array $row): string => $this->laravelNaturalKey($table, $row));
            $currMap = $this->indexByKey($current['laravel'][$table] ?? [], fn (array $row): string => $this->laravelNaturalKey($table, $row));

            $diff = $this->diffMaps($prevMap, $currMap);
            $deletes = in_array($table, ['faqs', 'system_settings'], true) ? $diff['deletes'] : [];

            if ($diff['upserts'] !== [] || $deletes !== []) {
                $laravelDelta[$table] = ['upserts' => $diff['upserts'], 'deletes' => $deletes];
                $summary[$table] = ['upserts' => count($diff['upserts']), 'deletes' => count($deletes)];
                $hasChanges = true;
            }
        }

        return [
            'has_changes' => $hasChanges,
            'legacy' => $legacyDelta,
            'laravel' => $laravelDelta,
            'summary' => $summary,
        ];
    }

    /**
     * Terapkan file patch delta tertentu saat migration dijalankan.
     */
    public function applyDeltaFile(string $deltaFilename): void
    {
        $deltaPath = $this->getSnapshotDirectory()
            .DIRECTORY_SEPARATOR.'deltas'
            .DIRECTORY_SEPARATOR.basename($deltaFilename);

        if (! File::exists($deltaPath)) {
            return;
        }

        $delta = $this->readCompressedJson($deltaPath);
        if (! is_array($delta)) {
            return;
        }

        DB::transaction(function () use ($delta): void {
            /** @var array<string, array{upserts?: array<int, array<string, mixed>>, deletes?: array<int, int|string>}> $legacy */
            $legacy = $delta['legacy'] ?? [];
            foreach (self::LEGACY_TABLES as $table => $config) {
                if (! isset($legacy[$table]) || ! Schema::hasTable($table)) {
                    continue;
                }

                $deletes = $legacy[$table]['deletes'] ?? [];
                if ($deletes !== []) {
                    foreach (array_chunk($deletes, 200) as $deleteChunk) {
                        DB::table($table)->whereIn($config['pk'], $deleteChunk)->delete();
                    }
                }

                $upserts = $legacy[$table]['upserts'] ?? [];
                if ($upserts !== []) {
                    $this->upsertLegacyRows($table, $config['pk'], $config['redact'], $upserts);
                }
            }

            /** @var array<string, array{upserts?: array<int, array<string, mixed>>, deletes?: array<int, string>}> $laravel */
            $laravel = $delta['laravel'] ?? [];
            $laravelUpserts = [];
            foreach ($laravel as $table => $changes) {
                if (! empty($changes['upserts'])) {
                    $laravelUpserts[$table] = $changes['upserts'];
                }
            }
            if ($laravelUpserts !== []) {
                $this->applyLaravelMasterUpserts($laravelUpserts);
            }

            if (! empty($laravel['faqs']['deletes']) && Schema::hasTable('faqs')) {
                Faq::query()->whereIn('question', $laravel['faqs']['deletes'])->delete();
            }
            if (! empty($laravel['system_settings']['deletes']) && Schema::hasTable('system_settings')) {
                SystemSetting::query()->whereIn('key', $laravel['system_settings']['deletes'])->delete();
            }
        });
    }

    /**
     * Buat migration delta otomatis dari perubahan DB aktif dibandingkan snapshot terakhir.
     *
     * @return array{
     *     has_changes: bool,
     *     migration_path: ?string,
     *     migration_name: ?string,
     *     delta_file: ?string,
     *     summary: array<string, array{upserts: int, deletes: int}>
     * }
     */
    public function createDeltaMigration(?string $description = null, bool $recordInMigrationsTable = true): array
    {
        $baseDir = $this->getSnapshotDirectory();
        $latestPath = $baseDir.DIRECTORY_SEPARATOR.'talas_latest.json.gz';
        $baselinePath = $baseDir.DIRECTORY_SEPARATOR.'talas_baseline.json.gz';

        if (! File::exists($latestPath) && File::exists($baselinePath)) {
            File::copy($baselinePath, $latestPath);
        }

        if (! File::exists($latestPath)) {
            $saved = $this->saveBaselineSnapshot();

            return [
                'has_changes' => false,
                'migration_path' => null,
                'migration_name' => null,
                'delta_file' => basename($saved['baseline_path']),
                'summary' => [],
            ];
        }

        $previous = $this->readCompressedJson($latestPath) ?? [];
        $current = $this->captureCurrentSnapshot();
        $delta = $this->computeDelta($previous, $current);

        if (! $delta['has_changes']) {
            return [
                'has_changes' => false,
                'migration_path' => null,
                'migration_name' => null,
                'delta_file' => null,
                'summary' => [],
            ];
        }

        $timestamp = now()->format('Y_m_d_His');
        $slug = Str::slug($description !== null && trim($description) !== '' ? $description : 'sync_talas_data_changes', '_');
        if ($slug === '') {
            $slug = 'sync_talas_data_changes';
        }

        $migrationName = "{$timestamp}_{$slug}";
        $deltaFilename = "{$timestamp}_{$slug}.json.gz";
        $deltaDir = $baseDir.DIRECTORY_SEPARATOR.'deltas';
        File::ensureDirectoryExists($deltaDir);

        $deltaPayload = [
            'version' => 1,
            'generated_at' => $current['generated_at'],
            'legacy' => $delta['legacy'],
            'laravel' => $delta['laravel'],
        ];
        $this->writeCompressedJson($deltaDir.DIRECTORY_SEPARATOR.$deltaFilename, $deltaPayload);

        $migrationDir = $this->getMigrationDirectory();
        File::ensureDirectoryExists($migrationDir);
        $migrationPath = $migrationDir.DIRECTORY_SEPARATOR."{$migrationName}.php";

        $migrationStub = $this->renderDeltaMigrationPhp($deltaFilename);
        File::put($migrationPath, $migrationStub);

        $this->writeCompressedJson($latestPath, $current);

        if ($recordInMigrationsTable && Schema::hasTable('migrations')) {
            $alreadyRecorded = DB::table('migrations')->where('migration', $migrationName)->exists();
            if (! $alreadyRecorded) {
                $nextBatch = ((int) DB::table('migrations')->max('batch')) + 1;
                DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => $nextBatch,
                ]);
            }
        }

        return [
            'has_changes' => true,
            'migration_path' => $migrationPath,
            'migration_name' => $migrationName,
            'delta_file' => $deltaFilename,
            'summary' => $delta['summary'],
        ];
    }

    private function getSnapshotDirectory(): string
    {
        return $this->snapshotDirectory ?? database_path('snapshots');
    }

    private function getMigrationDirectory(): string
    {
        return $this->migrationDirectory ?? database_path('migrations');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function captureLegacyTable(string $table): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }

        $config = self::LEGACY_TABLES[$table];
        $pk = $config['pk'];
        $redact = $config['redact'];

        $query = DB::table($table)->orderBy($pk);

        if ($table === 'app_md_kec') {
            $usedKecIds = Schema::hasTable('app_dat_webdesa')
                ? DB::table('app_dat_webdesa')->distinct()->pluck('id_kec')->map(intval(...))->all()
                : [];
            $bogorKecIds = DB::table('app_md_kec')
                ->where('id_kab', self::BOGOR_KAB_ID)
                ->pluck('id_kec')
                ->map(intval(...))
                ->all();
            $targetKecIds = array_values(array_unique(array_merge($bogorKecIds, $usedKecIds)));
            if ($targetKecIds === []) {
                return [];
            }
            $query->whereIn('id_kec', $targetKecIds);
        } elseif ($table === 'app_md_kel') {
            $usedKelIds = Schema::hasTable('app_dat_webdesa')
                ? DB::table('app_dat_webdesa')->distinct()->pluck('id_kel')->map(intval(...))->all()
                : [];
            $bogorKecIds = Schema::hasTable('app_md_kec')
                ? DB::table('app_md_kec')->where('id_kab', self::BOGOR_KAB_ID)->pluck('id_kec')->map(intval(...))->all()
                : [];

            if ($usedKelIds === [] && $bogorKecIds === []) {
                return [];
            }

            $query->where(static function ($sub) use ($usedKelIds, $bogorKecIds): void {
                if ($usedKelIds !== []) {
                    $sub->whereIn('id_kel', $usedKelIds);
                }
                if ($bogorKecIds !== []) {
                    $sub->orWhereIn('id_kec', $bogorKecIds);
                }
            });
        }

        $rows = [];
        foreach ($query->get() as $record) {
            $arr = (array) $record;
            foreach ($redact as $col => $safeValue) {
                if (array_key_exists($col, $arr)) {
                    $arr[$col] = $safeValue;
                }
            }
            $rows[] = $arr;
        }

        return $rows;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function captureLaravelMasterTables(): array
    {
        $roles = Schema::hasTable('roles')
            ? Role::query()->orderBy('slug')->get(['slug', 'name', 'description'])->map(static fn (Role $r): array => [
                'slug' => $r->slug,
                'name' => $r->name,
                'description' => $r->description,
            ])->all()
            : [];

        $hasDeptExt = Schema::hasTable('departments') && Schema::hasColumns('departments', ['legacy_instansi_id', 'instansi_type', 'full_name', 'domain']);
        $departments = Schema::hasTable('departments')
            ? Department::query()->orderBy('code')->get()->map(static fn (Department $d): array => [
                'code' => $d->code,
                'legacy_instansi_id' => $hasDeptExt ? $d->legacy_instansi_id : null,
                'name' => $d->name,
                'instansi_type' => $hasDeptExt ? $d->instansi_type : null,
                'full_name' => $hasDeptExt ? $d->full_name : null,
                'location' => $d->location,
                'domain' => $hasDeptExt ? $d->domain : null,
                'is_active' => (bool) $d->is_active,
            ])->all()
            : [];

        $users = Schema::hasTable('users')
            ? User::query()->with(['role', 'department'])->orderBy('email')->get()->map(static fn (User $u): array => [
                'email' => mb_strtolower(trim($u->email)),
                'role_slug' => $u->role?->slug,
                'department_code' => $u->department?->code,
                'nip' => $u->nip,
                'name' => $u->name,
                'phone' => $u->phone,
                'position' => $u->position,
                'account_status' => $u->account_status,
            ])->all()
            : [];

        $technicians = Schema::hasTable('technicians')
            ? Technician::query()->with('user')->get()->filter(static fn (Technician $t): bool => $t->user !== null)->sortBy(static fn (Technician $t): string => mb_strtolower($t->user->email))->values()->map(static fn (Technician $t): array => [
                'user_email' => mb_strtolower(trim((string) $t->user?->email)),
                'specialty' => $t->specialty,
                'skill_notes' => $t->skill_notes,
                'max_concurrent_tickets' => (int) $t->max_concurrent_tickets,
                'is_available' => (bool) $t->is_available,
            ])->all()
            : [];

        $categories = Schema::hasTable('categories')
            ? Category::query()->orderBy('slug')->get(['slug', 'name', 'description', 'icon', 'sort_order', 'is_active'])->map(static fn (Category $c): array => [
                'slug' => $c->slug,
                'name' => $c->name,
                'description' => $c->description,
                'icon' => $c->icon,
                'sort_order' => (int) $c->sort_order,
                'is_active' => (bool) $c->is_active,
            ])->all()
            : [];

        $subcategories = Schema::hasTable('subcategories')
            ? Subcategory::query()->with('category')->get()->filter(static fn (Subcategory $s): bool => $s->category !== null)->sortBy(static fn (Subcategory $s): string => $s->category->slug.'|'.$s->slug)->values()->map(static fn (Subcategory $s): array => [
                'category_slug' => (string) $s->category?->slug,
                'slug' => $s->slug,
                'name' => $s->name,
                'default_specialty' => $s->default_specialty,
                'is_active' => (bool) $s->is_active,
            ])->all()
            : [];

        $slaPolicies = Schema::hasTable('sla_policies')
            ? SlaPolicy::query()->orderBy('priority')->get()->map(static fn (SlaPolicy $s): array => [
                'priority' => $s->priority,
                'label' => $s->label,
                'response_time_minutes' => (int) $s->response_time_minutes,
                'resolution_time_minutes' => (int) $s->resolution_time_minutes,
                'warning_threshold_percent' => (int) $s->warning_threshold_percent,
                'is_active' => (bool) $s->is_active,
            ])->all()
            : [];

        $faqs = Schema::hasTable('faqs')
            ? Faq::query()->with('category')->orderBy('question')->get()->map(static fn (Faq $f): array => [
                'question' => $f->question,
                'category_slug' => $f->category?->slug,
                'answer' => $f->answer,
                'sort_order' => (int) $f->sort_order,
                'is_published' => (bool) $f->is_published,
            ])->all()
            : [];

        $systemSettings = Schema::hasTable('system_settings')
            ? SystemSetting::query()->orderBy('key')->get(['key', 'value', 'group', 'description'])->map(static fn (SystemSetting $s): array => [
                'key' => $s->key,
                'value' => $s->value,
                'group' => $s->group,
                'description' => $s->description,
            ])->all()
            : [];

        return [
            'roles' => $roles,
            'departments' => $departments,
            'users' => $users,
            'technicians' => $technicians,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'sla_policies' => $slaPolicies,
            'faqs' => $faqs,
            'system_settings' => $systemSettings,
        ];
    }

    /**
     * @param  array<string, string>  $redactMap
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsertLegacyRows(string $table, string $pk, array $redactMap, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $firstRowKeys = array_keys($rows[0]);
        $updateColumns = array_values(array_filter(
            $firstRowKeys,
            static fn (string $col): bool => $col !== $pk && ! array_key_exists($col, $redactMap)
        ));

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table($table)->upsert($chunk, [$pk], $updateColumns);
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $laravel
     */
    private function applyLaravelMasterUpserts(array $laravel): void
    {
        if (! empty($laravel['roles']) && Schema::hasTable('roles')) {
            foreach ($laravel['roles'] as $row) {
                Role::query()->updateOrCreate(
                    ['slug' => $row['slug']],
                    ['name' => $row['name'], 'description' => $row['description'] ?? null]
                );
            }
        }

        if (! empty($laravel['departments']) && Schema::hasTable('departments')) {
            $hasDeptExt = Schema::hasColumns('departments', ['legacy_instansi_id', 'instansi_type', 'full_name', 'domain']);
            foreach ($laravel['departments'] as $row) {
                $attrs = [
                    'name' => $row['name'],
                    'location' => $row['location'] ?? null,
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ];
                if ($hasDeptExt) {
                    $attrs['legacy_instansi_id'] = $row['legacy_instansi_id'] ?? null;
                    $attrs['instansi_type'] = $row['instansi_type'] ?? null;
                    $attrs['full_name'] = $row['full_name'] ?? null;
                    $attrs['domain'] = $row['domain'] ?? null;
                }
                Department::query()->updateOrCreate(['code' => $row['code']], $attrs);
            }
        }

        if (! empty($laravel['users']) && Schema::hasTable('users')) {
            $roleIdBySlug = Role::query()->pluck('id', 'slug')->all();
            $deptIdByCode = Department::query()->pluck('id', 'code')->all();
            $defaultPasswordHash = Hash::make('password');

            foreach ($laravel['users'] as $row) {
                $email = mb_strtolower(trim((string) $row['email']));
                $roleId = $row['role_slug'] !== null ? ($roleIdBySlug[$row['role_slug']] ?? null) : null;
                $deptId = $row['department_code'] !== null ? ($deptIdByCode[$row['department_code']] ?? null) : null;

                $existingUser = User::query()->where('email', $email)->first();
                if ($existingUser !== null) {
                    $existingUser->update([
                        'role_id' => $roleId ?? $existingUser->role_id,
                        'department_id' => $deptId ?? $existingUser->department_id,
                        'name' => $row['name'],
                        'phone' => $row['phone'] ?? $existingUser->phone,
                        'position' => $row['position'] ?? $existingUser->position,
                        'account_status' => $row['account_status'] ?? $existingUser->account_status,
                    ]);

                    continue;
                }

                $candidateNip = $row['nip'] ?? null;
                if ($candidateNip !== null && $candidateNip !== '' && User::query()->where('nip', $candidateNip)->exists()) {
                    $candidateNip = null;
                }

                User::query()->create([
                    'role_id' => $roleId,
                    'department_id' => $deptId,
                    'nip' => $candidateNip,
                    'name' => $row['name'],
                    'email' => $email,
                    'phone' => $row['phone'] ?? null,
                    'position' => $row['position'] ?? null,
                    'account_status' => $row['account_status'] ?? User::STATUS_ACTIVE,
                    'verified_at' => now(),
                    'password' => $defaultPasswordHash,
                ]);
            }
        }

        if (! empty($laravel['technicians']) && Schema::hasTable('technicians')) {
            foreach ($laravel['technicians'] as $row) {
                $user = User::query()->where('email', mb_strtolower(trim((string) $row['user_email'])))->first();
                if ($user === null) {
                    continue;
                }
                Technician::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'specialty' => $row['specialty'],
                        'skill_notes' => $row['skill_notes'] ?? null,
                        'max_concurrent_tickets' => (int) ($row['max_concurrent_tickets'] ?? 25),
                        'is_available' => (bool) ($row['is_available'] ?? true),
                    ]
                );
            }
        }

        if (! empty($laravel['categories']) && Schema::hasTable('categories')) {
            foreach ($laravel['categories'] as $row) {
                Category::query()->updateOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'description' => $row['description'] ?? null,
                        'icon' => $row['icon'] ?? null,
                        'sort_order' => (int) ($row['sort_order'] ?? 0),
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]
                );
            }
        }

        if (! empty($laravel['subcategories']) && Schema::hasTable('subcategories')) {
            $categoryIdBySlug = Category::query()->pluck('id', 'slug')->all();
            foreach ($laravel['subcategories'] as $row) {
                $categoryId = $categoryIdBySlug[$row['category_slug']] ?? null;
                if ($categoryId === null) {
                    continue;
                }
                Subcategory::query()->updateOrCreate(
                    ['category_id' => $categoryId, 'slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'default_specialty' => $row['default_specialty'] ?? null,
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]
                );
            }
        }

        if (! empty($laravel['sla_policies']) && Schema::hasTable('sla_policies')) {
            foreach ($laravel['sla_policies'] as $row) {
                SlaPolicy::query()->updateOrCreate(
                    ['priority' => $row['priority']],
                    [
                        'label' => $row['label'],
                        'response_time_minutes' => (int) $row['response_time_minutes'],
                        'resolution_time_minutes' => (int) $row['resolution_time_minutes'],
                        'warning_threshold_percent' => (int) ($row['warning_threshold_percent'] ?? 80),
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]
                );
            }
        }

        if (! empty($laravel['faqs']) && Schema::hasTable('faqs')) {
            $categoryIdBySlug = Category::query()->pluck('id', 'slug')->all();
            foreach ($laravel['faqs'] as $row) {
                Faq::query()->updateOrCreate(
                    ['question' => $row['question']],
                    [
                        'category_id' => $row['category_slug'] !== null ? ($categoryIdBySlug[$row['category_slug']] ?? null) : null,
                        'answer' => $row['answer'],
                        'sort_order' => (int) ($row['sort_order'] ?? 0),
                        'is_published' => (bool) ($row['is_published'] ?? true),
                    ]
                );
            }
        }

        if (! empty($laravel['system_settings']) && Schema::hasTable('system_settings')) {
            foreach ($laravel['system_settings'] as $row) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $row['key']],
                    [
                        'value' => $row['value'] ?? null,
                        'group' => $row['group'] ?? 'general',
                        'description' => $row['description'] ?? null,
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  string|callable(array<string, mixed>): string  $keyResolver
     * @return array<string, array<string, mixed>>
     */
    private function indexByKey(array $rows, string|callable $keyResolver): array
    {
        $map = [];
        foreach ($rows as $row) {
            $key = is_callable($keyResolver)
                ? (string) $keyResolver($row)
                : (string) ($row[$keyResolver] ?? '');
            if ($key !== '') {
                $map[$key] = $row;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function laravelNaturalKey(string $table, array $row): string
    {
        return match ($table) {
            'roles', 'categories' => (string) ($row['slug'] ?? ''),
            'departments' => (string) ($row['code'] ?? ''),
            'users' => mb_strtolower(trim((string) ($row['email'] ?? ''))),
            'technicians' => mb_strtolower(trim((string) ($row['user_email'] ?? ''))),
            'subcategories' => ($row['category_slug'] ?? '').'|'.($row['slug'] ?? ''),
            'sla_policies' => (string) ($row['priority'] ?? ''),
            'faqs' => (string) ($row['question'] ?? ''),
            'system_settings' => (string) ($row['key'] ?? ''),
            default => '',
        };
    }

    /**
     * @param  array<string, array<string, mixed>>  $prevMap
     * @param  array<string, array<string, mixed>>  $currMap
     * @return array{upserts: array<int, array<string, mixed>>, deletes: array<int, string>}
     */
    private function diffMaps(array $prevMap, array $currMap): array
    {
        $upserts = [];
        foreach ($currMap as $key => $currRow) {
            if (! isset($prevMap[$key]) || json_encode($prevMap[$key], JSON_THROW_ON_ERROR) !== json_encode($currRow, JSON_THROW_ON_ERROR)) {
                $upserts[] = $currRow;
            }
        }

        $deletes = [];
        foreach ($prevMap as $key => $_) {
            if (! isset($currMap[$key])) {
                $deletes[] = (string) $key;
            }
        }

        return [
            'upserts' => $upserts,
            'deletes' => $deletes,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, int>
     */
    private function summarizeSnapshotCounts(array $snapshot): array
    {
        $counts = [];
        foreach (['legacy', 'laravel'] as $group) {
            foreach ($snapshot[$group] ?? [] as $table => $rows) {
                $counts[$table] = count($rows);
            }
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeCompressedJson(string $path, array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $compressed = gzencode($json, 9);
        if ($compressed === false) {
            throw new \RuntimeException("Gagal mengompresi snapshot JSON ke {$path}.");
        }
        File::put($path, $compressed);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readCompressedJson(string $path): ?array
    {
        $raw = File::get($path);
        $decoded = @gzdecode($raw);
        if ($decoded === false) {
            return null;
        }

        $data = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : null;
    }

    private function renderDeltaMigrationPhp(string $deltaFilename): string
    {
        $safeFilename = addslashes($deltaFilename);

        return <<<PHP
<?php

declare(strict_types=1);

use App\Services\TalasSnapshotSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\App;

return new class extends Migration
{
    public function up(): void
    {
        if (App::runningUnitTests()) {
            return;
        }

        app(TalasSnapshotSyncService::class)->applyDeltaFile('{$safeFilename}');
    }

    public function down(): void
    {
        // Delta sinkronisasi data bersifat inkremental; rollback manual via snapshot sebelumnya bila diperlukan.
    }
};

PHP;
    }
}
