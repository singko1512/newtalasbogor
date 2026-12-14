<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailController extends Controller
{
    public function index(Request $request, AdminDatabaseService $adminDb): View
    {
        $dataset = $adminDb->queryEmails([
            'search' => (string) $request->string('search'),
            'instansi_id' => $request->integer('instansi_id'),
            'golongan_id' => $request->integer('golongan_id'),
            'domain' => (string) $request->string('domain'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return view('staff.emails.index', [
            'dataset' => $dataset,
        ]);
    }
}
