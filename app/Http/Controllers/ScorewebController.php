<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\TalasDatabaseService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ScorewebController extends Controller
{
    /** @var array<string, string> */
    private const ALLOWED_SORTS = [
        'instansi' => 'Urutan Instansi (A-Z)',
        'total_desc' => 'Total Poin Tertinggi',
        'total_asc' => 'Total Poin Terendah',
        'konten_desc' => 'Konten Terbanyak',
        'inovasi_desc' => 'Inovasi Terbanyak',
        'update_desc' => 'Update Terbaru',
    ];

    /**
     * Tampilkan halaman penilaian pengelolaan website pemerintah kategori Kecamatan (Scoreweb Kecamatan).
     */
    public function kecamatan(Request $request, TalasDatabaseService $databaseService): View
    {
        /** @var array<string, mixed> $talas */
        $talas = config('talas');

        $allRows = $databaseService->getScorewebRows('KECAMATAN');

        // Hitung peringkat nasional/kabupaten berdasarkan total poin tertinggi (tie-breaker: konten, inovasi, id)
        $rankedOrder = $allRows;
        usort($rankedOrder, static function (array $a, array $b): int {
            if ($b['total'] !== $a['total']) {
                return $b['total'] <=> $a['total'];
            }
            if ($b['konten'] !== $a['konten']) {
                return $b['konten'] <=> $a['konten'];
            }
            if ($b['inovasi'] !== $a['inovasi']) {
                return $b['inovasi'] <=> $a['inovasi'];
            }

            return $a['no'] <=> $b['no'];
        });

        $rankMap = [];
        foreach ($rankedOrder as $idx => $rankedRow) {
            $rankMap[$rankedRow['id']] = $idx + 1;
        }

        $enrichedRows = array_map(static function (array $row) use ($rankMap): array {
            $row['peringkat'] = $rankMap[$row['id']] ?? $row['no'];

            return $row;
        }, $allRows);

        $totalInstansi = count($enrichedRows);
        $totalKonten = array_sum(array_column($enrichedRows, 'konten'));
        $totalInovasi = array_sum(array_column($enrichedRows, 'inovasi'));
        $avgTotal = $totalInstansi > 0
            ? round(array_sum(array_column($enrichedRows, 'total')) / $totalInstansi, 1)
            : 0.0;
        $topScorer = $rankedOrder[0] ?? null;

        $rawQuery = $request->query('q');
        $searchQuery = is_string($rawQuery) ? mb_substr(trim($rawQuery), 0, 80) : '';

        $rawSort = $request->query('sort');
        $activeSort = is_string($rawSort) && array_key_exists($rawSort, self::ALLOWED_SORTS)
            ? $rawSort
            : 'instansi';

        $filteredRows = $enrichedRows;
        if ($searchQuery !== '') {
            $needle = mb_strtolower($searchQuery);
            $filteredRows = array_values(array_filter(
                $filteredRows,
                static fn (array $row): bool => str_contains(mb_strtolower($row['instansi']), $needle)
                    || str_contains(mb_strtolower($row['website']), $needle),
            ));
        }

        usort($filteredRows, static function (array $a, array $b) use ($activeSort): int {
            return match ($activeSort) {
                'total_desc' => ($b['total'] <=> $a['total']) ?: ($a['no'] <=> $b['no']),
                'total_asc' => ($a['total'] <=> $b['total']) ?: ($a['no'] <=> $b['no']),
                'konten_desc' => ($b['konten'] <=> $a['konten']) ?: ($b['total'] <=> $a['total']),
                'inovasi_desc' => ($b['inovasi'] <=> $a['inovasi']) ?: ($b['total'] <=> $a['total']),
                'update_desc' => strcmp($b['update_iso'], $a['update_iso']) ?: ($b['total'] <=> $a['total']),
                default => $a['no'] <=> $b['no'],
            };
        });

        return view('scoreweb.kecamatan', [
            'meta' => $talas['meta'],
            'rows' => $filteredRows,
            'totalInstansi' => $totalInstansi,
            'filteredCount' => count($filteredRows),
            'summary' => [
                'total_instansi' => $totalInstansi,
                'total_konten' => $totalKonten,
                'total_inovasi' => $totalInovasi,
                'rata_rata' => number_format($avgTotal, 1, '.', ''),
                'tertinggi' => $topScorer,
            ],
            'searchQuery' => $searchQuery,
            'activeSort' => $activeSort,
            'sortOptions' => self::ALLOWED_SORTS,
        ]);
    }
}
