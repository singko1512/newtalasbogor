<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(AdminDatabaseService $adminDb): View
    {
        $summary = $adminDb->getDashboardOverviewSummary();

        return view('staff.websites.index', [
            'websiteTotal' => $summary['website_total'],
            'websiteWithDomain' => $summary['website_with_domain'],
            'categories' => $summary['website_categories'],
        ]);
    }

    public function category(Request $request, string $kategori, AdminDatabaseService $adminDb): View
    {
        abort_unless(array_key_exists($kategori, AdminDatabaseService::WEBSITE_CATEGORIES), 404);

        $dataset = $adminDb->queryWebsiteInstansi($kategori, [
            'search' => (string) $request->string('search'),
            'domain_status' => (string) $request->string('domain_status'),
            'kecamatan_id' => $request->integer('kecamatan_id'),
            'reg_thn' => $request->integer('reg_thn'),
            'sort' => (string) $request->string('sort', 'name_asc'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return view('staff.websites.category', [
            'kategori' => $kategori,
            'allCategories' => AdminDatabaseService::WEBSITE_CATEGORIES,
            'dataset' => $dataset,
        ]);
    }
}
