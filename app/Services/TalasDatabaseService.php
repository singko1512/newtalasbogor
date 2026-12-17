<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Department;
use App\Models\Role;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TalasDatabaseService
{
    /** @var array<int, string> */
    private const WEBSITE_INSTANSI_TYPES = ['PEMKAB', 'SKPD', 'KECAMATAN', 'KELURAHAN', 'LAINNYA'];

    /** @var array<int, string> */
    private const SYNCABLE_INSTANSI_TYPES = ['SKPD', 'KECAMATAN', 'DESA', 'PEMKAB', 'KELURAHAN', 'LAINNYA'];

    /** @var array<string, array{type: string, field: string, placeholder: string}> */
    private const PORTAL_ROLE_CONFIG = [
        'skpd' => ['type' => 'SKPD', 'field' => 'talas_name1', 'placeholder' => '--- PILIH SKPD ---'],
        'kec' => ['type' => 'KECAMATAN', 'field' => 'talas_name2', 'placeholder' => '--- PILIH KECAMATAN ---'],
        'desa' => ['type' => 'DESA', 'field' => 'talas_name3', 'placeholder' => '--- PILIH DESA ---'],
        'admin' => ['type' => 'ADMIN', 'field' => 'talas_name4', 'placeholder' => '--- PILIH ---'],
    ];

    /** @var array<string, array{label: string, role_slug: string, specialty: string, email: string}> */
    private const PRIMARY_ADMIN_UNITS = [
        'ADMIN-APTIKA' => [
            'label' => 'APLIKASI INFORMATIKA',
            'role_slug' => Role::SUPERVISOR,
            'specialty' => 'Aplikasi Informatika',
            'email' => 'admin-aptika@diskominfo.bogorkab.go.id',
        ],
        'ADMIN-INFRA' => [
            'label' => 'INFRASTRUKTUR TEKNOLOGI',
            'role_slug' => Role::PETUGAS,
            'specialty' => 'Infrastruktur & Jaringan',
            'email' => 'admin-infra@diskominfo.bogorkab.go.id',
        ],
        'ADMIN-SANDI' => [
            'label' => 'PERSANDIAN',
            'role_slug' => Role::PETUGAS,
            'specialty' => 'Keamanan Informasi & Persandian',
            'email' => 'admin-sandi@diskominfo.bogorkab.go.id',
        ],
    ];

    /** @var array<string, int> */
    private const WEBSITE_TYPE_ORDER = [
        'KECAMATAN' => 1,
        'KELURAHAN' => 2,
        'LAINNYA' => 3,
        'PEMKAB' => 4,
        'SKPD' => 5,
    ];

    /** @var array<string, bool> */
    private array $tableExistsCache = [];

    /**
     * Bersihkan cache pengecekan tabel dalam siklus instance saat ini.
     */
    public function flushRuntimeCache(): void
    {
        $this->tableExistsCache = [];
    }

    /**
     * Hydrate konfigurasi beranda dan dataset direktori secara dinamis dari tabel talasdb,
     * dengan fallback aman ke konfigurasi statis apabila tabel legacy belum tersedia.
     *
     * @param  array<string, mixed>  $baseTalas
     * @param  array<string, array<int, array<string, mixed>>>  $fallbackDirectory
     * @return array{
     *     talas: array<string, mixed>,
     *     directory: array<string, array<int, array<string, mixed>>>,
     *     from_database: bool
     * }
     */
    public function buildDashboardData(array $baseTalas, array $fallbackDirectory): array
    {
        $talas = $baseTalas;
        $directory = $fallbackDirectory;
        $usedDatabase = false;

        $aplikasiData = $this->loadAplikasiDataset();
        if ($aplikasiData !== null) {
            $usedDatabase = true;
            $directory['aplikasi'] = $aplikasiData['rows'];
            $talas = $this->applyAplikasiMetrics($talas, $aplikasiData);
        }

        $websiteData = $this->loadWebsiteDataset();
        if ($websiteData !== null) {
            $usedDatabase = true;
            $directory['website'] = $websiteData['rows'];
            $talas = $this->applyWebsiteMetrics($talas, $websiteData);
        }

        $desaidData = $this->loadDesaidDataset();
        if ($desaidData !== null) {
            $usedDatabase = true;
            $directory['desaid'] = $desaidData['rows'];
            $talas = $this->applyDesaidMetrics($talas, $desaidData);
        }

        $spbeData = $this->loadSpbeMetrics();
        if ($spbeData !== null) {
            $usedDatabase = true;
            $talas = $this->applySpbeMetrics($talas, $spbeData);
        }

        if ($usedDatabase) {
            $talas = $this->refreshRekapTotal($talas, $directory);
        }

        return [
            'talas' => $talas,
            'directory' => $directory,
            'from_database' => $usedDatabase,
        ];
    }

    /**
     * Muat opsi dropdown portal login langsung dari tabel app_md_instansi (flag_del = 0),
     * atau fallback ke konfigurasi statis bila tabel legacy tidak tersedia.
     *
     * @param  array<string, array{field?: string, placeholder?: string, options?: array<int, array{value: string, label: string}>}>  $fallbackConfig
     * @return array<string, array{field: string, placeholder: string, options: array<int, array{value: string, label: string}>}>
     */
    public function getPortalLoginOptions(array $fallbackConfig = []): array
    {
        if (
            ! $this->hasLegacyTable('app_md_instansi')
            || ! Schema::hasColumns('app_md_instansi', ['id_instansi', 'name_instansi', 'type_instansi', 'flag_del'])
        ) {
            return $fallbackConfig;
        }

        $rows = DB::table('app_md_instansi')
            ->where('flag_del', 0)
            ->whereIn('type_instansi', ['SKPD', 'KECAMATAN', 'DESA', 'ADMIN'])
            ->orderBy('name_instansi')
            ->get(['id_instansi', 'name_instansi', 'type_instansi']);

        if ($rows->isEmpty()) {
            return $fallbackConfig;
        }

        $grouped = [
            'SKPD' => [],
            'KECAMATAN' => [],
            'DESA' => [],
            'ADMIN' => [],
        ];

        foreach ($rows as $row) {
            $type = strtoupper(trim((string) $row->type_instansi));
            $name = trim((string) $row->name_instansi);
            if ($name === '') {
                continue;
            }

            if ($type === 'ADMIN') {
                if (isset(self::PRIMARY_ADMIN_UNITS[$name])) {
                    $grouped['ADMIN'][$name] = [
                        'value' => $name,
                        'label' => self::PRIMARY_ADMIN_UNITS[$name]['label'],
                    ];
                }

                continue;
            }

            if (isset($grouped[$type])) {
                $grouped[$type][] = [
                    'value' => $name,
                    'label' => $name,
                ];
            }
        }

        $orderedAdminOptions = [];
        foreach (array_keys(self::PRIMARY_ADMIN_UNITS) as $adminCode) {
            if (isset($grouped['ADMIN'][$adminCode])) {
                $orderedAdminOptions[] = $grouped['ADMIN'][$adminCode];
            }
        }
        $grouped['ADMIN'] = $orderedAdminOptions;

        $result = [];
        foreach (self::PORTAL_ROLE_CONFIG as $roleKey => $meta) {
            $fallbackRole = $fallbackConfig[$roleKey] ?? [];
            $dbOptions = $grouped[$meta['type']] ?? [];
            $result[$roleKey] = [
                'field' => (string) ($fallbackRole['field'] ?? $meta['field']),
                'placeholder' => (string) ($fallbackRole['placeholder'] ?? $meta['placeholder']),
                'options' => $dbOptions !== [] ? $dbOptions : ($fallbackRole['options'] ?? []),
            ];
        }

        return $result;
    }

    /**
     * Verifikasi kredensial portal login langsung terhadap app_md_instansi.str_pswd_hsh
     * dan memetakan/auto-provision akun sesi ke tabel users & departments Laravel.
     *
     * @return array{use_legacy: bool, user: ?User}
     */
    public function authenticatePortalInstansi(string $role, string $instansiValue, string $password): array
    {
        if (
            ! $this->hasLegacyTable('app_md_instansi')
            || ! Schema::hasColumns('app_md_instansi', ['id_instansi', 'name_instansi', 'type_instansi', 'str_pswd_hsh', 'flag_del'])
        ) {
            return ['use_legacy' => false, 'user' => null];
        }

        $roleMeta = self::PORTAL_ROLE_CONFIG[$role] ?? null;
        if ($roleMeta === null) {
            return ['use_legacy' => true, 'user' => null];
        }

        if ($role === 'admin' && ! isset(self::PRIMARY_ADMIN_UNITS[$instansiValue])) {
            return ['use_legacy' => true, 'user' => null];
        }

        $legacyRow = DB::table('app_md_instansi')
            ->where('flag_del', 0)
            ->where('type_instansi', $roleMeta['type'])
            ->where('name_instansi', $instansiValue)
            ->first([
                'id_instansi',
                'name_instansi',
                'comt_instansi',
                'type_instansi',
                'str_pswd_hsh',
                'opd_web',
                'opd_oprnama',
                'opd_oprtelp',
                'opd_oprjab',
            ]);

        if ($legacyRow === null) {
            return ['use_legacy' => true, 'user' => null];
        }

        $storedHash = trim((string) ($legacyRow->str_pswd_hsh ?? ''));
        if ($storedHash === '' || ! Hash::check($password, $storedHash)) {
            return ['use_legacy' => true, 'user' => null];
        }

        $user = $this->resolveOrProvisionPortalUser($role, $legacyRow, $password, $storedHash);

        return ['use_legacy' => true, 'user' => $user];
    }

    private function resolveOrProvisionPortalUser(string $role, object $legacyRow, string $plainPassword, string $storedHash): User
    {
        $shortName = trim((string) $legacyRow->name_instansi);
        $type = strtoupper(trim((string) $legacyRow->type_instansi));

        if ($role === 'admin') {
            $adminMeta = self::PRIMARY_ADMIN_UNITS[$shortName];
            $adminRole = Role::query()->firstOrCreate(
                ['slug' => $adminMeta['role_slug']],
                [
                    'name' => $adminMeta['role_slug'] === Role::SUPERVISOR ? 'Supervisor Diskominfo' : 'Admin Bidang Diskominfo',
                    'description' => 'Pengelola bidang resmi Diskominfo Kabupaten Bogor.',
                ]
            );
            $adminDept = Department::query()->firstOrCreate(
                ['code' => 'ADMIN-DISKOMINFO'],
                ['name' => 'DISKOMINFO KABUPATEN BOGOR', 'location' => 'Jl. Tegar Beriman, Cibinong', 'is_active' => true]
            );

            $user = User::query()
                ->with(['role', 'department'])
                ->where(function ($query) use ($adminMeta): void {
                    $query->where('email', $adminMeta['email'])
                        ->orWhere('name', $adminMeta['label']);
                })
                ->first();

            if ($user === null) {
                $user = User::query()->create([
                    'role_id' => $adminRole->id,
                    'department_id' => $adminDept->id,
                    'nip' => '199'.str_pad((string) $legacyRow->id_instansi, 15, '0', STR_PAD_LEFT),
                    'name' => $adminMeta['label'],
                    'email' => $adminMeta['email'],
                    'phone' => '0218758605',
                    'position' => 'Pengelola '.$adminMeta['label'],
                    'account_status' => User::STATUS_ACTIVE,
                    'verified_at' => now(),
                    'password' => $storedHash,
                ]);
                $user->load(['role', 'department']);
            } elseif (! Hash::check($plainPassword, (string) $user->password)) {
                DB::table('users')->where('id', $user->id)->update([
                    'password' => $storedHash,
                    'updated_at' => now(),
                ]);
                $user->refresh();
            }

            Technician::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'specialty' => $adminMeta['specialty'],
                    'skill_notes' => 'Bidang pengelola resmi '.$adminMeta['label'].' Diskominfo Kab. Bogor',
                    'max_concurrent_tickets' => 25,
                    'is_available' => true,
                ]
            );

            return $user;
        }

        $pegawaiRole = Role::query()->firstOrCreate(
            ['slug' => Role::PEGAWAI],
            [
                'name' => 'Operator Instansi',
                'description' => 'Operator SKPD, Kecamatan, dan Desa pemohon layanan TALAS BOGOR.',
            ]
        );

        $instansiId = (int) $legacyRow->id_instansi;
        $hasExtendedColumns = Schema::hasColumns('departments', ['legacy_instansi_id', 'instansi_type', 'full_name', 'domain']);

        $department = $hasExtendedColumns
            ? Department::query()->where('legacy_instansi_id', $instansiId)->first()
            : null;
        if ($department === null) {
            $department = Department::query()->whereRaw('UPPER(name) = ?', [mb_strtoupper($shortName)])->first();
        }

        if ($department === null) {
            $usedCodes = Department::query()->pluck('code')->flip()->map(fn () => true)->all();
            $code = $this->generateUniqueDepartmentCode($type, $instansiId, $usedCodes);
            $fullName = $this->nullableCleanString($legacyRow->comt_instansi ?? null);
            $domain = $this->normalizeDomain((string) ($legacyRow->opd_web ?? ''));
            $attrs = [
                'code' => $code,
                'name' => mb_substr($shortName, 0, 180),
                'location' => mb_substr($this->resolveDepartmentLocation($type, $shortName, $domain, $fullName), 0, 150),
                'is_active' => true,
            ];
            if ($hasExtendedColumns) {
                $attrs['legacy_instansi_id'] = $instansiId;
                $attrs['instansi_type'] = $type;
                $attrs['full_name'] = $fullName !== null ? mb_substr($fullName, 0, 255) : null;
                $attrs['domain'] = $domain !== '' ? mb_substr($domain, 0, 150) : null;
            }
            $department = Department::query()->create($attrs);
        } elseif ($hasExtendedColumns && $department->legacy_instansi_id === null) {
            $department->update(['legacy_instansi_id' => $instansiId, 'instansi_type' => $type]);
        }

        $canonicalEmail = $this->buildCanonicalEmail($type, $shortName);
        $user = User::query()
            ->with(['role', 'department'])
            ->where(function ($query) use ($department, $shortName, $canonicalEmail): void {
                $query->where('email', $canonicalEmail)
                    ->orWhere(function ($sub) use ($department, $shortName): void {
                        $sub->where('department_id', $department->id)
                            ->whereRaw('UPPER(name) = ?', [mb_strtoupper($shortName)]);
                    })
                    ->orWhere('name', $shortName);
            })
            ->first();

        if ($user === null) {
            $usedNips = User::query()->whereNotNull('nip')->pluck('nip')->flip()->map(fn () => true)->all();
            $usedEmails = User::query()->pluck('email')->mapWithKeys(fn ($e) => [mb_strtolower((string) $e) => true])->all();
            $phone = $this->cleanPhone((string) ($legacyRow->opd_oprtelp ?? '')) ?? '0218758605';
            $position = $this->buildOperatorPosition($type, (string) ($legacyRow->opd_oprnama ?? ''), (string) ($legacyRow->opd_oprjab ?? ''));

            $user = User::query()->create([
                'role_id' => $pegawaiRole->id,
                'department_id' => $department->id,
                'nip' => $this->generateUniqueSyncedNip($instansiId, $usedNips),
                'name' => mb_substr($shortName, 0, 255),
                'email' => $this->ensureUniqueEmail($canonicalEmail, $instansiId, $usedEmails),
                'phone' => $phone,
                'position' => $position,
                'account_status' => User::STATUS_ACTIVE,
                'verified_at' => now(),
                'password' => $storedHash,
            ]);
            $user->load(['role', 'department']);
        } elseif (! Hash::check($plainPassword, (string) $user->password)) {
            DB::table('users')->where('id', $user->id)->update([
                'password' => $storedHash,
                'updated_at' => now(),
            ]);
            $user->refresh();
        }

        return $user;
    }

    /**
     * Sinkronkan data instansi aktif dari app_md_instansi ke tabel departments dan users Laravel
     * tanpa menimpa password login yang sudah berjalan maupun menghapus tiket eksisting.
     *
     * @return array{
     *     synced_departments: int,
     *     created_departments: int,
     *     synced_users: int,
     *     created_users: int,
     *     skipped: bool,
     *     by_type: array<string, int>
     * }
     */
    public function syncMasterData(bool $dryRun = false): array
    {
        if (! $this->hasLegacyTable('app_md_instansi') || ! Schema::hasTable('departments') || ! Schema::hasTable('users')) {
            return [
                'synced_departments' => 0,
                'created_departments' => 0,
                'synced_users' => 0,
                'created_users' => 0,
                'skipped' => true,
                'by_type' => [],
            ];
        }

        $rows = DB::table('app_md_instansi')
            ->select([
                'id_instansi',
                'name_instansi',
                'comt_instansi',
                'type_instansi',
                'opd_web',
                'opd_oprnama',
                'opd_oprtelp',
                'opd_oprjab',
            ])
            ->where('flag_del', 0)
            ->whereIn('type_instansi', self::SYNCABLE_INSTANSI_TYPES)
            ->orderBy('type_instansi')
            ->orderBy('name_instansi')
            ->get();

        $byType = [];
        foreach ($rows as $row) {
            $type = strtoupper(trim((string) $row->type_instansi));
            $byType[$type] = ($byType[$type] ?? 0) + 1;
        }

        if ($dryRun) {
            return [
                'synced_departments' => $rows->count(),
                'created_departments' => 0,
                'synced_users' => $rows->count(),
                'created_users' => 0,
                'skipped' => false,
                'by_type' => $byType,
            ];
        }

        $pegawaiRole = Role::query()->firstOrCreate(
            ['slug' => Role::PEGAWAI],
            [
                'name' => 'Operator Instansi',
                'description' => 'Operator SKPD, Kecamatan, dan Desa pemohon layanan TALAS BOGOR.',
            ]
        );

        $defaultPasswordHash = Hash::make('password');
        $typeCounters = [];
        $syncedDepartments = 0;
        $createdDepartments = 0;
        $syncedUsers = 0;
        $createdUsers = 0;
        $hasExtendedColumns = Schema::hasColumns('departments', ['legacy_instansi_id', 'instansi_type', 'full_name', 'domain']);

        DB::transaction(function () use (
            $rows,
            $pegawaiRole,
            $defaultPasswordHash,
            $hasExtendedColumns,
            &$typeCounters,
            &$syncedDepartments,
            &$createdDepartments,
            &$syncedUsers,
            &$createdUsers,
        ): void {
            $allDepartments = Department::query()->get();
            /** @var array<int, Department> $departmentsByLegacyId */
            $departmentsByLegacyId = [];
            /** @var array<string, Department> $departmentsByName */
            $departmentsByName = [];
            /** @var array<string, bool> $usedDepartmentCodes */
            $usedDepartmentCodes = [];

            foreach ($allDepartments as $existingDept) {
                $usedDepartmentCodes[$existingDept->code] = true;
                if ($existingDept->code === 'ADMIN-DISKOMINFO') {
                    continue;
                }
                if ($hasExtendedColumns && $existingDept->legacy_instansi_id !== null) {
                    $departmentsByLegacyId[(int) $existingDept->legacy_instansi_id] = $existingDept;
                }
                $departmentsByName[mb_strtoupper(trim($existingDept->name))] = $existingDept;
            }

            $allUsers = User::query()->get();
            /** @var array<string, User> $usersByEmail */
            $usersByEmail = [];
            /** @var array<string, User> $usersByDeptAndName */
            $usersByDeptAndName = [];
            /** @var array<string, bool> $usedNips */
            $usedNips = [];

            foreach ($allUsers as $existingUser) {
                $usersByEmail[mb_strtolower(trim($existingUser->email))] = $existingUser;
                if ($existingUser->department_id !== null) {
                    $deptKey = $existingUser->department_id.'|'.mb_strtoupper(trim($existingUser->name));
                    $usersByDeptAndName[$deptKey] = $existingUser;
                }
                if ($existingUser->nip !== null && $existingUser->nip !== '') {
                    $usedNips[$existingUser->nip] = true;
                }
            }

            foreach ($rows as $row) {
                $instansiId = (int) $row->id_instansi;
                $shortName = trim((string) $row->name_instansi);
                $type = strtoupper(trim((string) $row->type_instansi));
                $fullName = $this->nullableCleanString($row->comt_instansi);
                $domain = $this->normalizeDomain((string) ($row->opd_web ?? ''));

                if ($shortName === '') {
                    continue;
                }

                $typeCounters[$type] = ($typeCounters[$type] ?? 0) + 1;

                $normalizedName = mb_strtoupper($shortName);
                $department = $departmentsByLegacyId[$instansiId]
                    ?? $departmentsByName[$normalizedName]
                    ?? null;
                $location = $this->resolveDepartmentLocation($type, $shortName, $domain, $fullName);

                $deptAttributes = [
                    'name' => mb_substr($shortName, 0, 180),
                    'location' => mb_substr($location, 0, 150),
                    'is_active' => true,
                ];

                if ($hasExtendedColumns) {
                    $deptAttributes['legacy_instansi_id'] = $instansiId;
                    $deptAttributes['instansi_type'] = $type;
                    $deptAttributes['full_name'] = $fullName !== null ? mb_substr($fullName, 0, 255) : null;
                    $deptAttributes['domain'] = $domain !== '' ? mb_substr($domain, 0, 150) : null;
                }

                if ($department === null) {
                    $newCode = $this->generateUniqueDepartmentCode($type, $typeCounters[$type], $usedDepartmentCodes);
                    $deptAttributes['code'] = $newCode;
                    $department = Department::query()->create($deptAttributes);
                    $usedDepartmentCodes[$newCode] = true;
                    $createdDepartments++;
                } else {
                    $department->update($deptAttributes);
                }
                $departmentsByLegacyId[$instansiId] = $department;
                $departmentsByName[$normalizedName] = $department;
                $syncedDepartments++;

                $baseEmail = $this->buildCanonicalEmail($type, $shortName);
                $deptUserKey = $department->id.'|'.$normalizedName;
                $existingUser = $usersByEmail[$baseEmail]
                    ?? $usersByDeptAndName[$deptUserKey]
                    ?? null;

                $realPhone = $this->cleanPhone((string) ($row->opd_oprtelp ?? ''));
                $operatorLabel = $this->buildOperatorPosition($type, (string) ($row->opd_oprnama ?? ''), (string) ($row->opd_oprjab ?? ''));

                if ($existingUser === null) {
                    $newNip = $this->generateUniqueSyncedNip($instansiId, $usedNips);
                    $email = $this->ensureUniqueEmail($baseEmail, $instansiId, $usersByEmail);
                    $createdUser = User::query()->create([
                        'role_id' => $pegawaiRole->id,
                        'department_id' => $department->id,
                        'nip' => $newNip,
                        'name' => mb_substr($shortName, 0, 255),
                        'email' => $email,
                        'phone' => $realPhone ?? '0218758605',
                        'position' => $operatorLabel,
                        'account_status' => User::STATUS_ACTIVE,
                        'verified_at' => now(),
                        'password' => $defaultPasswordHash,
                    ]);
                    $usedNips[$newNip] = true;
                    $usersByEmail[$email] = $createdUser;
                    $usersByDeptAndName[$deptUserKey] = $createdUser;
                    $createdUsers++;
                } else {
                    $updateUser = [
                        'department_id' => $department->id,
                        'position' => $operatorLabel,
                    ];
                    if ($realPhone !== null) {
                        $updateUser['phone'] = $realPhone;
                    }
                    $existingUser->update($updateUser);
                }
                $syncedUsers++;
            }
        });

        return [
            'synced_departments' => $syncedDepartments,
            'created_departments' => $createdDepartments,
            'synced_users' => $syncedUsers,
            'created_users' => $createdUsers,
            'skipped' => false,
            'by_type' => $byType,
        ];
    }

    private function hasLegacyTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            try {
                $this->tableExistsCache[$table] = Schema::hasTable($table);
            } catch (\Throwable) {
                $this->tableExistsCache[$table] = false;
            }
        }

        return $this->tableExistsCache[$table];
    }

    /**
     * Muat agregasi aplikasi OPD dari app_md_webdata + app_md_instansi + app_pmd_assesment.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     opd_count: int,
     *     total_aplikasi: int,
     *     aktif_count: int,
     *     nonaktif_count: int,
     *     unused_count: int,
     *     diskominfo_host_count: int,
     *     dinas_host_count: int,
     *     assessed_count: int,
     *     smart_city_dimensi: array<int, array{dimensi: string, jumlah: int, persen: string}>
     * }|null
     */
    private function loadAplikasiDataset(): ?array
    {
        if (! $this->hasLegacyTable('app_md_webdata') || ! $this->hasLegacyTable('app_md_instansi')) {
            return null;
        }

        $records = DB::table('app_md_webdata as w')
            ->join('app_md_instansi as i', 'i.id_instansi', '=', 'w.id_instansi')
            ->select([
                'i.id_instansi',
                'i.name_instansi',
                'w.app_state',
                'w.app_host',
                'w.app_laypemdi',
                'w.app_smartcity',
            ])
            ->where('w.flag_del', 0)
            ->where('i.flag_del', 0)
            ->get();

        if ($records->isEmpty()) {
            return null;
        }

        $groupedByInstansi = [];
        $aktifCount = 0;
        $nonaktifCount = 0;
        $unusedCount = 0;
        $diskominfoHostCount = 0;
        $dinasHostCount = 0;
        $smartCityCounts = [];

        foreach ($records as $record) {
            $instansiId = (int) $record->id_instansi;
            $instansiName = trim((string) $record->name_instansi);
            if (! isset($groupedByInstansi[$instansiId])) {
                $groupedByInstansi[$instansiId] = [
                    'instansi' => $instansiName,
                    'jumlah' => 0,
                    'prioritas' => 0,
                    'tematik' => 0,
                    'instansional' => 0,
                    'lainnya' => 0,
                ];
            }

            $groupedByInstansi[$instansiId]['jumlah']++;

            $layPemdi = strtoupper(trim((string) ($record->app_laypemdi ?? '')));
            if ($layPemdi === 'LAYANAN PRIORITAS') {
                $groupedByInstansi[$instansiId]['prioritas']++;
            } elseif ($layPemdi === 'LAYANAN TEMATIK') {
                $groupedByInstansi[$instansiId]['tematik']++;
            } elseif ($layPemdi === 'LAYANAN INSTANSIONAL') {
                $groupedByInstansi[$instansiId]['instansional']++;
            } elseif ($layPemdi === 'LAINNYA') {
                $groupedByInstansi[$instansiId]['lainnya']++;
            }

            $state = trim((string) ($record->app_state ?? ''));
            if ($state === 'Aktif') {
                $aktifCount++;
            } elseif ($state === 'Tidak Aktif') {
                $nonaktifCount++;
            } elseif ($state === 'Tidak Digunakan') {
                $unusedCount++;
            }

            $host = trim((string) ($record->app_host ?? ''));
            if ($host === 'Server Diskominfo') {
                $diskominfoHostCount++;
            } elseif ($host === 'Server Dinas') {
                $dinasHostCount++;
            }

            $dimensi = trim((string) ($record->app_smartcity ?? ''));
            if ($dimensi === '' || $dimensi === '-') {
                $dimensi = 'Lainnya';
            }
            $smartCityCounts[$dimensi] = ($smartCityCounts[$dimensi] ?? 0) + 1;
        }

        $instansiList = array_values($groupedByInstansi);
        usort(
            $instansiList,
            static fn (array $a, array $b): int => strcasecmp($a['instansi'], $b['instansi'])
        );

        $rows = [];
        foreach ($instansiList as $idx => $item) {
            $rows[] = array_merge(['no' => $idx + 1], $item);
        }

        $totalAplikasi = $records->count();
        arsort($smartCityCounts);
        $smartCityDimensi = [];
        foreach ($smartCityCounts as $dimName => $dimCount) {
            $smartCityDimensi[] = [
                'dimensi' => (string) $dimName,
                'jumlah' => (int) $dimCount,
                'persen' => number_format(($dimCount / max(1, $totalAplikasi)) * 100, 1, ',', '.').'%',
            ];
        }

        $assessedCount = $this->hasLegacyTable('app_pmd_assesment')
            ? (int) DB::table('app_pmd_assesment')->where('flag_del', 0)->distinct()->count('id_webdata')
            : 57;

        return [
            'rows' => $rows,
            'opd_count' => count($rows),
            'total_aplikasi' => $totalAplikasi,
            'aktif_count' => $aktifCount,
            'nonaktif_count' => $nonaktifCount,
            'unused_count' => $unusedCount,
            'diskominfo_host_count' => $diskominfoHostCount,
            'dinas_host_count' => $dinasHostCount,
            'assessed_count' => $assessedCount,
            'smart_city_dimensi' => $smartCityDimensi,
        ];
    }

    /**
     * Muat daftar website resmi bogorkab.go.id dari app_md_instansi.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     total: int,
     *     by_type: array<string, int>
     * }|null
     */
    private function loadWebsiteDataset(): ?array
    {
        if (! $this->hasLegacyTable('app_md_instansi')) {
            return null;
        }

        $records = DB::table('app_md_instansi')
            ->select(['name_instansi', 'type_instansi', 'opd_web'])
            ->where('flag_del', 0)
            ->whereIn('type_instansi', self::WEBSITE_INSTANSI_TYPES)
            ->whereNotNull('opd_web')
            ->get();

        $items = [];
        $byType = [];

        foreach ($records as $record) {
            $domain = $this->normalizeDomain((string) ($record->opd_web ?? ''));
            $instansi = trim((string) $record->name_instansi);
            $kategori = strtoupper(trim((string) $record->type_instansi));
            if ($domain === '' || $instansi === '') {
                continue;
            }

            $byType[$kategori] = ($byType[$kategori] ?? 0) + 1;
            $items[] = [
                'instansi' => $instansi,
                'domain' => $domain,
                'url' => 'https://'.$domain,
                'kategori' => $kategori,
            ];
        }

        if ($items === []) {
            return null;
        }

        usort($items, static function (array $a, array $b): int {
            $rankA = self::WEBSITE_TYPE_ORDER[$a['kategori']] ?? 99;
            $rankB = self::WEBSITE_TYPE_ORDER[$b['kategori']] ?? 99;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return strcasecmp($a['instansi'], $b['instansi']);
        });

        $rows = [];
        foreach ($items as $idx => $item) {
            $rows[] = array_merge(['no' => $idx + 1], $item);
        }

        return [
            'rows' => $rows,
            'total' => count($rows),
            'by_type' => $byType,
        ];
    }

    /**
     * Muat direktori domain desa.id dari app_dat_webdesa + app_md_kec + app_md_kel.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     total: int,
     *     sudah: int,
     *     belum: int,
     *     platform: string,
     *     riwayat_tahunan: string
     * }|null
     */
    private function loadDesaidDataset(): ?array
    {
        if (! $this->hasLegacyTable('app_dat_webdesa') || ! $this->hasLegacyTable('app_md_kec') || ! $this->hasLegacyTable('app_md_kel')) {
            return null;
        }

        $records = DB::table('app_dat_webdesa as w')
            ->leftJoin('app_md_kec as kec', 'kec.id_kec', '=', 'w.id_kec')
            ->leftJoin('app_md_kel as kel', 'kel.id_kel', '=', 'w.id_kel')
            ->select([
                'w.id_webdesa',
                'w.web_addr',
                'w.reg_thn',
                'w.web_form',
                'kec.name_kec',
                'kel.name_kel',
            ])
            ->where('w.flag_del', 0)
            ->orderBy('w.id_webdesa')
            ->get();

        if ($records->isEmpty()) {
            return null;
        }

        $rows = [];
        $sudah = 0;
        $belum = 0;
        $yearlyCounts = [];
        $platformCounts = [];

        foreach ($records as $idx => $record) {
            $domain = $this->normalizeDomain((string) ($record->web_addr ?? ''));
            $isRegistered = $domain !== '';
            if ($isRegistered) {
                $sudah++;
            } else {
                $belum++;
            }

            $platform = trim((string) ($record->web_form ?? ''));
            if ($platform === '') {
                $platform = 'SIDEKA-NG';
            }
            $platformCounts[$platform] = ($platformCounts[$platform] ?? 0) + 1;

            $year = (int) ($record->reg_thn ?? 0);
            if ($year > 0) {
                $yearlyCounts[$year] = ($yearlyCounts[$year] ?? 0) + 1;
            }

            $rows[] = [
                'no' => $idx + 1,
                'domain' => $domain,
                'url' => $domain !== '' ? 'http://'.$domain : '#',
                'desa' => trim((string) ($record->name_kel ?? '')),
                'kecamatan' => trim((string) ($record->name_kec ?? '')),
                'register' => $isRegistered ? 'Sudah' : 'Belum',
                'platform' => $platform,
            ];
        }

        ksort($yearlyCounts);
        $riwayatParts = [];
        foreach ($yearlyCounts as $year => $cnt) {
            $riwayatParts[] = "{$year} ({$cnt})";
        }

        arsort($platformCounts);
        $primaryPlatform = (string) (array_key_first($platformCounts) ?? 'SIDEKA-NG');

        return [
            'rows' => $rows,
            'total' => count($rows),
            'sudah' => $sudah,
            'belum' => $belum,
            'platform' => $primaryPlatform,
            'riwayat_tahunan' => implode(' · ', $riwayatParts),
        ];
    }

    /**
     * Muat ringkasan domain dan jumlah aspek/indikator SPBE dari talasdb jika tersedia.
     *
     * @return array{
     *     total_aspek: int,
     *     total_indikator: int,
     *     domains: array<int, float>,
     *     aspek_scores: array<int, float>,
     *     indicators: array<int, array{
     *         uraian: string,
     *         kolab: string,
     *         koord: string|null,
     *         l_2025: int,
     *         l_2024: int|null
     *     }>
     * }|null
     */
    private function loadSpbeMetrics(): ?array
    {
        if (! $this->hasLegacyTable('app_md_spbedomain') || ! $this->hasLegacyTable('app_md_spbeaspek') || ! $this->hasLegacyTable('app_md_spbeindikator')) {
            return null;
        }

        $totalAspek = (int) DB::table('app_md_spbeaspek')->where('flag_del', 0)->count();
        $totalIndikator = (int) DB::table('app_md_spbeindikator')->where('flag_del', 0)->count();

        $domains = [];
        $domainRows = DB::table('app_md_spbedomain')
            ->select(['id_spbedomain', 'val_spbedomain'])
            ->where('flag_del', 0)
            ->orderBy('id_spbedomain')
            ->get();

        foreach ($domainRows as $row) {
            $domains[(int) $row->id_spbedomain] = (float) $row->val_spbedomain;
        }

        if ($totalAspek === 0 || $totalIndikator === 0 || $domains === []) {
            return null;
        }

        $aspekScores = [];
        if (Schema::hasColumns('app_md_spbeaspek', ['id_spbeaspek', 'val_spbeaspek'])) {
            $aspekRows = DB::table('app_md_spbeaspek')
                ->select(['id_spbeaspek', 'val_spbeaspek'])
                ->where('flag_del', 0)
                ->orderBy('id_spbeaspek')
                ->get();

            foreach ($aspekRows as $aspekRow) {
                $aspekScores[(int) $aspekRow->id_spbeaspek] = (float) $aspekRow->val_spbeaspek;
            }
        }

        $bidangSubNames = [];
        if ($this->hasLegacyTable('app_md_bidangsub') && Schema::hasColumns('app_md_bidangsub', ['id_bidangsub', 'name_bidangsub'])) {
            $subRows = DB::table('app_md_bidangsub')
                ->select(['id_bidangsub', 'name_bidangsub'])
                ->where('flag_del', 0)
                ->get();
            foreach ($subRows as $subRow) {
                $bidangSubNames[(int) $subRow->id_bidangsub] = trim((string) $subRow->name_bidangsub);
            }
        }

        $scores2024 = [];
        if ($this->hasLegacyTable('app_md_spbeindikator2024') && Schema::hasColumns('app_md_spbeindikator2024', ['id_spbeindikator', 'val_hasilspbe'])) {
            $rows2024 = DB::table('app_md_spbeindikator2024')
                ->select(['id_spbeindikator', 'val_hasilspbe'])
                ->where('flag_del', 0)
                ->get();
            foreach ($rows2024 as $row2024) {
                $scores2024[(int) $row2024->id_spbeindikator] = (int) $row2024->val_hasilspbe;
            }
        }

        $indicators = [];
        if (Schema::hasColumns('app_md_spbeindikator', ['id_spbeindikator', 'name_spbeindikator', 'id_bidangsub', 'comt_kolab', 'val_hasilspbe'])) {
            $indikatorRows = DB::table('app_md_spbeindikator')
                ->select(['id_spbeindikator', 'name_spbeindikator', 'id_bidangsub', 'comt_kolab', 'val_hasilspbe'])
                ->where('flag_del', 0)
                ->orderBy('id_spbeindikator')
                ->get();

            foreach ($indikatorRows as $indRow) {
                $indId = (int) $indRow->id_spbeindikator;
                $subId = (int) ($indRow->id_bidangsub ?? 0);
                $kolabRaw = trim((string) ($indRow->comt_kolab ?? '-'));
                $indicators[$indId] = [
                    'uraian' => trim((string) $indRow->name_spbeindikator),
                    'kolab' => $kolabRaw !== '' ? $kolabRaw : '-',
                    'koord' => $bidangSubNames[$subId] ?? null,
                    'l_2025' => (int) $indRow->val_hasilspbe,
                    'l_2024' => $scores2024[$indId] ?? null,
                ];
            }
        }

        return [
            'total_aspek' => $totalAspek,
            'total_indikator' => $totalIndikator,
            'domains' => $domains,
            'aspek_scores' => $aspekScores,
            'indicators' => $indicators,
        ];
    }

    /**
     * @param  array<string, mixed>  $talas
     * @param  array<string, mixed>  $aplikasiData
     * @return array<string, mixed>
     */
    private function applyAplikasiMetrics(array $talas, array $aplikasiData): array
    {
        $totalApp = (int) $aplikasiData['total_aplikasi'];
        $opdCount = (int) $aplikasiData['opd_count'];
        $aktif = (int) $aplikasiData['aktif_count'];
        $nonaktif = (int) $aplikasiData['nonaktif_count'];
        $unused = (int) $aplikasiData['unused_count'];

        $talas['direktori']['aplikasi']['total_baris_asli'] = $opdCount;
        $talas['direktori']['aplikasi']['total_item'] = $totalApp;
        $talas['direktori']['aplikasi']['kartu_kpi'] = [
            ['kode' => 'total', 'label' => 'Total Aplikasi', 'nilai' => (string) $totalApp, 'nada' => 'primary'],
            ['kode' => 'aktif', 'label' => 'Aplikasi Aktif', 'nilai' => (string) $aktif, 'nada' => 'emerald'],
            ['kode' => 'nonaktif', 'label' => 'Tidak Aktif', 'nilai' => (string) $nonaktif, 'nada' => 'amber'],
            ['kode' => 'unused', 'label' => 'Tidak Digunakan', 'nilai' => (string) $unused, 'nada' => 'neutral'],
        ];

        $talas['smart_city']['total_aplikasi'] = $totalApp;
        $talas['smart_city']['dimensi_aplikasi'] = $aplikasiData['smart_city_dimensi'];

        foreach ($talas['ekosistem'] ?? [] as $idx => $mod) {
            if (($mod['kode'] ?? '') === 'dashboard') {
                $talas['ekosistem'][$idx]['metrik'] = "{$aktif} Aplikasi Aktif";
                $talas['ekosistem'][$idx]['keterangan'] = sprintf(
                    'Sebaran %d aplikasi (%d Server Diskominfo, %d Server Dinas) serta asesmen %d layanan',
                    $totalApp,
                    (int) $aplikasiData['diskominfo_host_count'],
                    (int) $aplikasiData['dinas_host_count'],
                    (int) $aplikasiData['assessed_count'],
                );
            }
        }

        foreach ($talas['rekap'] ?? [] as $idx => $rekapItem) {
            if (($rekapItem['kode'] ?? '') === 'aplikasi') {
                $talas['rekap'][$idx]['jumlah'] = $totalApp;
                $talas['rekap'][$idx]['keterangan'] = "Tersebar pada {$opdCount} instansi dan perangkat daerah";
            }
        }

        return $talas;
    }

    /**
     * @param  array<string, mixed>  $talas
     * @param  array<string, mixed>  $websiteData
     * @return array<string, mixed>
     */
    private function applyWebsiteMetrics(array $talas, array $websiteData): array
    {
        $total = (int) $websiteData['total'];
        /** @var array<string, int> $byType */
        $byType = $websiteData['by_type'];

        $pemkab = $byType['PEMKAB'] ?? 0;
        $skpd = $byType['SKPD'] ?? 0;
        $kecamatan = $byType['KECAMATAN'] ?? 0;
        $kelurahan = $byType['KELURAHAN'] ?? 0;
        $lainnya = $byType['LAINNYA'] ?? 0;
        $otherCombined = $pemkab + $kelurahan + $lainnya;

        $talas['direktori']['website']['total_baris_asli'] = $total;
        $talas['direktori']['website']['total_item'] = $total;
        $talas['direktori']['website']['wilayah_ringkas'] = "{$pemkab} Pemkab · {$skpd} SKPD · {$kecamatan} Kecamatan · {$kelurahan} Kelurahan · {$lainnya} Lainnya";
        $talas['direktori']['website']['kartu_kpi'] = [
            ['kode' => 'total', 'label' => 'Total Website', 'nilai' => (string) $total, 'nada' => 'primary'],
            ['kode' => 'skpd', 'label' => 'OPD / SKPD', 'nilai' => (string) $skpd, 'nada' => 'emerald'],
            ['kode' => 'kecamatan', 'label' => 'Kecamatan', 'nilai' => (string) $kecamatan, 'nada' => 'emerald'],
            ['kode' => 'lainnya', 'label' => 'Pemkab, Kel. & Lainnya', 'nilai' => (string) $otherCombined, 'nada' => 'neutral'],
        ];

        foreach ($talas['rekap'] ?? [] as $idx => $rekapItem) {
            if (($rekapItem['kode'] ?? '') === 'website') {
                $talas['rekap'][$idx]['jumlah'] = $total;
                $talas['rekap'][$idx]['keterangan'] = "{$pemkab} Pemkab, {$skpd} OPD/SKPD, {$kecamatan} Kecamatan, {$kelurahan} Kelurahan, {$lainnya} Lainnya";
            }
        }

        return $talas;
    }

    /**
     * @param  array<string, mixed>  $talas
     * @param  array<string, mixed>  $desaidData
     * @return array<string, mixed>
     */
    private function applyDesaidMetrics(array $talas, array $desaidData): array
    {
        $total = (int) $desaidData['total'];
        $sudah = (int) $desaidData['sudah'];
        $belum = (int) $desaidData['belum'];
        $platform = (string) $desaidData['platform'];

        $talas['direktori']['desaid']['total_baris_asli'] = $total;
        $talas['direktori']['desaid']['total_item'] = $total;
        $talas['direktori']['desaid']['riwayat_tahunan'] = (string) $desaidData['riwayat_tahunan'];
        $talas['direktori']['desaid']['kartu_kpi'] = [
            ['kode' => 'total', 'label' => 'Jumlah Desa', 'nilai' => (string) $total, 'nada' => 'primary'],
            ['kode' => 'sudah', 'label' => 'Sudah Registrasi', 'nilai' => (string) $sudah, 'nada' => 'emerald'],
            ['kode' => 'belum', 'label' => 'Belum Registrasi', 'nilai' => (string) $belum, 'nada' => 'neutral'],
            ['kode' => 'platform', 'label' => 'Platform Aktif', 'nilai' => $platform, 'nada' => 'amber'],
        ];

        foreach ($talas['rekap'] ?? [] as $idx => $rekapItem) {
            if (($rekapItem['kode'] ?? '') === 'desaid') {
                $talas['rekap'][$idx]['jumlah'] = $total;
                $talas['rekap'][$idx]['keterangan'] = "{$sudah} desa aktif pada platform {$platform}";
            }
        }

        return $talas;
    }

    /**
     * @param  array<string, mixed>  $talas
     * @param  array{
     *     total_aspek: int,
     *     total_indikator: int,
     *     domains: array<int, float>,
     *     aspek_scores?: array<int, float>,
     *     indicators?: array<int, array{uraian: string, kolab: string, koord: string|null, l_2025: int, l_2024: int|null}>
     * }  $spbeData
     * @return array<string, mixed>
     */
    private function applySpbeMetrics(array $talas, array $spbeData): array
    {
        $talas['spbe']['total_aspek'] = $spbeData['total_aspek'];
        $talas['spbe']['total_indikator'] = $spbeData['total_indikator'];

        foreach ($talas['spbe']['domain_ringkas'] ?? [] as $idx => $dom) {
            $domainOrder = $idx + 1;
            if (! isset($spbeData['domains'][$domainOrder])) {
                continue;
            }

            $dbValue = $spbeData['domains'][$domainOrder];
            $cfgValue = (float) str_replace(',', '.', (string) ($dom['nilai_2025'] ?? '0'));

            // Perbarui nilai & selisih domain bila angka di database berbeda di atas 2 angka desimal
            if (abs($dbValue - round($cfgValue, 2)) >= 0.005) {
                $prevValue = (float) str_replace(',', '.', (string) ($dom['nilai_2024'] ?? '0'));
                $delta = $dbValue - $prevValue;
                $talas['spbe']['domain_ringkas'][$idx]['nilai_2025'] = number_format($dbValue, 2, ',', '');
                $talas['spbe']['domain_ringkas'][$idx]['selisih'] = ($delta > 0 ? '+' : '').number_format($delta, 2, ',', '');
            }
        }

        $aspekScores = $spbeData['aspek_scores'] ?? [];
        $indicators = $spbeData['indicators'] ?? [];

        foreach ($talas['spbe']['domain_detail'] ?? [] as $domainId => $domainMeta) {
            foreach ($domainMeta['aspek'] ?? [] as $aspekIdx => $aspekMeta) {
                $aspekId = (int) ($aspekMeta['id'] ?? 0);
                if (isset($aspekScores[$aspekId])) {
                    $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['nilai'] = number_format($aspekScores[$aspekId], 2, '.', '');
                }

                foreach ($aspekMeta['indikator'] ?? [] as $indIdx => $indMeta) {
                    $indNo = (int) ($indMeta['no'] ?? 0);
                    if (! isset($indicators[$indNo])) {
                        continue;
                    }

                    $dbInd = $indicators[$indNo];
                    $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['indikator'][$indIdx]['uraian'] = $dbInd['uraian'];
                    $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['indikator'][$indIdx]['kolab'] = $dbInd['kolab'];
                    $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['indikator'][$indIdx]['l_2025'] = $dbInd['l_2025'];

                    if ($dbInd['koord'] !== null && $dbInd['koord'] !== '') {
                        $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['indikator'][$indIdx]['koord'] = $dbInd['koord'];
                    }
                    if ($dbInd['l_2024'] !== null) {
                        $talas['spbe']['domain_detail'][$domainId]['aspek'][$aspekIdx]['indikator'][$indIdx]['l_2024'] = $dbInd['l_2024'];
                    }
                }
            }
        }

        return $talas;
    }

    /**
     * @param  array<string, mixed>  $talas
     * @param  array<string, array<int, array<string, mixed>>>  $directory
     * @return array<string, mixed>
     */
    private function refreshRekapTotal(array $talas, array $directory): array
    {
        $appTotal = 0;
        foreach ($directory['aplikasi'] ?? [] as $appRow) {
            $appTotal += (int) ($appRow['jumlah'] ?? 0);
        }
        $webTotal = count($directory['website'] ?? []);
        $desaTotal = count($directory['desaid'] ?? []);
        $grandTotal = $appTotal + $webTotal + $desaTotal;
        $maxRef = max(1, $appTotal, $webTotal, $desaTotal);

        foreach ($talas['rekap'] ?? [] as $idx => $rekapItem) {
            $code = (string) ($rekapItem['kode'] ?? '');
            if ($code === 'total') {
                $talas['rekap'][$idx]['jumlah'] = $grandTotal;
                $talas['rekap'][$idx]['max_referensi'] = $grandTotal;
            } else {
                $talas['rekap'][$idx]['max_referensi'] = $maxRef;
            }
        }

        return $talas;
    }

    /**
     * @param  array<string, bool>  $usedDepartmentCodes
     */
    private function generateUniqueDepartmentCode(string $type, int $sequence, array $usedDepartmentCodes): string
    {
        $prefix = match ($type) {
            'KECAMATAN' => 'KEC',
            'KELURAHAN' => 'KEL',
            default => $type,
        };

        $seq = $sequence;
        do {
            $candidate = $prefix.'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = isset($usedDepartmentCodes[$candidate]);
            $seq++;
        } while ($exists);

        return $candidate;
    }

    private function buildCanonicalEmail(string $type, string $shortName): string
    {
        $groupSuffix = match ($type) {
            'KECAMATAN' => 'kec',
            'DESA' => 'desa',
            'KELURAHAN' => 'kel',
            'PEMKAB' => 'pemkab',
            'LAINNYA' => 'instansi',
            default => 'skpd',
        };

        $slug = Str::slug($shortName);
        if ($slug === '') {
            $slug = 'instansi-'.substr(md5($shortName), 0, 8);
        }

        return $slug.'@'.$groupSuffix.'.bogorkab.go.id';
    }

    /**
     * @param  array<string, User>  $usersByEmail
     */
    private function ensureUniqueEmail(string $baseEmail, int $instansiId, array $usersByEmail): string
    {
        if (! isset($usersByEmail[$baseEmail])) {
            return $baseEmail;
        }

        [$localPart, $domainPart] = explode('@', $baseEmail, 2);

        return "{$localPart}-{$instansiId}@{$domainPart}";
    }

    /**
     * @param  array<string, bool>  $usedNips
     */
    private function generateUniqueSyncedNip(int $instansiId, array $usedNips): string
    {
        $seq = $instansiId;
        do {
            $candidate = '1996'.str_pad((string) $seq, 14, '0', STR_PAD_LEFT);
            $exists = isset($usedNips[$candidate]);
            $seq += 1000;
        } while ($exists);

        return $candidate;
    }

    private function resolveDepartmentLocation(string $type, string $shortName, string $domain, ?string $fullName): string
    {
        if ($domain !== '') {
            return $domain;
        }

        if ($fullName !== null && $fullName !== '') {
            return $fullName;
        }

        return match ($type) {
            'KECAMATAN' => 'Wilayah '.$shortName,
            'DESA', 'KELURAHAN' => 'Pemerintah '.$shortName,
            default => 'Pemkab Bogor',
        };
    }

    private function cleanPhone(string $rawPhone): ?string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim($rawPhone)) ?? '';
        if ($cleaned === '' || $cleaned === '-' || mb_strlen($cleaned) < 5) {
            return null;
        }

        return mb_substr($cleaned, 0, 30);
    }

    private function buildOperatorPosition(string $type, string $oprName, string $oprJab): string
    {
        $cleanName = trim($oprName);
        $cleanJab = trim($oprJab);

        if ($cleanName !== '' && $cleanName !== '-' && $cleanJab !== '' && $cleanJab !== '-') {
            return mb_substr("{$cleanJab} - {$cleanName}", 0, 120);
        }

        if ($cleanName !== '' && $cleanName !== '-') {
            return mb_substr("Operator ({$cleanName})", 0, 120);
        }

        if ($cleanJab !== '' && $cleanJab !== '-') {
            return mb_substr($cleanJab, 0, 120);
        }

        return 'Operator '.strtoupper($type);
    }

    private function normalizeDomain(string $rawDomain): string
    {
        $cleaned = trim($rawDomain);
        if ($cleaned === '' || $cleaned === '-') {
            return '';
        }

        return trim((string) preg_replace('#^https?://#i', '', $cleaned), "/ \t\n\r\0\x0B");
    }

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $snapshotInstansiCache = null;

    /**
     * Ambil data penilaian pengelolaan website pemerintah (Scoreweb) berdasarkan kategori wilayah.
     *
     * Rumus resmi TALAS BOGOR:
     * - Nilai1 = Jumlah Konten * 60%
     * - Nilai2 = Jumlah Inovasi * 100 * 40%
     * - Total  = Nilai1 + Nilai2
     *
     * @return array<int, array{
     *     no: int,
     *     id: int,
     *     instansi: string,
     *     website: string,
     *     website_url: string|null,
     *     konten: int,
     *     update_iso: string,
     *     update_label: string,
     *     inovasi: int,
     *     nilai1: float,
     *     nilai2: float,
     *     total: float,
     *     nilai1_label: string,
     *     nilai2_label: string,
     *     total_label: string
     * }>
     */
    public function getScorewebRows(string $webType = 'KECAMATAN'): array
    {
        $normalizedType = strtoupper(trim($webType));
        $rawRows = $this->loadRawScorewebInstansi($normalizedType);

        $rows = [];
        foreach ($rawRows as $index => $raw) {
            $website = $this->normalizeDomain((string) ($raw['opd_web'] ?? ''));
            $konten = max(0, (int) ($raw['jum_konten'] ?? 0));
            $inovasi = max(0, (int) ($raw['jum_inovasi'] ?? 0));

            $nilai1 = round($konten * 0.6, 1);
            $nilai2 = round($inovasi * 100 * 0.4, 1);
            $total = round($nilai1 + $nilai2, 1);

            [$updateIso, $updateLabel] = $this->formatScorewebDate((string) ($raw['last_update'] ?? ''));

            $rows[] = [
                'no' => $index + 1,
                'id' => (int) ($raw['id_instansi'] ?? ($index + 1)),
                'instansi' => trim((string) ($raw['name_instansi'] ?? '-')),
                'website' => $website,
                'website_url' => $website !== '' ? 'https://'.$website : null,
                'konten' => $konten,
                'update_iso' => $updateIso,
                'update_label' => $updateLabel,
                'inovasi' => $inovasi,
                'nilai1' => $nilai1,
                'nilai2' => $nilai2,
                'total' => $total,
                'nilai1_label' => $this->formatScoreNumber($nilai1),
                'nilai2_label' => $this->formatScoreNumber($nilai2),
                'total_label' => $this->formatScoreNumber($total),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadRawScorewebInstansi(string $normalizedType): array
    {
        if (
            $this->hasLegacyTable('app_md_instansi')
            && Schema::hasColumns('app_md_instansi', [
                'id_instansi',
                'name_instansi',
                'type_instansi',
                'opd_web',
                'jum_konten',
                'jum_inovasi',
                'last_update',
                'flag_del',
            ])
        ) {
            $dbRows = DB::table('app_md_instansi')
                ->select(['id_instansi', 'name_instansi', 'type_instansi', 'opd_web', 'jum_konten', 'jum_inovasi', 'last_update'])
                ->where('flag_del', 0)
                ->where('type_instansi', $normalizedType)
                ->orderBy('id_instansi')
                ->get();

            if ($dbRows->isNotEmpty()) {
                return $dbRows
                    ->map(static fn (object $row): array => [
                        'id_instansi' => (int) $row->id_instansi,
                        'name_instansi' => (string) $row->name_instansi,
                        'type_instansi' => (string) $row->type_instansi,
                        'opd_web' => (string) ($row->opd_web ?? ''),
                        'jum_konten' => (int) ($row->jum_konten ?? 0),
                        'jum_inovasi' => (int) ($row->jum_inovasi ?? 0),
                        'last_update' => (string) ($row->last_update ?? ''),
                    ])
                    ->values()
                    ->all();
            }
        }

        if (self::$snapshotInstansiCache === null) {
            self::$snapshotInstansiCache = $this->readSnapshotInstansiFallback();
        }

        $filtered = array_filter(
            self::$snapshotInstansiCache,
            static fn (array $item): bool => (int) ($item['flag_del'] ?? 0) === 0
                && strtoupper((string) ($item['type_instansi'] ?? '')) === $normalizedType,
        );

        usort(
            $filtered,
            static fn (array $a, array $b): int => ((int) ($a['id_instansi'] ?? 0)) <=> ((int) ($b['id_instansi'] ?? 0)),
        );

        return array_values($filtered);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readSnapshotInstansiFallback(): array
    {
        $candidates = [
            database_path('snapshots/talas_latest.json.gz'),
            database_path('snapshots/talas_baseline.json.gz'),
        ];

        foreach ($candidates as $path) {
            if (! is_file($path)) {
                continue;
            }

            $compressed = @file_get_contents($path);
            if ($compressed === false) {
                continue;
            }

            $decodedJson = @gzdecode($compressed);
            if ($decodedJson === false) {
                continue;
            }

            $payload = json_decode($decodedJson, true);
            if (is_array($payload) && isset($payload['legacy']['app_md_instansi']) && is_array($payload['legacy']['app_md_instansi'])) {
                /** @var array<int, array<string, mixed>> $instansiRows */
                $instansiRows = $payload['legacy']['app_md_instansi'];

                return $instansiRows;
            }
        }

        return [];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function formatScorewebDate(string $rawDate): array
    {
        $trimmed = trim($rawDate);
        if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
            return ['', '-'];
        }

        $timestamp = strtotime($trimmed);
        if ($timestamp === false) {
            return ['', $trimmed];
        }

        return [date('Y-m-d', $timestamp), date('d/m/Y', $timestamp)];
    }

    private function formatScoreNumber(float $value): string
    {
        if (abs($value - round($value)) < 0.001) {
            return (string) (int) round($value);
        }

        return number_format($value, 1, '.', '');
    }

    private function nullableCleanString(mixed $value): ?string
    {
        $cleaned = trim((string) ($value ?? ''));

        return ($cleaned === '' || $cleaned === '-') ? null : $cleaned;
    }
}
