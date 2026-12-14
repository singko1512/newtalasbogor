<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardLayananService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardLayananController extends Controller
{
    /**
     * Tampilkan Dashboard Layanan & Asesmen Pemkab Bogor (pengganti folder legacy dashboardlayanan).
     */
    public function index(Request $request, DashboardLayananService $service): View
    {
        $rawDetail = $request->query('dtlayanan');
        $detailName = is_string($rawDetail) ? trim($rawDetail) : '';

        if ($detailName !== '') {
            $detailData = $service->getAssesmentDetail($detailName);

            return view('dashboardlayanan.index', [
                'mode' => 'detail',
                'activePage' => 'assesment',
                'pageTitle' => 'DATA ASSESMENT LAYANAN',
                'detailData' => $detailData,
            ]);
        }

        $rawPage = $request->query('xpage');
        $rawCdx = $request->query('cdx');
        $activePage = $service->resolveValidPage(
            is_string($rawPage) ? $rawPage : null,
            is_string($rawCdx) ? $rawCdx : null,
        );

        if ($activePage === null) {
            abort(404);
        }

        return match ($activePage) {
            'website_kec' => view('dashboardlayanan.index', [
                'mode' => 'website_kec',
                'activePage' => $activePage,
                'pageTitle' => 'WEBSITE KECAMATAN',
                'territoryTitle' => 'Kecamatan',
                'territoryColHeader' => 'KECAMATAN',
                'territoryTableTitle' => 'DATA KEAKTIFAN WEBSITE KECAMATAN',
                'territoryData' => $service->getWebsiteTerritoryData('KECAMATAN'),
            ]),
            'website_kel' => view('dashboardlayanan.index', [
                'mode' => 'website_kel',
                'activePage' => $activePage,
                'pageTitle' => 'WEBSITE KELURAHAN',
                'territoryTitle' => 'Kelurahan',
                'territoryColHeader' => 'KELURAHAN',
                'territoryTableTitle' => 'DATA KEAKTIFAN WEBSITE KELURAHAN',
                'territoryData' => $service->getWebsiteTerritoryData('KELURAHAN'),
            ]),
            'assesment' => view('dashboardlayanan.index', [
                'mode' => 'assesment',
                'activePage' => $activePage,
                'pageTitle' => 'ASSESMENT LAYANAN PEMDI',
                'assesmentData' => $service->getAssesmentOverviewData(),
            ]),
            default => view('dashboardlayanan.index', [
                'mode' => 'dashboard',
                'activePage' => 'dashboard',
                'pageTitle' => 'DASHBOARD LAYANAN',
                'overviewData' => $service->getOverviewData(),
            ]),
        };
    }
}
