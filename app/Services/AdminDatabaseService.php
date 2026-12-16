<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use stdClass;

class AdminDatabaseService
{
    /**
     * Pemetaan 6 sub menu Data Website Instansi ke kategori database app_md_instansi.
     *
     * @var array<string, array{
     *     slug: string,
     *     type: string,
     *     label: string,
     *     short_label: string,
     *     description: string
     * }>
     */
    public const WEBSITE_CATEGORIES = [
        'kabupaten' => [
            'slug' => 'kabupaten',
            'type' => 'PEMKAB',
            'label' => 'Website Kabupaten',
            'short_label' => 'Kabupaten',
            'description' => 'Portal induk resmi Pemerintah Kabupaten Bogor dengan domain utama bogorkab.go.id.',
        ],
        'dinas' => [
            'slug' => 'dinas',
            'type' => 'SKPD',
            'label' => 'Website Dinas',
            'short_label' => 'Dinas',
            'description' => 'Data website resmi seluruh Perangkat Daerah / SKPD dan RSUD di Kabupaten Bogor.',
        ],
        'kecamatan' => [
            'slug' => 'kecamatan',
            'type' => 'KECAMATAN',
            'label' => 'Website Kecamatan',
            'short_label' => 'Kecamatan',
            'description' => 'Data website resmi seluruh Kecamatan beserta metrik konten, inovasi, dan operator wilayah.',
        ],
        'kelurahan' => [
            'slug' => 'kelurahan',
            'type' => 'KELURAHAN',
            'label' => 'Website Kelurahan',
            'short_label' => 'Kelurahan',
            'description' => 'Data website resmi seluruh Kelurahan beserta operator pengelola dan status pembaruan.',
        ],
        'desa' => [
            'slug' => 'desa',
            'type' => 'DESA',
            'label' => 'Website Desa',
            'short_label' => 'Desa',
            'description' => 'Data website resmi Pemerintah Desa berdomain desa.id beserta kecamatan dan tahun registrasi.',
        ],
        'lainnya' => [
            'slug' => 'lainnya',
            'type' => 'LAINNYA',
            'label' => 'Website Lainnya',
            'short_label' => 'Lainnya',
            'description' => 'Data website instansi mitra, organisasi kedinasan, dan unit non-perangkat daerah.',
        ],
    ];

    /** @var array<string, string> */
    public const APLIKASI_LOOKUP_CODES = [
        'app_mode' => 'APP_MODE',
        'app_host' => 'APP_HOST',
        'app_state' => 'APP_STATE',
        'app_user' => 'APP_USER',
        'mod_apptype' => 'MOD_APPTYPE',
        'mod_crud' => 'MOD_CRUD',
        'mod_api' => 'MOD_API',
        'app_anggaran' => 'APP_ANGGARAN',
        'app_smartcity' => 'APP_SMARTCITY',
        'app_tindaklanjut' => 'APP_TINDAKLANJUT',
        'app_siaspbe' => 'APP_SIASPBE',
        'app_laypemdi' => 'APP_LAYPEMDI',
    ];

    /** @var array<string, bool> */
    private array $tableCache = [];

    /**
     * Ambil ringkasan statistik untuk halaman utama Dashboard Admin lintas 4 menu utama.
     *
     * @return array{
     *     tickets_active: int,
     *     offtask_total: int,
     *     offtask_complete: int,
     *     offtask_pending: int,
     *     aplikasi_total: int,
     *     aplikasi_aktif: int,
     *     aplikasi_nonaktif: int,
     *     aplikasi_unused: int,
     *     website_total: int,
     *     website_with_domain: int,
     *     website_categories: array<string, array{
     *         slug: string,
     *         type: string,
     *         label: string,
     *         short_label: string,
     *         description: string,
     *         total: int,
     *         with_domain: int
     *     }>,
     *     emails_total: int,
     *     emails_instansi_count: int
     * }
     */
    public function getDashboardOverviewSummary(): array
    {
        $ticketsActive = $this->hasTable('tickets') ? (int) Ticket::query()->count() : 0;

        $offtaskTotal = 0;
        $offtaskComplete = 0;
        if ($this->hasTable('app_md_offtask')) {
            $offtaskTotal = (int) DB::table('app_md_offtask')->where('flag_del', 0)->count();
            $offtaskComplete = (int) DB::table('app_md_offtask')
                ->where('flag_del', 0)
                ->where('reply_state', 'COMPLETE')
                ->count();
        }

        $aplikasiTotal = 0;
        $aplikasiAktif = 0;
        $aplikasiNonaktif = 0;
        $aplikasiUnused = 0;
        if ($this->hasTable('app_md_webdata')) {
            $stateCounts = DB::table('app_md_webdata')
                ->selectRaw('app_state, COUNT(*) as total')
                ->where('flag_del', 0)
                ->groupBy('app_state')
                ->pluck('total', 'app_state');

            $aplikasiAktif = (int) ($stateCounts['Aktif'] ?? 0);
            $aplikasiNonaktif = (int) ($stateCounts['Tidak Aktif'] ?? 0);
            $aplikasiUnused = (int) ($stateCounts['Tidak Digunakan'] ?? 0);
            $aplikasiTotal = (int) $stateCounts->sum();
        }

        $websiteCountsByType = [];
        if ($this->hasTable('app_md_instansi')) {
            $rawWebsiteRows = DB::table('app_md_instansi')
                ->select(['type_instansi', 'opd_web'])
                ->where('flag_del', 0)
                ->whereIn('type_instansi', array_column(self::WEBSITE_CATEGORIES, 'type'))
                ->get();

            foreach ($rawWebsiteRows as $row) {
                $typeKey = strtoupper(trim((string) $row->type_instansi));
                if (! isset($websiteCountsByType[$typeKey])) {
                    $websiteCountsByType[$typeKey] = ['total' => 0, 'with_domain' => 0];
                }
                $websiteCountsByType[$typeKey]['total']++;
                if ($this->normalizeDomain($row->opd_web) !== '') {
                    $websiteCountsByType[$typeKey]['with_domain']++;
                }
            }
        }

        $websiteCategories = [];
        $websiteTotal = 0;
        $websiteWithDomain = 0;
        foreach (self::WEBSITE_CATEGORIES as $slug => $meta) {
            $counts = $websiteCountsByType[$meta['type']] ?? ['total' => 0, 'with_domain' => 0];
            $websiteTotal += $counts['total'];
            $websiteWithDomain += $counts['with_domain'];
            $websiteCategories[$slug] = array_merge($meta, $counts);
        }

        $emailsTotal = 0;
        $emailsInstansiCount = 0;
        if ($this->hasTable('app_md_maildata')) {
            $emailsTotal = (int) DB::table('app_md_maildata')->where('flag_del', 0)->count();
            $emailsInstansiCount = (int) DB::table('app_md_maildata')
                ->where('flag_del', 0)
                ->distinct()
                ->count('id_instansi');
        }

        return [
            'tickets_active' => $ticketsActive,
            'offtask_total' => $offtaskTotal,
            'offtask_complete' => $offtaskComplete,
            'offtask_pending' => max(0, $offtaskTotal - $offtaskComplete),
            'aplikasi_total' => $aplikasiTotal,
            'aplikasi_aktif' => $aplikasiAktif,
            'aplikasi_nonaktif' => $aplikasiNonaktif,
            'aplikasi_unused' => $aplikasiUnused,
            'website_total' => $websiteTotal,
            'website_with_domain' => $websiteWithDomain,
            'website_categories' => $websiteCategories,
            'emails_total' => $emailsTotal,
            'emails_instansi_count' => $emailsInstansiCount,
        ];
    }

    /**
     * Query arsip/riwayat tiket layanan dari tabel app_md_offtask dengan filter dan paginasi.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     available: bool,
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     summary: array{total: int, complete: int, proses: int, instansi_count: int},
     *     instansi_options: array<int, array{id: int, name: string}>,
     *     jenis_options: array<int, string>
     * }
     */
    public function queryOfftaskTickets(array $filters = []): array
    {
        $perPage = $this->sanitizePerPage((int) ($filters['per_page'] ?? 15));

        if (! $this->hasTable('app_md_offtask')) {
            return [
                'available' => false,
                'rows' => $this->emptyPaginator($perPage),
                'summary' => ['total' => 0, 'complete' => 0, 'proses' => 0, 'instansi_count' => 0],
                'instansi_options' => [],
                'jenis_options' => [],
            ];
        }

        $hasInstansi = $this->hasTable('app_md_instansi');

        $baseQuery = DB::table('app_md_offtask as o')->where('o.flag_del', 0);
        if ($hasInstansi) {
            $baseQuery->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'o.id_instansi');
        }

        $total = (int) (clone $baseQuery)->count();
        $complete = (int) (clone $baseQuery)->where('o.reply_state', 'COMPLETE')->count();
        $instansiCount = (int) (clone $baseQuery)->distinct()->count('o.id_instansi');

        $query = (clone $baseQuery)->select([
            'o.id_offtask',
            'o.id_instansi',
            'o.tgl_offtask',
            'o.jam_offtask',
            'o.cap_offtask',
            'o.note_offtask',
            'o.reply_state',
            'o.followup_state',
            'o.followup_note',
            'o.tgl_followup',
            'o.jam_followup',
            $hasInstansi ? 'i.name_instansi' : DB::raw('NULL as name_instansi'),
            $hasInstansi ? 'i.type_instansi' : DB::raw('NULL as type_instansi'),
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $sub) use ($term, $hasInstansi): void {
                $sub->where('o.cap_offtask', 'like', $term)
                    ->orWhere('o.note_offtask', 'like', $term)
                    ->orWhere('o.followup_note', 'like', $term)
                    ->orWhere('o.id_offtask', 'like', $term);
                if ($hasInstansi) {
                    $sub->orWhere('i.name_instansi', 'like', $term);
                }
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'complete') {
            $query->where('o.reply_state', 'COMPLETE');
        } elseif ($status === 'proses') {
            $query->where(function (Builder $sub): void {
                $sub->whereNull('o.reply_state')
                    ->orWhere('o.reply_state', '')
                    ->orWhere('o.reply_state', '!=', 'COMPLETE');
            });
        }

        $instansiId = (int) ($filters['instansi_id'] ?? 0);
        if ($instansiId > 0) {
            $query->where('o.id_instansi', $instansiId);
        }

        $jenis = trim((string) ($filters['jenis'] ?? ''));
        if ($jenis !== '') {
            $query->where('o.cap_offtask', $jenis);
        }

        $paginator = $query
            ->orderByDesc('o.tgl_offtask')
            ->orderByDesc('o.id_offtask')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(function (stdClass $row): array {
            $replyState = strtoupper(trim((string) ($row->reply_state ?? '')));
            $followupState = strtoupper(trim((string) ($row->followup_state ?? '')));
            $isComplete = $replyState === 'COMPLETE' || $followupState === 'COMPLETE';

            return [
                'id' => (int) $row->id_offtask,
                'kode' => sprintf('REQ-%04d', (int) $row->id_offtask),
                'instansi' => $this->cleanText($row->name_instansi, 'Instansi #'.$row->id_instansi),
                'type_instansi' => $this->cleanText($row->type_instansi, '-'),
                'tanggal' => $this->formatDateDisplay($row->tgl_offtask, $row->jam_offtask),
                'layanan' => $this->cleanText($row->cap_offtask, '-'),
                'uraian' => $this->cleanText($row->note_offtask, '-'),
                'status_label' => $isComplete ? 'Selesai (Complete)' : 'Dalam Tindak Lanjut',
                'is_complete' => $isComplete,
                'reply_state' => $replyState !== '' ? $replyState : 'DIPROSES',
                'followup_state' => $followupState !== '' ? $followupState : '-',
                'followup_note' => $this->cleanText($row->followup_note, 'Belum ada catatan tindak lanjut.'),
                'tanggal_tindak_lanjut' => $this->formatDateDisplay($row->tgl_followup, $row->jam_followup),
            ];
        });

        $instansiOptions = [];
        if ($hasInstansi) {
            $instansiOptions = DB::table('app_md_offtask as o')
                ->join('app_md_instansi as i', 'i.id_instansi', '=', 'o.id_instansi')
                ->where('o.flag_del', 0)
                ->where('i.flag_del', 0)
                ->select(['i.id_instansi', 'i.name_instansi'])
                ->distinct()
                ->orderBy('i.name_instansi')
                ->get()
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_instansi,
                    'name' => trim((string) $row->name_instansi),
                ])
                ->all();
        }

        $jenisOptions = DB::table('app_md_offtask')
            ->where('flag_del', 0)
            ->whereNotNull('cap_offtask')
            ->where('cap_offtask', '!=', '')
            ->distinct()
            ->orderBy('cap_offtask')
            ->pluck('cap_offtask')
            ->map(fn (mixed $v): string => trim((string) $v))
            ->filter(fn (string $v): bool => $v !== '')
            ->values()
            ->all();

        return [
            'available' => true,
            'rows' => $paginator,
            'summary' => [
                'total' => $total,
                'complete' => $complete,
                'proses' => max(0, $total - $complete),
                'instansi_count' => $instansiCount,
            ],
            'instansi_options' => $instansiOptions,
            'jenis_options' => $jenisOptions,
        ];
    }

    /**
     * Query katalog aplikasi pemerintah dari tabel app_md_webdata dengan filter kontekstual, paginasi, dan opsi form CRUD.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     available: bool,
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     summary: array{
     *         total: int,
     *         aktif: int,
     *         nonaktif: int,
     *         unused: int,
     *         server_diskominfo: int,
     *         server_dinas: int
     *     },
     *     options: array{
     *         states: array<int, string>,
     *         hosts: array<int, string>,
     *         laypemdi: array<int, string>,
     *         smartcity: array<int, string>,
     *         instansi: array<int, array{id: int, name: string}>
     *     },
     *     form_options: array<string, array<int, mixed>>,
     *     lookup_options_ready: bool,
     *     missing_lookup_codes: array<int, string>
     * }
     */
    /**
     * @return array{total: int, aktif: int, nonaktif: int, unused: int, server_diskominfo: int, server_dinas: int}
     */
    public function getAplikasiSummary(?int $scopeInstansiId = null): array
    {
        $summary = [
            'total' => 0,
            'aktif' => 0,
            'nonaktif' => 0,
            'unused' => 0,
            'server_diskominfo' => 0,
            'server_dinas' => 0,
        ];

        if (! $this->hasTable('app_md_webdata')) {
            return $summary;
        }

        $query = DB::table('app_md_webdata')->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('id_instansi', $scopeInstansiId);
        }

        $applications = $query->get(['app_state', 'app_host']);
        $summary['total'] = $applications->count();

        foreach ($applications as $application) {
            $state = trim((string) ($application->app_state ?? ''));
            if ($state === 'Aktif') {
                $summary['aktif']++;
            } elseif ($state === 'Tidak Aktif') {
                $summary['nonaktif']++;
            } elseif ($state === 'Tidak Digunakan') {
                $summary['unused']++;
            }

            $host = trim((string) ($application->app_host ?? ''));
            if ($host === 'Server Diskominfo') {
                $summary['server_diskominfo']++;
            } elseif ($host === 'Server Dinas') {
                $summary['server_dinas']++;
            }
        }

        return $summary;
    }

    public function queryAplikasi(array $filters = [], ?int $scopeInstansiId = null): array
    {
        $perPage = $this->sanitizePerPage((int) ($filters['per_page'] ?? 15));
        if ($scopeInstansiId !== null) {
            $filters['instansi_id'] = $scopeInstansiId;
        }

        if (! $this->hasTable('app_md_webdata')) {
            return [
                'available' => false,
                'rows' => $this->emptyPaginator($perPage),
                'summary' => [
                    'total' => 0,
                    'aktif' => 0,
                    'nonaktif' => 0,
                    'unused' => 0,
                    'server_diskominfo' => 0,
                    'server_dinas' => 0,
                ],
                'options' => [
                    'states' => [],
                    'hosts' => [],
                    'laypemdi' => [],
                    'smartcity' => [],
                    'instansi' => [],
                ],
                'form_options' => $this->emptyAplikasiFormOptions(),
                'lookup_options_ready' => false,
                'missing_lookup_codes' => array_values(self::APLIKASI_LOOKUP_CODES),
            ];
        }

        $hasInstansi = $this->hasTable('app_md_instansi');
        $summary = $this->getAplikasiSummary($scopeInstansiId);

        $query = DB::table('app_md_webdata as w')->where('w.flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('w.id_instansi', $scopeInstansiId);
        }
        if ($hasInstansi) {
            $query->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'w.id_instansi');
        }

        $query->select([
            'w.id_webdata',
            'w.id_instansi',
            'w.app_name',
            'w.app_desc',
            'w.app_year',
            'w.app_dev',
            'w.app_mode',
            'w.app_web',
            'w.app_smartcity',
            'w.app_host',
            'w.app_ip',
            'w.app_state',
            'w.app_user',
            'w.mod_apptype',
            'w.mod_crud',
            'w.mod_api',
            'w.pic_name',
            'w.pic_hp',
            'w.comt_webdata',
            'w.app_anggaran',
            'w.app_tindaklanjut',
            'w.app_siaspbe',
            'w.app_laypemdi',
            'w.tgl_data',
            $hasInstansi ? 'i.name_instansi' : DB::raw('NULL as name_instansi'),
        ]);

        $this->applyAplikasiFilters($query, $filters, $hasInstansi);

        $paginator = $query
            ->orderByRaw("CASE WHEN w.app_state = 'Aktif' THEN 1 WHEN w.app_state = 'Tidak Aktif' THEN 2 ELSE 3 END")
            ->orderBy('w.app_name')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(function (stdClass $row): array {
            $domain = $this->normalizeDomain($row->app_web);
            $url = $domain !== '' && str_contains($domain, '.') ? 'https://'.$domain : null;
            $state = trim((string) ($row->app_state ?? ''));
            $fiturList = $this->parseSemicolonTokens($row->mod_crud);
            $interfaceList = $this->parseSemicolonTokens($row->mod_api);

            return [
                'id' => (int) $row->id_webdata,
                'id_instansi' => (int) $row->id_instansi,
                'app_name' => $this->cleanText($row->app_name, '-'),
                'app_desc' => $this->cleanText($row->app_desc, '-'),
                'app_year' => (int) ($row->app_year ?? 0),
                'instansi' => $this->cleanText($row->name_instansi, 'Instansi #'.$row->id_instansi),
                'domain' => $domain !== '' ? $domain : '-',
                'url' => $url,
                'app_state' => $state !== '' ? $state : '-',
                'app_host' => $this->cleanText($row->app_host, '-'),
                'app_ip' => $this->cleanText($row->app_ip, '-'),
                'app_dev' => $this->cleanText($row->app_dev, '-'),
                'app_mode' => $this->cleanText($row->app_mode, '-'),
                'app_user' => $this->cleanText($row->app_user, '-'),
                'app_smartcity' => $this->cleanText($row->app_smartcity, '-'),
                'app_laypemdi' => $this->cleanText($row->app_laypemdi, '-'),
                'mod_apptype' => $this->cleanText($row->mod_apptype, '-'),
                'mod_crud' => $fiturList !== [] ? implode(', ', $fiturList) : '-',
                'mod_api' => $interfaceList !== [] ? implode(', ', $interfaceList) : '-',
                'pic_name' => $this->cleanText($row->pic_name, '-'),
                'pic_hp' => $this->cleanText($row->pic_hp, '-'),
                'app_anggaran' => $this->cleanText($row->app_anggaran, '-'),
                'app_tindaklanjut' => $this->cleanText($row->app_tindaklanjut, '-'),
                'app_siaspbe' => $this->cleanText($row->app_siaspbe, '-'),
                'comt_webdata' => $this->cleanText($row->comt_webdata, '-'),
            ];
        });

        $selectedInstansiId = (int) ($filters['instansi_id'] ?? 0);
        $instansiOptions = [];
        if ($hasInstansi) {
            $instansiQuery = DB::table('app_md_webdata as w')
                ->join('app_md_instansi as i', 'i.id_instansi', '=', 'w.id_instansi')
                ->where('w.flag_del', 0)
                ->where('i.flag_del', 0);
            if ($scopeInstansiId !== null) {
                $instansiQuery->where('w.id_instansi', $scopeInstansiId);
            }
            $this->applyAplikasiFilters($instansiQuery, $filters, true, ['instansi_id']);

            $instansiOptions = $instansiQuery
                ->select(['i.id_instansi', 'i.name_instansi'])
                ->distinct()
                ->orderBy('i.name_instansi')
                ->get()
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_instansi,
                    'name' => trim((string) $row->name_instansi),
                ])
                ->all();

            if ($selectedInstansiId > 0 && ! collect($instansiOptions)->contains('id', $selectedInstansiId)) {
                $selectedInstRow = DB::table('app_md_instansi')
                    ->where('id_instansi', $selectedInstansiId)
                    ->where('flag_del', 0)
                    ->first(['id_instansi', 'name_instansi']);
                if ($selectedInstRow) {
                    $instansiOptions[] = [
                        'id' => (int) $selectedInstRow->id_instansi,
                        'name' => trim((string) $selectedInstRow->name_instansi),
                    ];
                }
            }
        }

        $formOptions = $this->getAplikasiComboOptions();
        $missingLookupCodes = $this->missingAplikasiLookupCodes($formOptions);

        return [
            'available' => true,
            'rows' => $paginator,
            'summary' => $summary,
            'options' => [
                'states' => $this->distinctAplikasiFilterColumn('app_state', $filters, $hasInstansi, 'state'),
                'hosts' => $this->distinctAplikasiFilterColumn('app_host', $filters, $hasInstansi, 'host'),
                'laypemdi' => $this->distinctAplikasiFilterColumn('app_laypemdi', $filters, $hasInstansi, 'laypemdi'),
                'smartcity' => $this->distinctAplikasiFilterColumn('app_smartcity', $filters, $hasInstansi, 'smartcity'),
                'instansi' => $instansiOptions,
            ],
            'form_options' => $formOptions,
            'lookup_options_ready' => $missingLookupCodes === [],
            'missing_lookup_codes' => $missingLookupCodes,
        ];
    }

    public function countAplikasi(): int
    {
        if (! $this->hasTable('app_md_webdata')) {
            return 0;
        }

        return (int) DB::table('app_md_webdata')
            ->where('flag_del', 0)
            ->count();
    }

    /**
     * Ambil pilihan form dari lookup aktif dan instansi aktif.
     *
     * @return array<string, array<int, mixed>>
     */
    public function getAplikasiComboOptions(): array
    {
        $options = $this->emptyAplikasiFormOptions();
        if ($this->hasTable('app_md_instansi')) {
            $options['instansi'] = DB::table('app_md_instansi')
                ->where('flag_del', 0)
                ->where('type_instansi', '!=', 'ADMIN')
                ->orderBy('name_instansi')
                ->get(['id_instansi', 'name_instansi', 'type_instansi'])
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_instansi,
                    'name' => trim((string) $row->name_instansi),
                    'type' => strtoupper(trim((string) ($row->type_instansi ?? ''))),
                ])
                ->all();
        }

        if (! $this->hasTable('app_pmd_lookup')) {
            return $options;
        }

        return array_merge($options, $this->getAplikasiLookupOptions());
    }

    /**
     * @return array<string, array<int, array{id: int, value: string}>>
     */
    private function getAplikasiLookupOptions(): array
    {
        $options = [];
        foreach (array_keys(self::APLIKASI_LOOKUP_CODES) as $field) {
            $options[$field] = [];
        }

        if (! $this->hasTable('app_pmd_lookup')) {
            return $options;
        }

        $fieldByCode = array_flip(self::APLIKASI_LOOKUP_CODES);
        $lookupRows = DB::table('app_pmd_lookup')
            ->where('flag_del', 0)
            ->whereIn('code_lookup', array_values(self::APLIKASI_LOOKUP_CODES))
            ->orderBy('order_lookup')
            ->orderBy('id_lookup')
            ->get(['id_lookup', 'code_lookup', 'value_lookup']);

        foreach ($lookupRows as $lookupRow) {
            $field = $fieldByCode[(string) $lookupRow->code_lookup] ?? null;
            $value = trim((string) $lookupRow->value_lookup);

            if ($field !== null && $value !== '' && ! in_array($value, array_column($options[$field], 'value'), true)) {
                $options[$field][] = [
                    'id' => (int) $lookupRow->id_lookup,
                    'value' => $value,
                ];
            }
        }

        return $options;
    }

    /**
     * Ambil satu data aplikasi aktif untuk mode edit pada Data Aplikasi.
     *
     * @return array<string, mixed>|null
     */
    public function findAplikasiForEdit(int $id, ?int $scopeInstansiId = null): ?array
    {
        if (! $this->hasTable('app_md_webdata') || $id <= 0) {
            return null;
        }

        $query = DB::table('app_md_webdata')
            ->where('id_webdata', $id)
            ->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('id_instansi', $scopeInstansiId);
        }

        $row = $query->first([
            'id_webdata',
            'id_instansi',
            'app_name',
            'app_desc',
            'app_year',
            'app_dev',
            'app_mode',
            'app_web',
            'app_smartcity',
            'app_host',
            'app_ip',
            'app_state',
            'app_user',
            'mod_apptype',
            'mod_crud',
            'mod_api',
            'pic_name',
            'pic_hp',
            'comt_webdata',
            'app_anggaran',
            'app_tindaklanjut',
            'app_siaspbe',
            'app_laypemdi',
        ]);

        if (! $row) {
            return null;
        }

        $lookupOptions = $this->getAplikasiLookupOptions();
        $crudValues = $this->parseSemicolonTokens($row->mod_crud);
        $apiValues = $this->parseSemicolonTokens($row->mod_api);
        $year = (int) ($row->app_year ?? 0);

        return [
            'id' => (int) $row->id_webdata,
            'id_instansi' => (int) $row->id_instansi,
            'app_name' => $this->editableValue($row->app_name),
            'app_desc' => $this->editableValue($row->app_desc),
            'app_year' => $year > 0 ? (string) $year : '',
            'app_dev' => $this->editableValue($row->app_dev),
            'app_web' => $this->normalizeDomain($row->app_web),
            'app_smartcity' => $this->editableValue($row->app_smartcity),
            'app_smartcity_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_smartcity', $row->app_smartcity),
            'app_siaspbe' => $this->editableValue($row->app_siaspbe),
            'app_siaspbe_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_siaspbe', $row->app_siaspbe),
            'app_laypemdi' => $this->editableValue($row->app_laypemdi),
            'app_laypemdi_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_laypemdi', $row->app_laypemdi),
            'app_anggaran' => $this->editableValue($row->app_anggaran),
            'app_anggaran_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_anggaran', $row->app_anggaran),
            'app_mode' => $this->editableValue($row->app_mode),
            'app_mode_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_mode', $row->app_mode),
            'app_host' => $this->editableValue($row->app_host),
            'app_host_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_host', $row->app_host),
            'app_ip' => $this->editableValue($row->app_ip),
            'app_state' => $this->editableValue($row->app_state),
            'app_state_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_state', $row->app_state),
            'app_user' => $this->editableValue($row->app_user),
            'app_user_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_user', $row->app_user),
            'mod_apptype' => $this->editableValue($row->mod_apptype),
            'mod_apptype_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'mod_apptype', $row->mod_apptype),
            'app_tindaklanjut' => $this->editableValue($row->app_tindaklanjut),
            'app_tindaklanjut_lookup_id' => $this->findAplikasiLookupId($lookupOptions, 'app_tindaklanjut', $row->app_tindaklanjut),
            'mod_crud_list' => $crudValues,
            'mod_crud_lookup_ids' => $this->findAplikasiLookupIds($lookupOptions, 'mod_crud', $crudValues),
            'mod_api_list' => $apiValues,
            'mod_api_lookup_ids' => $this->findAplikasiLookupIds($lookupOptions, 'mod_api', $apiValues),
            'pic_name' => $this->editableValue($row->pic_name),
            'pic_hp' => $this->editableValue($row->pic_hp),
            'comt_webdata' => $this->editableValue($row->comt_webdata),
        ];
    }

    /**
     * Tambah data aplikasi baru ke tabel app_md_webdata.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAplikasi(array $data, int|string|null $userId = null): int
    {
        return DB::transaction(function () use ($data, $userId): int {
            $nextId = ((int) DB::table('app_md_webdata')->max('id_webdata')) + 1;
            $payload = $this->buildAplikasiPersistencePayload($data, $userId, true);
            $payload['id_webdata'] = $nextId;
            $payload['flag_del'] = 0;

            DB::table('app_md_webdata')->insert($payload);

            return $nextId;
        });
    }

    /**
     * Perbarui data aplikasi aktif pada tabel app_md_webdata.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAplikasi(int $id, array $data, int|string|null $userId = null): bool
    {
        return $this->updateAplikasiForInstansi($id, $data, $userId, null);
    }

    /**
     * Perbarui data aplikasi aktif, dibatasi ke instansi yang ditentukan jika ada.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAplikasiForInstansi(int $id, array $data, int|string|null $userId, ?int $instansiId): bool
    {
        $exists = DB::table('app_md_webdata')
            ->where('id_webdata', $id)
            ->where('flag_del', 0)
            ->when($instansiId !== null, fn ($query) => $query->where('id_instansi', $instansiId))
            ->exists();

        if (! $exists) {
            return false;
        }

        DB::table('app_md_webdata')
            ->where('id_webdata', $id)
            ->where('flag_del', 0)
            ->when($instansiId !== null, fn ($query) => $query->where('id_instansi', $instansiId))
            ->update($this->buildAplikasiPersistencePayload($data, $userId, false));

        return true;
    }

    /**
     * Hapus permanen (DELETE FROM) data aplikasi aktif pada tabel app_md_webdata.
     */
    public function deleteAplikasi(int $id, int|string|null $userId = null): bool
    {
        return $this->deleteAplikasiForInstansi($id, null);
    }

    /**
     * Hapus permanen data aplikasi aktif yang dimiliki instansi yang ditentukan jika ada.
     */
    public function deleteAplikasiForInstansi(int $id, ?int $instansiId): bool
    {
        return DB::table('app_md_webdata')
            ->where('id_webdata', $id)
            ->where('flag_del', 0)
            ->when($instansiId !== null, fn ($query) => $query->where('id_instansi', $instansiId))
            ->delete() > 0;
    }

    /**
     * Validasi dan normalisasi payload form Data Aplikasi.
     *
     * @return array<string, mixed>
     */
    public function validateAplikasiPayload(Request $request, ?int $fixedInstansiId = null): array
    {
        $comboOptions = $this->getAplikasiComboOptions();
        $missingLookupCodes = [];
        foreach (self::APLIKASI_LOOKUP_CODES as $field => $code) {
            if (($comboOptions[$field] ?? []) === []) {
                $missingLookupCodes[] = $code;
            }
        }

        if ($missingLookupCodes !== []) {
            throw ValidationException::withMessages([
                'lookup' => 'Pilihan lookup belum lengkap untuk: '.implode(', ', $missingLookupCodes).'. Jalankan seeder AplikasiLookupSeeder.',
            ]);
        }

        $rules = [
            'app_name' => ['required', 'string', 'max:255'],
            'app_desc' => ['nullable', 'string', 'max:255'],
            'app_year' => ['nullable', 'integer', 'min:1990', 'max:2099'],
            'app_dev' => ['nullable', 'string', 'max:255'],
            'app_web' => ['nullable', 'string', 'max:255'],
            'app_ip' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_hp' => ['nullable', 'string', 'max:255'],
            'comt_webdata' => ['nullable', 'string', 'max:255'],
            'mod_crud' => ['nullable', 'array'],
            'mod_crud.*' => ['integer', Rule::in(array_column($comboOptions['mod_crud'], 'id'))],
            'mod_api' => ['nullable', 'array'],
            'mod_api.*' => ['integer', Rule::in(array_column($comboOptions['mod_api'], 'id'))],
        ];

        if ($fixedInstansiId === null) {
            $instansiRules = ['required', 'integer'];
            if (Schema::hasTable('app_md_instansi')) {
                $instansiRules[] = Rule::exists('app_md_instansi', 'id_instansi')
                    ->where('flag_del', 0)
                    ->whereNot('type_instansi', 'ADMIN');
            }
            $rules['id_instansi'] = $instansiRules;
        }

        foreach (array_keys(self::APLIKASI_LOOKUP_CODES) as $comboField) {
            if (in_array($comboField, ['mod_crud', 'mod_api'], true)) {
                continue;
            }

            $allowed = $comboOptions[$comboField] ?? [];
            $rules[$comboField] = ['nullable', 'integer', Rule::in(array_column($allowed, 'id'))];
        }

        $validated = $request->validate($rules, [
            'id_instansi.required' => 'Instansi wajib dipilih.',
            'id_instansi.exists' => 'Instansi tidak ditemukan atau bukan instansi operasional.',
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'app_year.integer' => 'Tahun aplikasi harus berupa angka tahun.',
            'app_year.min' => 'Tahun aplikasi minimal 1990.',
            'app_year.max' => 'Tahun aplikasi maksimal 2099.',
        ]);

        if ($fixedInstansiId !== null) {
            $validated['id_instansi'] = $fixedInstansiId;
        }

        foreach (self::APLIKASI_LOOKUP_CODES as $field => $code) {
            if (in_array($field, ['mod_crud', 'mod_api'], true) || ! isset($validated[$field])) {
                continue;
            }

            $validated[$field] = $this->lookupValueForId($comboOptions[$field], $validated[$field]);
        }

        foreach (['mod_crud', 'mod_api'] as $field) {
            $validated[$field] = array_map(
                fn (int|string $id): string => $this->lookupValueForId($comboOptions[$field], $id),
                $validated[$field] ?? [],
            );
        }

        return $validated;
    }

    /**
     * @param  array<int, array{id: int, value: string}>  $options
     */
    private function lookupValueForId(array $options, int|string $lookupId): string
    {
        foreach ($options as $option) {
            if ($option['id'] === (int) $lookupId) {
                return $option['value'];
            }
        }

        throw new LogicException('Lookup yang lolos validasi tidak ditemukan pada pilihan aktif.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function emptyAplikasiFormOptions(): array
    {
        $options = ['instansi' => []];
        foreach (array_keys(self::APLIKASI_LOOKUP_CODES) as $field) {
            $options[$field] = [];
        }

        return $options;
    }

    /**
     * @param  array<string, array<int, mixed>>  $formOptions
     * @return array<int, string>
     */
    private function missingAplikasiLookupCodes(array $formOptions): array
    {
        $missingCodes = [];
        foreach (self::APLIKASI_LOOKUP_CODES as $field => $code) {
            if (($formOptions[$field] ?? []) === []) {
                $missingCodes[] = $code;
            }
        }

        return $missingCodes;
    }

    /**
     * @param  array<string, array<int, array{id: int, value: string}>>  $lookupOptions
     */
    private function findAplikasiLookupId(array $lookupOptions, string $field, mixed $rawValue): ?int
    {
        $value = trim((string) ($rawValue ?? ''));
        if ($value === '') {
            return null;
        }

        foreach ($lookupOptions[$field] ?? [] as $option) {
            if ($option['value'] === $value) {
                return $option['id'];
            }
        }

        throw new RuntimeException("Nilai {$field} '{$value}' tidak memiliki lookup aktif.");
    }

    /**
     * @param  array<string, array<int, array{id: int, value: string}>>  $lookupOptions
     * @param  array<int, string>  $values
     * @return array<int, int>
     */
    private function findAplikasiLookupIds(array $lookupOptions, string $field, array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            $id = $this->findAplikasiLookupId($lookupOptions, $field, $value);
            if ($id !== null) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Terapkan filter Pencarian, Instansi, Status, Hosting, Layanan Pemdi, dan Smart City ke query app_md_webdata.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $exclude
     */
    private function applyAplikasiFilters(Builder $query, array $filters, bool $hasInstansi, array $exclude = []): void
    {
        if (! in_array('search', $exclude, true)) {
            $search = trim((string) ($filters['search'] ?? ''));
            if ($search !== '') {
                $term = '%'.$search.'%';
                $query->where(function (Builder $sub) use ($term, $hasInstansi): void {
                    $sub->where('w.app_name', 'like', $term)
                        ->orWhere('w.app_web', 'like', $term)
                        ->orWhere('w.app_desc', 'like', $term)
                        ->orWhere('w.app_ip', 'like', $term)
                        ->orWhere('w.pic_name', 'like', $term);
                    if ($hasInstansi) {
                        $sub->orWhere('i.name_instansi', 'like', $term);
                    }
                });
            }
        }

        if (! in_array('instansi_id', $exclude, true)) {
            $instansiId = (int) ($filters['instansi_id'] ?? 0);
            if ($instansiId > 0) {
                $query->where('w.id_instansi', $instansiId);
            }
        }

        $exactColumns = [
            'state' => 'w.app_state',
            'host' => 'w.app_host',
            'laypemdi' => 'w.app_laypemdi',
            'smartcity' => 'w.app_smartcity',
        ];

        foreach ($exactColumns as $filterKey => $column) {
            if (! in_array($filterKey, $exclude, true)) {
                $value = trim((string) ($filters[$filterKey] ?? ''));
                if ($value !== '') {
                    $query->where($column, $value);
                }
            }
        }
    }

    /**
     * Ambil opsi unik kolom filter Data Aplikasi yang sudah tersaring oleh filter lain yang sedang aktif.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, string>
     */
    private function distinctAplikasiFilterColumn(string $column, array $filters, bool $hasInstansi, string $filterKey): array
    {
        $query = DB::table('app_md_webdata as w')->where('w.flag_del', 0);
        if ($hasInstansi) {
            $query->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'w.id_instansi');
        }
        $this->applyAplikasiFilters($query, $filters, $hasInstansi, [$filterKey]);

        $values = $query
            ->whereNotNull('w.'.$column)
            ->distinct()
            ->pluck('w.'.$column)
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '' && $item !== '-')
            ->values()
            ->all();

        $selected = trim((string) ($filters[$filterKey] ?? ''));
        if ($selected !== '' && ! in_array($selected, $values, true)) {
            $values[] = $selected;
        }

        sort($values);

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildAplikasiPersistencePayload(array $data, int|string|null $userId, bool $isCreate): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $year = (int) ($data['app_year'] ?? 0);
        $domain = $this->normalizeDomain($data['app_web'] ?? null);

        $payload = [
            'id_instansi' => (int) ($data['id_instansi'] ?? 0),
            'app_name' => $this->normalizeNotNullField($data['app_name'] ?? null),
            'app_desc' => $this->normalizeNotNullField($data['app_desc'] ?? null),
            'app_year' => $year > 0 ? $year : (int) now()->year,
            'app_dev' => $this->normalizeNotNullField($data['app_dev'] ?? null),
            'app_web' => $domain !== '' ? $domain : '-',
            'app_smartcity' => $this->normalizeNotNullField($data['app_smartcity'] ?? null),
            'app_siaspbe' => $this->normalizeNotNullField($data['app_siaspbe'] ?? null),
            'app_laypemdi' => $this->normalizeOptionalComboField($data['app_laypemdi'] ?? null),
            'app_anggaran' => $this->normalizeNotNullField($data['app_anggaran'] ?? null),
            'app_mode' => $this->normalizeNotNullField($data['app_mode'] ?? null, 'Website'),
            'app_host' => $this->normalizeNotNullField($data['app_host'] ?? null),
            'app_ip' => $this->normalizeNotNullField($data['app_ip'] ?? null),
            'app_state' => $this->normalizeNotNullField($data['app_state'] ?? null, 'Aktif'),
            'app_user' => $this->normalizeOptionalComboField($data['app_user'] ?? null),
            'mod_apptype' => $this->normalizeNotNullField($data['mod_apptype'] ?? null),
            'app_tindaklanjut' => $this->normalizeNotNullField($data['app_tindaklanjut'] ?? null),
            'mod_crud' => $this->serializeSemicolonTokens($data['mod_crud'] ?? []),
            'mod_api' => $this->serializeSemicolonTokens($data['mod_api'] ?? []),
            'pic_name' => $this->normalizeNotNullField($data['pic_name'] ?? null),
            'pic_hp' => $this->normalizeNotNullField($data['pic_hp'] ?? null),
            'comt_webdata' => $this->normalizeNotNullField($data['comt_webdata'] ?? null),
            'tgl_data' => $now,
        ];

        if (Schema::hasColumn('app_md_webdata', 'id_user')) {
            $payload['id_user'] = (string) ($userId ?? 1);
        }

        if ($isCreate && Schema::hasColumn('app_md_webdata', 'tgl_webdata')) {
            $payload['tgl_webdata'] = $now;
        }

        return $payload;
    }

    private function normalizeOptionalComboField(mixed $raw): string
    {
        $value = trim((string) ($raw ?? ''));

        return ($value === '' || $value === '-') ? '' : $value;
    }

    /**
     * @return array<int, string>
     */
    private function parseSemicolonTokens(mixed $raw): array
    {
        $parts = explode(';', (string) ($raw ?? ''));
        $tokens = [];

        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '' && $trimmed !== '-' && ! in_array($trimmed, $tokens, true)) {
                $tokens[] = $trimmed;
            }
        }

        return $tokens;
    }

    private function serializeSemicolonTokens(mixed $raw): string
    {
        if (! is_array($raw)) {
            return '';
        }

        $tokens = [];
        foreach ($raw as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '' && $trimmed !== '-' && ! in_array($trimmed, $tokens, true)) {
                $tokens[] = $trimmed;
            }
        }

        return $tokens === [] ? '' : implode(';', $tokens).';';
    }

    /**
     * Query database website instansi untuk salah satu dari 6 sub menu kategori website.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     available: bool,
     *     category: array{
     *         slug: string,
     *         type: string,
     *         label: string,
     *         short_label: string,
     *         description: string
     *     },
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     summary: array{
     *         total: int,
     *         with_domain: int,
     *         without_domain: int,
     *         total_konten: int,
     *         total_inovasi: int
     *     },
     *     kecamatan_options: array<int, array{id: int, name: string}>,
     *     tahun_options: array<int, int>,
     *     form_kecamatan_options: array<int, array{id: int, name: string}>,
     *     form_kelurahan_options: array<int, array{id: int, id_kec: int, name: string}>
     * }
     */
    public function queryWebsiteInstansi(string $categorySlug, array $filters = []): array
    {
        $categoryMeta = self::WEBSITE_CATEGORIES[$categorySlug] ?? self::WEBSITE_CATEGORIES['kabupaten'];
        $perPage = $this->sanitizePerPage((int) ($filters['per_page'] ?? 15));

        if (! $this->hasTable('app_md_instansi')) {
            return [
                'available' => false,
                'category' => $categoryMeta,
                'rows' => $this->emptyPaginator($perPage),
                'summary' => [
                    'total' => 0,
                    'with_domain' => 0,
                    'without_domain' => 0,
                    'total_konten' => 0,
                    'total_inovasi' => 0,
                ],
                'kecamatan_options' => [],
                'tahun_options' => [],
                'form_kecamatan_options' => [],
                'form_kelurahan_options' => [],
            ];
        }

        $isDesa = $categoryMeta['type'] === 'DESA';
        $isKelurahan = $categoryMeta['type'] === 'KELURAHAN';
        $isWilayah = $isDesa || $isKelurahan;
        $hasWebDesa = $isDesa && $this->hasTable('app_dat_webdesa');
        $hasKec = $this->hasTable('app_md_kec');
        $hasKel = $isWilayah && $this->hasTable('app_md_kel');

        $buildBaseQuery = function () use ($categoryMeta, $hasWebDesa, $hasKec, $hasKel): Builder {
            $q = DB::table('app_md_instansi as i')
                ->where('i.flag_del', 0)
                ->where('i.type_instansi', $categoryMeta['type']);

            if ($hasWebDesa) {
                $q->leftJoin('app_dat_webdesa as wd', function ($join): void {
                    $join->on('wd.id_kec', '=', 'i.idx_kec')
                        ->on('wd.id_kel', '=', 'i.idx_kel')
                        ->where('wd.flag_del', '=', 0);
                });
            }
            if ($hasKec) {
                $q->leftJoin('app_md_kec as kec', 'kec.id_kec', '=', 'i.idx_kec');
            }
            if ($hasKel) {
                $q->leftJoin('app_md_kel as kel', 'kel.id_kel', '=', 'i.idx_kel');
            }

            return $q;
        };

        $summaryQuery = $buildBaseQuery();
        $statsRows = $summaryQuery->get([
            'i.opd_web',
            'i.jum_konten',
            'i.jum_inovasi',
            $hasWebDesa ? 'wd.web_addr' : DB::raw('NULL as web_addr'),
        ]);

        $summary = [
            'total' => $statsRows->count(),
            'with_domain' => 0,
            'without_domain' => 0,
            'total_konten' => 0,
            'total_inovasi' => 0,
        ];

        foreach ($statsRows as $item) {
            $domain = $this->normalizeDomain($item->opd_web);
            if ($domain === '' && $isDesa) {
                $domain = $this->normalizeDomain($item->web_addr ?? null);
            }
            if ($domain !== '') {
                $summary['with_domain']++;
            } else {
                $summary['without_domain']++;
            }
            $summary['total_konten'] += max(0, (int) ($item->jum_konten ?? 0));
            $summary['total_inovasi'] += max(0, (int) ($item->jum_inovasi ?? 0));
        }

        $query = $buildBaseQuery();
        $query->select([
            'i.id_instansi',
            'i.name_instansi',
            'i.comt_instansi',
            'i.type_instansi',
            'i.opd_web',
            'i.opd_oprnama',
            'i.opd_oprtelp',
            'i.opd_oprjab',
            'i.opd_webnote',
            'i.idx_kec',
            'i.idx_kel',
            'i.jum_konten',
            'i.jum_inovasi',
            'i.last_update',
            'i.tgl_data',
            $hasKec ? 'kec.name_kec' : DB::raw('NULL as name_kec'),
            $hasKel ? 'kel.name_kel' : DB::raw('NULL as name_kel'),
            $hasWebDesa ? 'wd.web_addr' : DB::raw('NULL as web_addr'),
            $hasWebDesa ? 'wd.reg_thn' : DB::raw('NULL as reg_thn'),
            $hasWebDesa ? 'wd.web_form' : DB::raw('NULL as web_form'),
        ]);

        $this->applyWebsiteInstansiFilters($query, $isDesa, $filters, $hasKec, $hasKel, $hasWebDesa);

        $sort = trim((string) ($filters['sort'] ?? 'name_asc'));
        if ($sort === 'konten_desc') {
            $query->orderByDesc('i.jum_konten')->orderBy('i.name_instansi');
        } elseif ($sort === 'inovasi_desc') {
            $query->orderByDesc('i.jum_inovasi')->orderBy('i.name_instansi');
        } elseif ($sort === 'update_desc') {
            $query->orderByDesc('i.last_update')->orderBy('i.name_instansi');
        } elseif ($sort === 'tahun_desc' && $hasWebDesa) {
            $query->orderByDesc('wd.reg_thn')->orderBy('i.name_instansi');
        } else {
            $query->orderBy('i.name_instansi');
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $paginator->through(function (stdClass $row) use ($isDesa): array {
            $rawDomain = $this->normalizeDomain($row->opd_web);
            if ($rawDomain === '' && $isDesa) {
                $rawDomain = $this->normalizeDomain($row->web_addr ?? null);
            }
            $url = $rawDomain !== '' && str_contains($rawDomain, '.') ? 'https://'.$rawDomain : null;

            return [
                'id' => (int) $row->id_instansi,
                'name' => $this->cleanText($row->name_instansi, '-'),
                'type' => strtoupper(trim((string) $row->type_instansi)),
                'domain' => $rawDomain !== '' ? $rawDomain : '-',
                'has_domain' => $rawDomain !== '',
                'url' => $url,
                'operator_nama' => $this->cleanText($row->opd_oprnama, '-'),
                'operator_jab' => $this->cleanText($row->opd_oprjab, '-'),
                'operator_telp' => $this->cleanText($row->opd_oprtelp, '-'),
                'catatan' => $this->cleanText($row->opd_webnote ?: $row->comt_instansi, '-'),
                'jum_konten' => max(0, (int) ($row->jum_konten ?? 0)),
                'jum_inovasi' => max(0, (int) ($row->jum_inovasi ?? 0)),
                'last_update' => $this->formatDateDisplay($row->last_update),
                'kecamatan' => $this->cleanText($row->name_kec, '-'),
                'kelurahan' => $this->cleanText($row->name_kel, '-'),
                'reg_thn' => (int) ($row->reg_thn ?? 0),
                'web_form' => $this->cleanText($row->web_form, '-'),
            ];
        });

        $kecamatanOptions = [];
        if ($isDesa && $hasKec) {
            $kecamatanOptions = DB::table('app_md_instansi as i')
                ->join('app_md_kec as kec', 'kec.id_kec', '=', 'i.idx_kec')
                ->where('i.flag_del', 0)
                ->where('i.type_instansi', 'DESA')
                ->select(['kec.id_kec', 'kec.name_kec'])
                ->distinct()
                ->orderBy('kec.name_kec')
                ->get()
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_kec,
                    'name' => trim((string) $row->name_kec),
                ])
                ->all();
        }

        $tahunOptions = [];
        if ($isDesa && $hasWebDesa) {
            $tahunOptions = DB::table('app_dat_webdesa')
                ->where('flag_del', 0)
                ->where('reg_thn', '>', 0)
                ->distinct()
                ->orderByDesc('reg_thn')
                ->pluck('reg_thn')
                ->map(fn (mixed $v): int => (int) $v)
                ->all();
        }

        $formKecamatanOptions = [];
        $formKelurahanOptions = [];
        if ($isWilayah && $hasKec) {
            $bogorKecIds = DB::table('app_md_instansi')
                ->where('flag_del', 0)
                ->whereIn('type_instansi', ['DESA', 'KELURAHAN'])
                ->where('idx_kec', '>', 0)
                ->distinct()
                ->pluck('idx_kec')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $formKecQuery = DB::table('app_md_kec');
            if (Schema::hasColumn('app_md_kec', 'flag_del')) {
                $formKecQuery->where('flag_del', 0);
            }
            if (Schema::hasColumn('app_md_kec', 'id_kab')) {
                $formKecQuery->where('id_kab', 158);
            } elseif ($bogorKecIds !== []) {
                $formKecQuery->whereIn('id_kec', $bogorKecIds);
            }

            $formKecamatanOptions = $formKecQuery
                ->orderBy('name_kec')
                ->get(['id_kec', 'name_kec'])
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_kec,
                    'name' => trim((string) $row->name_kec),
                ])
                ->all();

            if ($hasKel && $formKecamatanOptions !== []) {
                $allowedKecIds = array_column($formKecamatanOptions, 'id');
                $formKelQuery = DB::table('app_md_kel')
                    ->whereIn('id_kec', $allowedKecIds);
                if (Schema::hasColumn('app_md_kel', 'flag_del')) {
                    $formKelQuery->where('flag_del', 0);
                }

                $formKelurahanOptions = $formKelQuery
                    ->orderBy('name_kel')
                    ->get(['id_kel', 'id_kec', 'name_kel'])
                    ->map(fn (stdClass $row): array => [
                        'id' => (int) $row->id_kel,
                        'id_kec' => (int) $row->id_kec,
                        'name' => trim((string) $row->name_kel),
                    ])
                    ->all();
            }
        }

        return [
            'available' => true,
            'category' => $categoryMeta,
            'rows' => $paginator,
            'summary' => $summary,
            'kecamatan_options' => $kecamatanOptions,
            'tahun_options' => $tahunOptions,
            'form_kecamatan_options' => $formKecamatanOptions,
            'form_kelurahan_options' => $formKelurahanOptions,
        ];
    }

    /**
     * Terapkan filter pencarian, status domain, kecamatan, dan tahun registrasi pada query Website Instansi.
     *
     * @param  array<string, mixed>  $filters
     */
    private function applyWebsiteInstansiFilters(
        Builder $query,
        bool $isDesa,
        array $filters,
        bool $hasKec,
        bool $hasKel,
        bool $hasWebDesa
    ): void {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $sub) use ($term, $hasKec, $hasKel, $hasWebDesa): void {
                $sub->where('i.name_instansi', 'like', $term)
                    ->orWhere('i.opd_web', 'like', $term)
                    ->orWhere('i.opd_oprnama', 'like', $term)
                    ->orWhere('i.opd_oprjab', 'like', $term)
                    ->orWhere('i.opd_oprtelp', 'like', $term)
                    ->orWhere('i.comt_instansi', 'like', $term);
                if ($hasKec) {
                    $sub->orWhere('kec.name_kec', 'like', $term);
                }
                if ($hasKel) {
                    $sub->orWhere('kel.name_kel', 'like', $term);
                }
                if ($hasWebDesa) {
                    $sub->orWhere('wd.web_addr', 'like', $term);
                }
            });
        }

        $domainStatus = trim((string) ($filters['domain_status'] ?? ''));
        if ($domainStatus === 'terdaftar') {
            $query->where(function (Builder $sub) use ($hasWebDesa): void {
                $sub->where(function (Builder $opd): void {
                    $opd->whereNotNull('i.opd_web')
                        ->whereRaw("TRIM(i.opd_web) != ''")
                        ->whereRaw("TRIM(i.opd_web) != '-'");
                });
                if ($hasWebDesa) {
                    $sub->orWhere(function (Builder $wd): void {
                        $wd->whereNotNull('wd.web_addr')
                            ->whereRaw("TRIM(wd.web_addr) != ''")
                            ->whereRaw("TRIM(wd.web_addr) != '-'");
                    });
                }
            });
        } elseif ($domainStatus === 'belum') {
            $query->where(function (Builder $sub): void {
                $sub->whereNull('i.opd_web')
                    ->orWhereRaw("TRIM(i.opd_web) = ''")
                    ->orWhereRaw("TRIM(i.opd_web) = '-'");
            });
            if ($hasWebDesa) {
                $query->where(function (Builder $wd): void {
                    $wd->whereNull('wd.web_addr')
                        ->orWhereRaw("TRIM(wd.web_addr) = ''")
                        ->orWhereRaw("TRIM(wd.web_addr) = '-'");
                });
            }
        }

        if ($isDesa) {
            $kecId = (int) ($filters['kecamatan_id'] ?? 0);
            if ($kecId > 0) {
                $query->where('i.idx_kec', $kecId);
            }

            $regThn = (int) ($filters['reg_thn'] ?? 0);
            if ($hasWebDesa && $regThn > 0) {
                $query->where('wd.reg_thn', $regThn);
            }
        }
    }

    /**
     * Ambil satu data Website Instansi aktif untuk mode edit sesuai kategori tab.
     *
     * @return array<string, mixed>|null
     */
    public function findWebsiteInstansiForEdit(string $categorySlug, int $id): ?array
    {
        $categoryMeta = self::WEBSITE_CATEGORIES[$categorySlug] ?? null;
        if ($categoryMeta === null || ! $this->hasTable('app_md_instansi') || $id <= 0) {
            return null;
        }

        $isDesa = $categoryMeta['type'] === 'DESA';
        $hasWebDesa = $isDesa && $this->hasTable('app_dat_webdesa');

        $query = DB::table('app_md_instansi as i')
            ->where('i.id_instansi', $id)
            ->where('i.type_instansi', $categoryMeta['type'])
            ->where('i.flag_del', 0);

        if ($hasWebDesa) {
            $query->leftJoin('app_dat_webdesa as wd', function ($join): void {
                $join->on('wd.id_kec', '=', 'i.idx_kec')
                    ->on('wd.id_kel', '=', 'i.idx_kel')
                    ->where('wd.flag_del', '=', 0);
            });
        }

        $row = $query->first([
            'i.id_instansi',
            'i.name_instansi',
            'i.comt_instansi',
            'i.type_instansi',
            'i.opd_web',
            'i.opd_oprnama',
            'i.opd_oprjab',
            'i.opd_oprtelp',
            'i.opd_webnote',
            'i.idx_kec',
            'i.idx_kel',
            'i.jum_konten',
            'i.jum_inovasi',
            'i.last_update',
            $hasWebDesa ? 'wd.web_addr' : DB::raw('NULL as web_addr'),
            $hasWebDesa ? 'wd.reg_thn' : DB::raw('NULL as reg_thn'),
            $hasWebDesa ? 'wd.web_form' : DB::raw('NULL as web_form'),
        ]);

        if (! $row) {
            return null;
        }

        $domain = $this->normalizeDomain($row->opd_web);
        if ($domain === '' && $isDesa) {
            $domain = $this->normalizeDomain($row->web_addr ?? null);
        }

        $lastUpdateValue = '';
        $rawLastUpdate = trim((string) ($row->last_update ?? ''));
        if ($rawLastUpdate !== '' && ! str_starts_with($rawLastUpdate, '0000-00-00')) {
            try {
                $lastUpdateValue = Carbon::parse($rawLastUpdate)->format('Y-m-d');
            } catch (\Throwable) {
                $lastUpdateValue = '';
            }
        }

        return [
            'id' => (int) $row->id_instansi,
            'type' => strtoupper(trim((string) $row->type_instansi)),
            'name_instansi' => $this->editableValue($row->name_instansi),
            'comt_instansi' => $this->editableValue($row->comt_instansi),
            'opd_web' => $domain,
            'opd_oprnama' => $this->editableValue($row->opd_oprnama),
            'opd_oprjab' => $this->editableValue($row->opd_oprjab),
            'opd_oprtelp' => $this->editableValue($row->opd_oprtelp),
            'opd_webnote' => $this->editableValue($row->opd_webnote),
            'idx_kec' => (int) ($row->idx_kec ?? 0),
            'idx_kel' => (int) ($row->idx_kel ?? 0),
            'jum_konten' => max(0, (int) ($row->jum_konten ?? 0)),
            'jum_inovasi' => max(0, (int) ($row->jum_inovasi ?? 0)),
            'last_update' => $lastUpdateValue,
            'reg_thn' => (int) ($row->reg_thn ?? 0) > 0 ? (string) ((int) $row->reg_thn) : '',
            'web_form' => $this->editableValue($row->web_form),
        ];
    }

    /**
     * Tambah data Website Instansi baru pada tabel app_md_instansi (+ app_dat_webdesa untuk DESA bila tersedia).
     *
     * @param  array<string, mixed>  $data
     */
    public function createWebsiteInstansi(string $categorySlug, array $data, int|string|null $userId = null): int
    {
        $categoryMeta = self::WEBSITE_CATEGORIES[$categorySlug] ?? self::WEBSITE_CATEGORIES['kabupaten'];

        return DB::transaction(function () use ($categoryMeta, $data, $userId): int {
            $nextId = ((int) DB::table('app_md_instansi')->max('id_instansi')) + 1;
            $payload = $this->buildWebsitePersistencePayload($categoryMeta['type'], $data, $userId, true);
            $payload['id_instansi'] = $nextId;
            $payload['flag_del'] = 0;

            DB::table('app_md_instansi')->insert($payload);

            if ($categoryMeta['type'] === 'DESA') {
                $this->syncDesaWebRegistration($payload, $data, $userId);
            }

            return $nextId;
        });
    }

    /**
     * Perbarui data Website Instansi aktif pada tabel app_md_instansi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateWebsiteInstansi(string $categorySlug, int $id, array $data, int|string|null $userId = null): bool
    {
        $categoryMeta = self::WEBSITE_CATEGORIES[$categorySlug] ?? null;
        if ($categoryMeta === null) {
            return false;
        }

        $exists = DB::table('app_md_instansi')
            ->where('id_instansi', $id)
            ->where('type_instansi', $categoryMeta['type'])
            ->where('flag_del', 0)
            ->exists();

        if (! $exists) {
            return false;
        }

        DB::transaction(function () use ($categoryMeta, $id, $data, $userId): void {
            $payload = $this->buildWebsitePersistencePayload($categoryMeta['type'], $data, $userId, false);

            DB::table('app_md_instansi')
                ->where('id_instansi', $id)
                ->where('type_instansi', $categoryMeta['type'])
                ->where('flag_del', 0)
                ->update($payload);

            if ($categoryMeta['type'] === 'DESA') {
                $this->syncDesaWebRegistration($payload, $data, $userId);
            }
        });

        return true;
    }

    /**
     * Hapus permanen (DELETE FROM) data Website Instansi pada tabel app_md_instansi (+ app_dat_webdesa untuk DESA jika tidak dipakai lagi).
     */
    public function deleteWebsiteInstansi(string $categorySlug, int $id, int|string|null $userId = null): bool
    {
        $categoryMeta = self::WEBSITE_CATEGORIES[$categorySlug] ?? null;
        if ($categoryMeta === null || ! $this->hasTable('app_md_instansi')) {
            return false;
        }

        return DB::transaction(function () use ($categoryMeta, $id): bool {
            $row = DB::table('app_md_instansi')
                ->where('id_instansi', $id)
                ->where('type_instansi', $categoryMeta['type'])
                ->where('flag_del', 0)
                ->first(['id_instansi', 'idx_kec', 'idx_kel']);

            if (! $row) {
                return false;
            }

            $deleted = DB::table('app_md_instansi')
                ->where('id_instansi', $id)
                ->where('type_instansi', $categoryMeta['type'])
                ->where('flag_del', 0)
                ->delete();

            if ($deleted > 0 && $categoryMeta['type'] === 'DESA' && $this->hasTable('app_dat_webdesa')) {
                $kecId = (int) ($row->idx_kec ?? 0);
                $kelId = (int) ($row->idx_kel ?? 0);
                if ($kecId > 0 && $kelId > 0) {
                    $stillUsed = DB::table('app_md_instansi')
                        ->where('type_instansi', 'DESA')
                        ->where('idx_kec', $kecId)
                        ->where('idx_kel', $kelId)
                        ->where('flag_del', 0)
                        ->exists();
                    if (! $stillUsed) {
                        DB::table('app_dat_webdesa')
                            ->where('id_kec', $kecId)
                            ->where('id_kel', $kelId)
                            ->where('flag_del', 0)
                            ->delete();
                    }
                }
            }

            return $deleted > 0;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildWebsitePersistencePayload(string $typeInstansi, array $data, int|string|null $userId, bool $isCreate): array
    {
        $isWilayah = in_array($typeInstansi, ['DESA', 'KELURAHAN'], true);
        $isDesa = $typeInstansi === 'DESA';
        $nameInstansi = trim((string) ($data['name_instansi'] ?? ''));
        $fullName = trim((string) ($data['comt_instansi'] ?? ''));
        $domain = $this->normalizeDomain($data['opd_web'] ?? '');

        $payload = [
            'name_instansi' => $nameInstansi,
            'comt_instansi' => $fullName !== '' ? $fullName : $nameInstansi,
            'type_instansi' => $typeInstansi,
            'opd_web' => $domain,
            'opd_oprnama' => $this->normalizeNotNullField($data['opd_oprnama'] ?? null),
            'opd_oprjab' => $this->normalizeNotNullField($data['opd_oprjab'] ?? null),
            'opd_oprtelp' => $this->normalizeNotNullField($data['opd_oprtelp'] ?? null),
            'opd_webnote' => $this->normalizeNotNullField($data['opd_webnote'] ?? null),
            'idx_kec' => $isWilayah ? max(0, (int) ($data['idx_kec'] ?? 0)) : 0,
            'idx_kel' => $isWilayah ? max(0, (int) ($data['idx_kel'] ?? 0)) : 0,
            'jum_konten' => $isDesa ? 0 : max(0, (int) ($data['jum_konten'] ?? 0)),
            'jum_inovasi' => $isDesa ? 0 : max(0, (int) ($data['jum_inovasi'] ?? 0)),
        ];

        $rawLastUpdate = trim((string) ($data['last_update'] ?? ''));
        if (! $isDesa) {
            if ($rawLastUpdate !== '') {
                try {
                    $payload['last_update'] = Carbon::parse($rawLastUpdate)->format('Y-m-d 00:00:00');
                } catch (\Throwable) {
                    $payload['last_update'] = now()->format('Y-m-d H:i:s');
                }
            } elseif ($isCreate || $domain !== '') {
                $payload['last_update'] = now()->format('Y-m-d H:i:s');
            }
        }

        $plainPassword = trim((string) ($data['portal_password'] ?? ''));
        if ($plainPassword !== '') {
            $payload['str_pswd'] = '-';
            $payload['str_pswd_hsh'] = Hash::make($plainPassword);
        } elseif ($isCreate) {
            $payload['str_pswd'] = '-';
            $payload['str_pswd_hsh'] = Hash::make('-');
        }

        if (Schema::hasColumn('app_md_instansi', 'str_foto') && $isCreate) {
            $payload['str_foto'] = '-';
        }
        if (Schema::hasColumn('app_md_instansi', 'id_user')) {
            $payload['id_user'] = (string) ($userId ?? 1);
        }
        if ($isCreate && Schema::hasColumn('app_md_instansi', 'tgl_data')) {
            $payload['tgl_data'] = now()->format('Y-m-d H:i:s');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $instansiPayload
     * @param  array<string, mixed>  $rawInput
     */
    private function syncDesaWebRegistration(array $instansiPayload, array $rawInput, int|string|null $userId): void
    {
        if (! $this->hasTable('app_dat_webdesa')) {
            return;
        }

        $idKec = (int) ($instansiPayload['idx_kec'] ?? 0);
        $idKel = (int) ($instansiPayload['idx_kel'] ?? 0);
        $domain = trim((string) ($instansiPayload['opd_web'] ?? ''));
        $regYear = max(0, (int) ($rawInput['reg_thn'] ?? 0));
        $webForm = trim((string) ($rawInput['web_form'] ?? ''));

        if ($idKec <= 0 || $idKel <= 0) {
            return;
        }

        $existing = DB::table('app_dat_webdesa')
            ->where('id_kec', $idKec)
            ->where('id_kel', $idKel)
            ->where('flag_del', 0)
            ->first(['id_webdesa', 'reg_thn', 'web_form']);

        if ($existing) {
            $update = [
                'web_addr' => $domain,
                'reg_thn' => $regYear > 0 ? $regYear : (int) $existing->reg_thn,
                'web_form' => $webForm !== '' ? $webForm : ((string) $existing->web_form ?: 'SIDEKA-NG'),
            ];
            if (Schema::hasColumn('app_dat_webdesa', 'id_user')) {
                $update['id_user'] = (int) ($userId ?? 1);
            }
            DB::table('app_dat_webdesa')->where('id_webdesa', $existing->id_webdesa)->update($update);

            return;
        }

        if ($domain === '' && $regYear === 0) {
            return;
        }

        $nextWebDesaId = ((int) DB::table('app_dat_webdesa')->max('id_webdesa')) + 1;
        $insert = [
            'id_webdesa' => $nextWebDesaId,
            'id_kec' => $idKec,
            'id_kel' => $idKel,
            'web_addr' => $domain,
            'reg_thn' => $regYear > 0 ? $regYear : (int) now()->format('Y'),
            'web_form' => $webForm !== '' ? $webForm : 'SIDEKA-NG',
            'flag_del' => 0,
        ];
        if (Schema::hasColumn('app_dat_webdesa', 'comt_webdesa')) {
            $insert['comt_webdesa'] = 'DESA';
        }
        if (Schema::hasColumn('app_dat_webdesa', 'user_name')) {
            $insert['user_name'] = '-';
        }
        if (Schema::hasColumn('app_dat_webdesa', 'user_pass')) {
            $insert['user_pass'] = '-';
        }
        if (Schema::hasColumn('app_dat_webdesa', 'id_user')) {
            $insert['id_user'] = (int) ($userId ?? 1);
        }
        if (Schema::hasColumn('app_dat_webdesa', 'tgl_data')) {
            $insert['tgl_data'] = now()->format('Y-m-d H:i:s');
        }

        DB::table('app_dat_webdesa')->insert($insert);
    }

    public function countEmailsForInstansi(int $instansiId): int
    {
        if ($instansiId <= 0 || ! $this->hasTable('app_md_maildata')) {
            return 0;
        }

        return (int) DB::table('app_md_maildata')
            ->where('id_instansi', $instansiId)
            ->where('flag_del', 0)
            ->count();
    }

    /**
     * Query direktori akun email @bogorkab.go.id dari tabel app_md_maildata dengan filter dan paginasi.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     available: bool,
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     summary: array{
     *         total: int,
     *         bogorkab_count: int,
     *         instansi_count: int,
     *         with_nip_count: int
     *     },
     *     instansi_options: array<int, array{id: int, name: string}>,
     *     golongan_options: array<int, array{id: int, label: string}>,
     *     form_instansi_options: array<int, array{id: int, name: string, type: string}>,
     *     form_golongan_options: array<int, array{id: int, label: string}>
     * }
     */
    public function queryEmails(array $filters = [], ?int $scopeInstansiId = null): array
    {
        $perPage = $this->sanitizePerPage((int) ($filters['per_page'] ?? 15));
        if ($scopeInstansiId !== null) {
            $filters['instansi_id'] = $scopeInstansiId;
        }

        if (! $this->hasTable('app_md_maildata')) {
            return [
                'available' => false,
                'rows' => $this->emptyPaginator($perPage),
                'summary' => [
                    'total' => 0,
                    'bogorkab_count' => 0,
                    'instansi_count' => 0,
                    'with_nip_count' => 0,
                ],
                'instansi_options' => [],
                'golongan_options' => [],
                'domain_options' => [],
                'form_instansi_options' => [],
                'form_golongan_options' => [],
            ];
        }

        $hasInstansi = $this->hasTable('app_md_instansi');
        $hasGolongan = $this->hasTable('app_md_golongan');

        $summaryQuery = DB::table('app_md_maildata')->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $summaryQuery->where('id_instansi', $scopeInstansiId);
        }
        $summaryRows = $summaryQuery->get(['id_instansi', 'data_mail', 'data_nip']);

        $total = $summaryRows->count();
        $bogorkabCount = 0;
        $withNipCount = 0;
        $instansiSet = [];

        foreach ($summaryRows as $item) {
            $mail = strtolower(trim((string) ($item->data_mail ?? '')));
            if (str_contains($mail, '@bogorkab.go.id')) {
                $bogorkabCount++;
            }
            $nip = trim((string) ($item->data_nip ?? ''));
            if ($nip !== '' && $nip !== '-') {
                $withNipCount++;
            }
            $instansiSet[(int) $item->id_instansi] = true;
        }

        $query = DB::table('app_md_maildata as m')->where('m.flag_del', 0);
        if ($hasInstansi) {
            $query->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'm.id_instansi');
        }
        if ($hasGolongan) {
            $query->leftJoin('app_md_golongan as g', 'g.id_golongan', '=', 'm.id_golongan');
        }

        $query->select([
            'm.id_maildata',
            'm.id_instansi',
            'm.data_name',
            'm.data_nip',
            'm.data_nik',
            'm.id_golongan',
            'm.data_jab',
            'm.data_mail',
            'm.data_phone',
            'm.comt_maildata',
            'm.tgl_data',
            $hasInstansi ? 'i.name_instansi' : DB::raw('NULL as name_instansi'),
            $hasGolongan ? 'g.code_golongan' : DB::raw('NULL as code_golongan'),
            $hasGolongan ? 'g.name_golongan' : DB::raw('NULL as name_golongan'),
        ]);

        $this->applyEmailFilters($query, $filters, $hasInstansi);

        $paginator = $query
            ->orderByDesc('m.tgl_data')
            ->orderByDesc('m.id_maildata')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(function (stdClass $row): array {
            $email = strtolower(trim((string) ($row->data_mail ?? '')));
            $codeGol = trim((string) ($row->code_golongan ?? ''));
            $nameGol = trim((string) ($row->name_golongan ?? ''));
            $golongan = ($codeGol !== '' && $codeGol !== '-')
                ? ($nameGol !== '' && $nameGol !== '-' ? "{$codeGol} ({$nameGol})" : $codeGol)
                : '-';

            return [
                'id' => (int) $row->id_maildata,
                'id_instansi' => (int) $row->id_instansi,
                'id_golongan' => (int) $row->id_golongan,
                'name' => $this->cleanText($row->data_name, '-'),
                'nip' => $this->cleanText($row->data_nip, '-'),
                'masked_nik' => $this->maskNik($row->data_nik),
                'golongan' => $golongan,
                'jabatan' => $this->cleanText($row->data_jab, '-'),
                'email' => $email !== '' && $email !== '-' ? $email : '-',
                'is_official_domain' => str_contains($email, '@bogorkab.go.id'),
                'phone' => $this->cleanText($row->data_phone, '-'),
                'instansi' => $this->cleanText($row->name_instansi, 'Instansi #'.$row->id_instansi),
                'keterangan' => $this->cleanText($row->comt_maildata, '-'),
                'tanggal' => $this->formatDateDisplay($row->tgl_data),
            ];
        });

        $selectedInstansiId = (int) ($filters['instansi_id'] ?? 0);
        $selectedGolonganId = (int) ($filters['golongan_id'] ?? 0);
        $selectedDomain = trim((string) ($filters['domain'] ?? ''));

        $instansiOptions = [];
        $formInstansiOptions = [];
        if ($hasInstansi) {
            $instansiQuery = DB::table('app_md_maildata as m')
                ->join('app_md_instansi as i', 'i.id_instansi', '=', 'm.id_instansi')
                ->where('m.flag_del', 0)
                ->where('i.flag_del', 0);
            if ($scopeInstansiId !== null) {
                $instansiQuery->where('m.id_instansi', $scopeInstansiId);
            }
            $this->applyEmailFilters($instansiQuery, $filters, true, $scopeInstansiId === null ? ['instansi_id'] : []);

            $instansiOptions = $instansiQuery
                ->select(['i.id_instansi', 'i.name_instansi'])
                ->distinct()
                ->orderBy('i.name_instansi')
                ->get()
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_instansi,
                    'name' => trim((string) $row->name_instansi),
                ])
                ->all();

            if ($selectedInstansiId > 0 && ! collect($instansiOptions)->contains('id', $selectedInstansiId)) {
                $selectedInstRow = DB::table('app_md_instansi')
                    ->where('id_instansi', $selectedInstansiId)
                    ->where('flag_del', 0)
                    ->first(['id_instansi', 'name_instansi']);
                if ($selectedInstRow) {
                    $instansiOptions[] = [
                        'id' => (int) $selectedInstRow->id_instansi,
                        'name' => trim((string) $selectedInstRow->name_instansi),
                    ];
                }
            }

            $formInstansiQuery = DB::table('app_md_instansi')
                ->where('flag_del', 0);
            if ($scopeInstansiId !== null) {
                $formInstansiQuery->where('id_instansi', $scopeInstansiId);
            }
            $formInstansiOptions = $formInstansiQuery
                ->orderBy('name_instansi')
                ->get(['id_instansi', 'name_instansi', 'type_instansi'])
                ->map(fn (stdClass $row): array => [
                    'id' => (int) $row->id_instansi,
                    'name' => trim((string) $row->name_instansi),
                    'type' => strtoupper(trim((string) ($row->type_instansi ?? ''))),
                ])
                ->all();
        }

        $golonganOptions = [];
        $formGolonganOptions = [];
        if ($hasGolongan) {
            $filteredGolQuery = DB::table('app_md_maildata as m')
                ->join('app_md_golongan as g', 'g.id_golongan', '=', 'm.id_golongan')
                ->where('m.flag_del', 0)
                ->where('g.flag_del', 0)
                ->where('g.code_golongan', '!=', '-')
                ->where('g.code_golongan', '!=', '');
            if ($hasInstansi) {
                $filteredGolQuery->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'm.id_instansi');
            }
            $this->applyEmailFilters($filteredGolQuery, $filters, $hasInstansi, ['golongan_id']);

            $golonganOptions = $filteredGolQuery
                ->select(['g.id_golongan', 'g.code_golongan', 'g.name_golongan'])
                ->distinct()
                ->orderBy('g.id_golongan')
                ->get()
                ->map(fn (stdClass $golRow): array => [
                    'id' => (int) $golRow->id_golongan,
                    'label' => trim((string) $golRow->code_golongan).' - '.trim((string) $golRow->name_golongan),
                ])
                ->all();

            if ($selectedGolonganId > 0 && ! collect($golonganOptions)->contains('id', $selectedGolonganId)) {
                $selectedGolRow = DB::table('app_md_golongan')
                    ->where('id_golongan', $selectedGolonganId)
                    ->where('flag_del', 0)
                    ->first(['id_golongan', 'code_golongan', 'name_golongan']);
                if ($selectedGolRow && trim((string) $selectedGolRow->code_golongan) !== '-' && trim((string) $selectedGolRow->code_golongan) !== '') {
                    $golonganOptions[] = [
                        'id' => (int) $selectedGolRow->id_golongan,
                        'label' => trim((string) $selectedGolRow->code_golongan).' - '.trim((string) $selectedGolRow->name_golongan),
                    ];
                }
            }

            $allGolongan = DB::table('app_md_golongan')
                ->where('flag_del', 0)
                ->orderBy('id_golongan')
                ->get(['id_golongan', 'code_golongan', 'name_golongan']);

            foreach ($allGolongan as $golRow) {
                $code = trim((string) $golRow->code_golongan);
                $name = trim((string) $golRow->name_golongan);
                $label = ($code === '-' || $code === '')
                    ? '- (Non-Golongan / Lainnya)'
                    : "{$code} - {$name}";

                $formGolonganOptions[] = [
                    'id' => (int) $golRow->id_golongan,
                    'label' => $label,
                ];
            }
        }

        $domainQuery = DB::table('app_md_maildata as m')->where('m.flag_del', 0);
        if ($hasInstansi) {
            $domainQuery->leftJoin('app_md_instansi as i', 'i.id_instansi', '=', 'm.id_instansi');
        }
        $this->applyEmailFilters($domainQuery, $filters, $hasInstansi, ['domain']);

        $hasBogorkabDomain = false;
        $hasLainnyaDomain = false;
        foreach ($domainQuery->pluck('m.data_mail') as $mailItem) {
            if (str_contains(strtolower(trim((string) $mailItem)), '@bogorkab.go.id')) {
                $hasBogorkabDomain = true;
            } else {
                $hasLainnyaDomain = true;
            }
            if ($hasBogorkabDomain && $hasLainnyaDomain) {
                break;
            }
        }

        $domainOptions = [];
        if ($hasBogorkabDomain || $selectedDomain === 'bogorkab') {
            $domainOptions[] = ['value' => 'bogorkab', 'label' => '@bogorkab.go.id'];
        }
        if ($hasLainnyaDomain || $selectedDomain === 'lainnya') {
            $domainOptions[] = ['value' => 'lainnya', 'label' => 'Domain Lainnya'];
        }

        return [
            'available' => true,
            'rows' => $paginator,
            'summary' => [
                'total' => $total,
                'bogorkab_count' => $bogorkabCount,
                'instansi_count' => count($instansiSet),
                'with_nip_count' => $withNipCount,
            ],
            'instansi_options' => $instansiOptions,
            'golongan_options' => $golonganOptions,
            'domain_options' => $domainOptions,
            'form_instansi_options' => $formInstansiOptions,
            'form_golongan_options' => $formGolonganOptions,
        ];
    }

    /**
     * Terapkan filter Pencarian, Instansi, Golongan, dan Domain pada query app_md_maildata.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $exclude
     */
    private function applyEmailFilters(Builder $query, array $filters, bool $hasInstansi, array $exclude = []): void
    {
        if (! in_array('search', $exclude, true)) {
            $search = trim((string) ($filters['search'] ?? ''));
            if ($search !== '') {
                $term = '%'.$search.'%';
                $query->where(function (Builder $sub) use ($term, $hasInstansi): void {
                    $sub->where('m.data_name', 'like', $term)
                        ->orWhere('m.data_mail', 'like', $term)
                        ->orWhere('m.data_nip', 'like', $term)
                        ->orWhere('m.data_jab', 'like', $term)
                        ->orWhere('m.data_phone', 'like', $term);
                    if ($hasInstansi) {
                        $sub->orWhere('i.name_instansi', 'like', $term);
                    }
                });
            }
        }

        if (! in_array('instansi_id', $exclude, true)) {
            $instansiId = (int) ($filters['instansi_id'] ?? 0);
            if ($instansiId > 0) {
                $query->where('m.id_instansi', $instansiId);
            }
        }

        if (! in_array('golongan_id', $exclude, true)) {
            $golonganId = (int) ($filters['golongan_id'] ?? 0);
            if ($golonganId > 0) {
                $query->where('m.id_golongan', $golonganId);
            }
        }

        if (! in_array('domain', $exclude, true)) {
            $domainFilter = trim((string) ($filters['domain'] ?? ''));
            if ($domainFilter === 'bogorkab') {
                $query->where('m.data_mail', 'like', '%@bogorkab.go.id');
            } elseif ($domainFilter === 'lainnya') {
                $query->where('m.data_mail', 'not like', '%@bogorkab.go.id');
            }
        }
    }

    /**
     * Ambil satu data email aktif untuk mode edit pada Data Email Bogorkab.
     *
     * @return array<string, mixed>|null
     */
    public function findEmailForEdit(int $id, ?int $scopeInstansiId = null): ?array
    {
        if (! $this->hasTable('app_md_maildata') || $id <= 0) {
            return null;
        }

        $query = DB::table('app_md_maildata')
            ->where('id_maildata', $id)
            ->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('id_instansi', $scopeInstansiId);
        }

        $row = $query->first([
            'id_maildata',
            'id_instansi',
            'data_name',
            'data_nip',
            'data_nik',
            'id_golongan',
            'data_jab',
            'data_mail',
            'data_phone',
            'comt_maildata',
        ]);

        if (! $row) {
            return null;
        }

        return [
            'id' => (int) $row->id_maildata,
            'id_instansi' => (int) $row->id_instansi,
            'data_name' => $this->editableValue($row->data_name),
            'data_mail' => $this->editableValue($row->data_mail),
            'data_nip' => $this->editableValue($row->data_nip),
            'data_nik' => $this->editableValue($row->data_nik),
            'id_golongan' => (int) $row->id_golongan,
            'data_jab' => $this->editableValue($row->data_jab),
            'data_phone' => $this->editableValue($row->data_phone),
            'comt_maildata' => $this->editableValue($row->comt_maildata),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validateEmailPayload(Request $request, ?int $fixedInstansiId = null): array
    {
        $rules = [
            'data_name' => ['required', 'string', 'max:255'],
            'data_mail' => ['required', 'email', 'max:100'],
            'data_nip' => ['nullable', 'string', 'max:255'],
            'data_nik' => ['nullable', 'string', 'max:255'],
            'id_golongan' => ['nullable', 'integer'],
            'data_jab' => ['nullable', 'string', 'max:255'],
            'data_phone' => ['nullable', 'string', 'max:255'],
            'comt_maildata' => ['nullable', 'string', 'max:255'],
        ];

        if ($fixedInstansiId === null) {
            $instansiRules = ['required', 'integer'];
            if ($this->hasTable('app_md_instansi')) {
                $instansiRules[] = Rule::exists('app_md_instansi', 'id_instansi')->where('flag_del', 0);
            }
            $rules['id_instansi'] = $instansiRules;
        }

        if ($this->hasTable('app_md_golongan')) {
            $rules['id_golongan'][] = Rule::exists('app_md_golongan', 'id_golongan')->where('flag_del', 0);
        }

        $validated = $request->validate($rules, [
            'id_instansi.required' => 'Instansi wajib dipilih.',
            'id_instansi.exists' => 'Instansi tidak ditemukan di database.',
            'data_name.required' => 'Nama pemilik email wajib diisi.',
            'data_mail.required' => 'Alamat email wajib diisi.',
            'data_mail.email' => 'Format alamat email tidak valid.',
            'id_golongan.exists' => 'Golongan yang dipilih tidak valid.',
        ]);

        if ($fixedInstansiId !== null) {
            $validated['id_instansi'] = $fixedInstansiId;
        }

        return $validated;
    }

    /**
     * Tambah data email baru pada tabel app_md_maildata.
     *
     * @param  array<string, mixed>  $data
     */
    public function createEmail(array $data, int|string|null $userId = null): int
    {
        return DB::transaction(function () use ($data, $userId): int {
            $nextId = ((int) DB::table('app_md_maildata')->max('id_maildata')) + 1;
            $payload = $this->buildEmailPersistencePayload($data, $userId);
            $payload['id_maildata'] = $nextId;
            $payload['flag_del'] = 0;

            DB::table('app_md_maildata')->insert($payload);

            return $nextId;
        });
    }

    /**
     * Perbarui data email aktif pada tabel app_md_maildata.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEmail(
        int $id,
        array $data,
        int|string|null $userId = null,
        ?int $scopeInstansiId = null
    ): bool {
        $query = DB::table('app_md_maildata')
            ->where('id_maildata', $id)
            ->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('id_instansi', $scopeInstansiId);
        }

        if (! $query->exists()) {
            return false;
        }

        $updateQuery = DB::table('app_md_maildata')
            ->where('id_maildata', $id)
            ->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $updateQuery->where('id_instansi', $scopeInstansiId);
        }
        $updateQuery->update($this->buildEmailPersistencePayload($data, $userId));

        return true;
    }

    /**
     * Hapus permanen (DELETE FROM) data email pada tabel app_md_maildata.
     */
    public function deleteEmail(int $id, int|string|null $userId = null, ?int $scopeInstansiId = null): bool
    {
        $query = DB::table('app_md_maildata')
            ->where('id_maildata', $id)
            ->where('flag_del', 0);
        if ($scopeInstansiId !== null) {
            $query->where('id_instansi', $scopeInstansiId);
        }

        return $query->delete() > 0;
    }

    /**
     * Susun payload persistence aman (semua kolom NOT NULL di app_md_maildata terisi valid).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildEmailPersistencePayload(array $data, int|string|null $userId): array
    {
        $golonganId = (int) ($data['id_golongan'] ?? 0);
        if ($golonganId <= 0) {
            $golonganId = $this->resolveDefaultGolonganId();
        }

        return [
            'id_instansi' => (int) ($data['id_instansi'] ?? 0),
            'data_name' => $this->normalizeNotNullField($data['data_name'] ?? null),
            'data_nip' => $this->normalizeNotNullField($data['data_nip'] ?? null),
            'data_nik' => $this->normalizeNotNullField($data['data_nik'] ?? null),
            'id_golongan' => $golonganId,
            'data_jab' => $this->normalizeNotNullField($data['data_jab'] ?? null),
            'data_mail' => strtolower($this->normalizeNotNullField($data['data_mail'] ?? null)),
            'data_phone' => $this->normalizeNotNullField($data['data_phone'] ?? null),
            'comt_maildata' => $this->normalizeNotNullField($data['comt_maildata'] ?? null),
            'id_user' => (string) ($userId ?? 1),
            'tgl_data' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function resolveDefaultGolonganId(): int
    {
        if (! $this->hasTable('app_md_golongan')) {
            return 0;
        }

        $fallbackId = DB::table('app_md_golongan')
            ->where('flag_del', 0)
            ->where('code_golongan', '-')
            ->value('id_golongan');

        return $fallbackId !== null ? (int) $fallbackId : 0;
    }

    private function normalizeNotNullField(mixed $raw, string $fallback = '-'): string
    {
        $value = trim((string) ($raw ?? ''));

        return $value !== '' ? $value : $fallback;
    }

    private function editableValue(mixed $raw): string
    {
        $value = trim((string) ($raw ?? ''));

        return ($value === '' || $value === '-') ? '' : $value;
    }

    private function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableCache)) {
            $this->tableCache[$table] = Schema::hasTable($table);
        }

        return $this->tableCache[$table];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function emptyPaginator(int $perPage): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            [],
            0,
            $perPage,
            Paginator::resolveCurrentPage(),
            ['path' => Paginator::resolveCurrentPath()]
        );
    }

    private function sanitizePerPage(int $perPage): int
    {
        if (in_array($perPage, [15, 25, 50, 100], true)) {
            return $perPage;
        }

        return 15;
    }

    private function normalizeDomain(mixed $raw): string
    {
        $value = trim((string) ($raw ?? ''));
        if ($value === '' || $value === '-' || $value === '0') {
            return '';
        }

        $value = preg_replace('#^https?://#i', '', $value) ?? $value;
        $value = rtrim($value, '/');

        return trim($value);
    }

    private function cleanText(mixed $raw, string $fallback = '-'): string
    {
        $value = trim((string) ($raw ?? ''));
        if ($value === '' || $value === '-') {
            return $fallback;
        }

        return $value;
    }

    private function formatDateDisplay(mixed $date, mixed $time = null): string
    {
        $rawDate = trim((string) ($date ?? ''));
        if ($rawDate === '' || str_starts_with($rawDate, '0000-00-00')) {
            return '-';
        }

        try {
            $formatted = Carbon::parse($rawDate)->translatedFormat('d M Y');
        } catch (\Throwable) {
            return $rawDate;
        }

        $rawTime = trim((string) ($time ?? ''));
        if ($rawTime !== '' && $rawTime !== '-') {
            return "{$formatted} ({$rawTime})";
        }

        return $formatted;
    }

    private function maskNik(mixed $rawNik): string
    {
        $nik = preg_replace('/\D+/', '', trim((string) ($rawNik ?? ''))) ?? '';
        if (strlen($nik) < 8) {
            return '-';
        }

        return substr($nik, 0, 4).str_repeat('*', max(4, strlen($nik) - 8)).substr($nik, -4);
    }
}
