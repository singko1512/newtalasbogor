<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AplikasiController extends Controller
{
    public function index(Request $request, AdminDatabaseService $adminDb): View
    {
        $dataset = $adminDb->queryAplikasi([
            'search' => (string) $request->string('search'),
            'state' => (string) $request->string('state'),
            'host' => (string) $request->string('host'),
            'laypemdi' => (string) $request->string('laypemdi'),
            'smartcity' => (string) $request->string('smartcity'),
            'instansi_id' => $request->integer('instansi_id'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return view('staff.aplikasi.index', [
            'dataset' => $dataset,
        ]);
    }
}
