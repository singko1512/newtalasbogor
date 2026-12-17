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
        $detailView = $this->resolveAssesmentDetailView($request, $service);
        if ($detailView !== null) {
            return $detailView;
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
            'assesment' => $this->renderAssesmentOverview($service),
            default => view('dashboardlayanan.index', [
                'mode' => 'dashboard',
                'activePage' => 'dashboard',
                'pageTitle' => 'DASHBOARD LAYANAN',
                'overviewData' => $service->getOverviewData(),
            ]),
        };
    }

    /**
     * Tampilkan halaman Statistik Layanan Pemkab Bogor (/statistik-layanan).
     */
    public function statistikLayanan(): never
    {
        abort(404);
    }

    /**
     * Tampilkan halaman Asesmen Layanan Pemkab Bogor (/asesmen-layanan).
     */
    public function asesmenLayanan(): never
    {
        abort(404);
    }

    /**
     * Tampilkan halaman Monitor Web Bogor Kab (/monitor-web-bogorkab).
     */
    public function monitorWebBogorkab(): never
    {
        abort(404);
    }

    /**
     * Tampilkan halaman Monitor Web Kecamatan (/monitor-web-kecamatan).
     */
    public function monitorWebKecamatan(): never
    {
        abort(404);
    }

    /**
     * Tampilkan halaman Monitor Web Kelurahan (/monitor-web-kelurahan).
     */
    public function monitorWebKelurahan(): never
    {
        abort(404);
    }

    /**
     * Tampilkan halaman Statistik Desa.id (/statistik-desaid).
     */
    public function statistikDesaid(): never
    {
        abort(404);
    }

    private function resolveAssesmentDetailView(Request $request, DashboardLayananService $service): ?View
    {
        $rawDetail = $request->query('dtlayanan');
        $detailName = is_string($rawDetail) ? trim($rawDetail) : '';

        if ($detailName === '') {
            return null;
        }

        return view('dashboardlayanan.index', [
            'mode' => 'detail',
            'activePage' => 'assesment',
            'pageTitle' => 'DATA ASSESMENT LAYANAN',
            'detailData' => $service->getAssesmentDetail($detailName),
        ]);
    }

    private function renderAssesmentOverview(DashboardLayananService $service): View
    {
        return view('dashboardlayanan.index', [
            'mode' => 'assesment',
            'activePage' => 'assesment',
            'pageTitle' => 'ASSESMENT LAYANAN PEMDI',
            'assesmentData' => $service->getAssesmentOverviewData(),
        ]);
    }
}
