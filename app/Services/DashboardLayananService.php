<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardLayananService
{
    /** @var array<int, string> */
    private const ALLOWED_PAGES = [
        'dashboard',
        'website_kec',
        'website_kel',
        'assesment',
    ];

    /** @var array<int, string> */
    private const ASPEK_LABELS = [
        'RESIKO',
        'PERUBAHAN',
        'PENGETAHUAN',
        'BCP',
        'RELASI',
        'API',
        'SLA',
        'SKM',
    ];

    /** @var array<string, string> */
    private const WEBSITE_CATEGORY_LABELS = [
        'PEMKAB' => 'BOGORKAB',
        'SKPD' => 'PERANGKAT DAERAH',
        'KECAMATAN' => 'KECAMATAN',
        'KELURAHAN' => 'KELURAHAN',
        'LAINNYA' => 'LAINNYA',
    ];

    /**
     * Validasi parameter navigasi xpage/cdx mengikuti konvensi md5 legacy.
     */
    public function resolveValidPage(?string $xpage, ?string $cdx): ?string
    {
        if ($xpage === null || $xpage === '') {
            return 'dashboard';
        }

        if (! in_array($xpage, self::ALLOWED_PAGES, true)) {
            return null;
        }

        if ($cdx !== null && $cdx !== '' && ! hash_equals(md5($xpage), $cdx)) {
            return null;
        }

        return $xpage;
    }

    /**
     * Ambil data chart dan rekap utama Dashboard Layanan.
     *
     * @return array{
     *     webInstansiLabels: array<int, string>,
     *     webInstansiValues: array<int, int>,
     *     webDesaLabels: array<int, string>,
     *     webDesaValues: array<int, int>,
     *     statusLabels: array<int, string>,
     *     statusValues: array<int, int>,
     *     hostingLabels: array<int, string>,
     *     hostingValues: array<int, int>,
     *     jenisLabels: array<int, string>,
     *     jenisValues: array<int, int>
     * }
     */
    public function getOverviewData(): array
    {
        $webInstansi = $this->loadWebsiteInstansiBreakdown();
        $webDesa = $this->loadWebsiteDesaYearly();

        [$statusLabels, $statusValues] = $this->loadWebdataGroupCounts('app_state');
        [$hostingLabels, $hostingValues] = $this->loadWebdataGroupCounts('app_host');
        [$jenisLabels, $jenisValues] = $this->loadWebdataGroupCounts('mod_apptype');

        return [
            'webInstansiLabels' => $webInstansi['labels'],
            'webInstansiValues' => $webInstansi['values'],
            'webDesaLabels' => $webDesa['labels'],
            'webDesaValues' => $webDesa['values'],
            'statusLabels' => $statusLabels,
            'statusValues' => $statusValues,
            'hostingLabels' => $hostingLabels,
            'hostingValues' => $hostingValues,
            'jenisLabels' => $jenisLabels,
            'jenisValues' => $jenisValues,
        ];
    }

    /**
     * Ambil data chart dan tabel keaktifan website Kecamatan atau Kelurahan.
     *
     * @return array{
     *     rows: array<int, array{name_instansi: string, opd_web: string, jum_konten: int, jum_inovasi: int, last_update: string}>,
     *     kontenLabels: array<int, string>,
     *     kontenValues: array<int, int>,
     *     inovasiLabels: array<int, string>,
     *     inovasiValues: array<int, int>
     * }
     */
    public function getWebsiteTerritoryData(string $typeInstansi): array
    {
        if (! Schema::hasTable('app_md_instansi')) {
            return [
                'rows' => [],
                'kontenLabels' => [],
                'kontenValues' => [],
                'inovasiLabels' => [],
                'inovasiValues' => [],
            ];
        }

        $records = DB::select(
            'SELECT name_instansi, opd_web, jum_konten, jum_inovasi, last_update FROM app_md_instansi WHERE type_instansi = ? AND flag_del = 0',
            [$typeInstansi],
        );

        $rows = [];
        foreach ($records as $row) {
            $lastUpdate = '';
            if (! empty($row->last_update)) {
                try {
                    $lastUpdate = Carbon::parse((string) $row->last_update)->format('Y-m-d');
                } catch (\Throwable) {
                    $lastUpdate = (string) $row->last_update;
                }
            }

            $rows[] = [
                'name_instansi' => (string) ($row->name_instansi ?? ''),
                'opd_web' => trim((string) ($row->opd_web ?? '')),
                'jum_konten' => (int) ($row->jum_konten ?? 0),
                'jum_inovasi' => (int) ($row->jum_inovasi ?? 0),
                'last_update' => $lastUpdate,
            ];
        }

        $byKonten = $rows;
        usort($byKonten, static fn (array $a, array $b): int => $b['jum_konten'] <=> $a['jum_konten']);

        $byInovasi = $rows;
        usort($byInovasi, static fn (array $a, array $b): int => $b['jum_inovasi'] <=> $a['jum_inovasi']);

        return [
            'rows' => $rows,
            'kontenLabels' => array_column($byKonten, 'name_instansi'),
            'kontenValues' => array_column($byKonten, 'jum_konten'),
            'inovasiLabels' => array_column($byInovasi, 'name_instansi'),
            'inovasiValues' => array_column($byInovasi, 'jum_inovasi'),
        ];
    }

    /**
     * Ambil data rekapitulasi asesmen layanan perangkat daerah.
     *
     * @return array{
     *     skpdLabels: array<int, string>,
     *     skpdTotalLayanan: array<int, int>,
     *     skpdTotalAssesment: array<int, int>,
     *     aspekLabels: array<int, string>,
     *     aspekValues: array<int, int>,
     *     rekapRows: array<int, array{
     *         app_name: string,
     *         name_instansi: string,
     *         jum1: int,
     *         jum2: int,
     *         jum3: int,
     *         jum4: int,
     *         jum5: int,
     *         jum6: int,
     *         jum7: int,
     *         jum8: int,
     *         total: int
     *     }>
     * }
     */
    public function getAssesmentOverviewData(): array
    {
        if (
            ! Schema::hasTable('app_md_instansi')
            || ! Schema::hasTable('app_md_webdata')
            || ! Schema::hasTable('app_pmd_assesment')
            || ! Schema::hasTable('app_pmd_layparam')
            || ! Schema::hasTable('app_pmd_layatrib')
        ) {
            return [
                'skpdLabels' => [],
                'skpdTotalLayanan' => [],
                'skpdTotalAssesment' => [],
                'aspekLabels' => self::ASPEK_LABELS,
                'aspekValues' => array_fill(0, 8, 0),
                'rekapRows' => [],
            ];
        }

        $skpdRows = DB::select("
            SELECT
                a.id_instansi,
                a.name_instansi,
                (SELECT COUNT(w.id_webdata) FROM app_md_webdata w WHERE w.flag_del = 0 AND w.id_instansi = a.id_instansi) AS jum1,
                (SELECT COUNT(DISTINCT p.id_webdata) FROM app_pmd_assesment p WHERE p.flag_del = 0 AND p.id_instansi = a.id_instansi) AS jum2
            FROM app_md_instansi a
            WHERE a.flag_del = 0 AND a.type_instansi = 'SKPD'
            ORDER BY a.name_instansi
        ");

        $skpdLabels = [];
        $skpdTotalLayanan = [];
        $skpdTotalAssesment = [];
        foreach ($skpdRows as $skpd) {
            $skpdLabels[] = (string) $skpd->name_instansi;
            $skpdTotalLayanan[] = (int) $skpd->jum1;
            $skpdTotalAssesment[] = (int) $skpd->jum2;
        }

        $aspekCounts = array_fill(1, 8, 0);
        $aspekQueryRows = DB::select('
            SELECT c.id_layaspek, COUNT(DISTINCT a.id_webdata) AS jum
            FROM app_pmd_assesment a
            JOIN app_pmd_layparam b ON a.id_layparam = b.id_layparam
            JOIN app_pmd_layatrib c ON b.id_layatrib = c.id_layatrib
            WHERE a.flag_del = 0 AND c.id_layaspek BETWEEN 1 AND 8
            GROUP BY c.id_layaspek
        ');
        foreach ($aspekQueryRows as $aspekRow) {
            $idAspek = (int) $aspekRow->id_layaspek;
            if (array_key_exists($idAspek, $aspekCounts)) {
                $aspekCounts[$idAspek] = (int) $aspekRow->jum;
            }
        }

        $rekapQueryRows = DB::select("
            SELECT
                k.id_instansi,
                k.id_webdata,
                COALESCE(w.app_name, '') AS app_name,
                COALESCE(i.name_instansi, '') AS name_instansi,
                k.jum1,
                k.jum2,
                k.jum3,
                k.jum4,
                k.jum5,
                k.jum6,
                k.jum7,
                k.jum8
            FROM (
                SELECT
                    a.id_instansi,
                    a.id_webdata,
                    SUM(CASE WHEN c.id_layaspek = 1 THEN 1 ELSE 0 END) AS jum1,
                    SUM(CASE WHEN c.id_layaspek = 2 THEN 1 ELSE 0 END) AS jum2,
                    SUM(CASE WHEN c.id_layaspek = 3 THEN 1 ELSE 0 END) AS jum3,
                    SUM(CASE WHEN c.id_layaspek = 4 THEN 1 ELSE 0 END) AS jum4,
                    SUM(CASE WHEN c.id_layaspek = 5 THEN 1 ELSE 0 END) AS jum5,
                    SUM(CASE WHEN c.id_layaspek = 6 THEN 1 ELSE 0 END) AS jum6,
                    SUM(CASE WHEN c.id_layaspek = 7 THEN 1 ELSE 0 END) AS jum7,
                    SUM(CASE WHEN c.id_layaspek = 8 THEN 1 ELSE 0 END) AS jum8
                FROM app_pmd_assesment a
                JOIN app_pmd_layparam b ON a.id_layparam = b.id_layparam
                JOIN app_pmd_layatrib c ON b.id_layatrib = c.id_layatrib
                WHERE a.flag_del = 0
                GROUP BY a.id_instansi, a.id_webdata
            ) k
            LEFT JOIN app_md_webdata w ON k.id_webdata = w.id_webdata
            LEFT JOIN app_md_instansi i ON k.id_instansi = i.id_instansi
            ORDER BY k.id_instansi, k.id_webdata
        ");

        $rekapRows = [];
        foreach ($rekapQueryRows as $row) {
            $j1 = (int) $row->jum1;
            $j2 = (int) $row->jum2;
            $j3 = (int) $row->jum3;
            $j4 = (int) $row->jum4;
            $j5 = (int) $row->jum5;
            $j6 = (int) $row->jum6;
            $j7 = (int) $row->jum7;
            $j8 = (int) $row->jum8;

            $rekapRows[] = [
                'app_name' => (string) $row->app_name,
                'name_instansi' => (string) $row->name_instansi,
                'jum1' => $j1,
                'jum2' => $j2,
                'jum3' => $j3,
                'jum4' => $j4,
                'jum5' => $j5,
                'jum6' => $j6,
                'jum7' => $j7,
                'jum8' => $j8,
                'total' => $j1 + $j2 + $j3 + $j4 + $j5 + $j6 + $j7 + $j8,
            ];
        }

        return [
            'skpdLabels' => $skpdLabels,
            'skpdTotalLayanan' => $skpdTotalLayanan,
            'skpdTotalAssesment' => $skpdTotalAssesment,
            'aspekLabels' => self::ASPEK_LABELS,
            'aspekValues' => array_values($aspekCounts),
            'rekapRows' => $rekapRows,
        ];
    }

    /**
     * Ambil rincian parameter asesmen per aspek untuk satu layanan aplikasi.
     *
     * @return array{
     *     appName: string,
     *     found: bool,
     *     aspects: array<int, array{
     *         id: int,
     *         label: string,
     *         attributes: array<int, array{
     *             id: int,
     *             index: int,
     *             name: string,
     *             items: array<int, array{name: string, value: string, note: string}>
     *         }>
     *     }>
     * }
     */
    public function getAssesmentDetail(string $appName): array
    {
        if (
            ! Schema::hasTable('app_md_webdata')
            || ! Schema::hasTable('app_pmd_layaspek')
            || ! Schema::hasTable('app_pmd_layatrib')
            || ! Schema::hasTable('app_pmd_assesment')
            || ! Schema::hasTable('app_pmd_layparam')
        ) {
            return [
                'appName' => $appName,
                'found' => false,
                'aspects' => [],
            ];
        }

        $appRow = DB::select(
            'SELECT id_webdata, app_name FROM app_md_webdata WHERE app_name = ? LIMIT 1',
            [$appName],
        );

        $targetApp = $appRow[0] ?? null;
        $idApp = $targetApp !== null ? (int) $targetApp->id_webdata : null;

        $aspectRows = DB::select('SELECT id_layaspek, comt_layaspek FROM app_pmd_layaspek WHERE flag_del = 0 ORDER BY id_layaspek');
        $attributeRows = DB::select('SELECT id_layatrib, id_layaspek, name_layatrib FROM app_pmd_layatrib WHERE flag_del = 0 ORDER BY id_layatrib');

        $hasLookup = Schema::hasTable('app_pmd_lookup');
        $paramRows = [];
        if ($idApp !== null) {
            $lookupSelect = $hasLookup ? "COALESCE(l.value_lookup, '') AS value_lookup" : "'' AS value_lookup";
            $lookupJoin = $hasLookup ? 'LEFT JOIN app_pmd_lookup l ON a.id_lookup = l.id_lookup' : '';

            $paramRows = DB::select(
                "SELECT b.id_layatrib, b.name_layparam, a.note_comment, {$lookupSelect}
                 FROM app_pmd_assesment a
                 JOIN app_pmd_layparam b ON a.id_layparam = b.id_layparam
                 {$lookupJoin}
                 WHERE a.flag_del = 0 AND a.id_webdata = ?
                 ORDER BY b.id_layatrib",
                [$idApp],
            );
        }

        $paramsByAttr = [];
        foreach ($paramRows as $paramRow) {
            $attrId = (int) $paramRow->id_layatrib;
            $paramsByAttr[$attrId][] = [
                'name' => (string) ($paramRow->name_layparam ?? ''),
                'value' => (string) ($paramRow->value_lookup ?? ''),
                'note' => (string) ($paramRow->note_comment ?? ''),
            ];
        }

        $attrsByAspek = [];
        foreach ($attributeRows as $attrRow) {
            $aspekId = (int) $attrRow->id_layaspek;
            $attrId = (int) $attrRow->id_layatrib;
            $attrsByAspek[$aspekId][] = [
                'id' => $attrId,
                'name' => (string) ($attrRow->name_layatrib ?? ''),
                'items' => $paramsByAttr[$attrId] ?? [],
            ];
        }

        $aspects = [];
        foreach ($aspectRows as $aspectRow) {
            $aspekId = (int) $aspectRow->id_layaspek;
            $rawAttrs = $attrsByAspek[$aspekId] ?? [];
            $indexedAttrs = [];
            foreach ($rawAttrs as $idx => $attr) {
                $attr['index'] = $idx + 1;
                $indexedAttrs[] = $attr;
            }

            $aspects[] = [
                'id' => $aspekId,
                'label' => (string) ($aspectRow->comt_layaspek ?? ''),
                'attributes' => $indexedAttrs,
            ];
        }

        return [
            'appName' => $targetApp !== null ? (string) $targetApp->app_name : $appName,
            'found' => $targetApp !== null,
            'aspects' => $aspects,
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function loadWebsiteInstansiBreakdown(): array
    {
        if (! Schema::hasTable('app_md_instansi')) {
            return [
                'labels' => array_values(self::WEBSITE_CATEGORY_LABELS),
                'values' => [1, 38, 40, 19, 2],
            ];
        }

        $rows = DB::select('SELECT type_instansi, COUNT(*) AS jum FROM app_md_instansi WHERE flag_del = 0 GROUP BY type_instansi');
        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row->type_instansi] = (int) $row->jum;
        }

        $labels = [];
        $values = [];
        foreach (self::WEBSITE_CATEGORY_LABELS as $typeKey => $displayLabel) {
            $labels[] = $displayLabel;
            $values[] = $counts[$typeKey] ?? 0;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function loadWebsiteDesaYearly(): array
    {
        $fallbackLabels = ['2018', '2019', '2020', '2021', '2022', '2023', '2024', '2025'];
        $fallbackValues = [120, 127, 48, 41, 38, 19, 11, 12];

        if (! Schema::hasTable('app_dat_webdesa')) {
            return ['labels' => $fallbackLabels, 'values' => $fallbackValues];
        }

        $rows = DB::select('SELECT reg_thn, COUNT(*) AS jum FROM app_dat_webdesa WHERE flag_del = 0 AND reg_thn > 0 GROUP BY reg_thn ORDER BY reg_thn');
        if ($rows === []) {
            return ['labels' => $fallbackLabels, 'values' => $fallbackValues];
        }

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = (string) $row->reg_thn;
            $values[] = (int) $row->jum;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, int>}
     */
    private function loadWebdataGroupCounts(string $column): array
    {
        $allowedColumns = ['app_state', 'app_host', 'mod_apptype'];
        if (! in_array($column, $allowedColumns, true) || ! Schema::hasTable('app_md_webdata')) {
            return [[], []];
        }

        $rows = DB::select(
            "SELECT {$column} AS grp, COUNT(id_webdata) AS jum FROM app_md_webdata WHERE flag_del = 0 GROUP BY {$column} ORDER BY {$column}",
        );

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = (string) ($row->grp ?? '');
            $values[] = (int) $row->jum;
        }

        return [$labels, $values];
    }
}
