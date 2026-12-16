<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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

        $editingAplikasi = $request->filled('edit') && $dataset['lookup_options_ready']
            ? $adminDb->findAplikasiForEdit($request->integer('edit'))
            : null;

        return view('staff.aplikasi.index', [
            'dataset' => $dataset,
            'editingAplikasi' => $editingAplikasi,
        ]);
    }

    public function store(Request $request, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateAplikasiPayload($request);
        $adminDb->createAplikasi($validated, $request->user()?->id);

        return redirect()
            ->route('staff.aplikasi.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data aplikasi baru ('.$validated['app_name'].') berhasil ditambahkan ke database.');
    }

    public function update(Request $request, int $aplikasiId, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateAplikasiPayload($request);
        $updated = $adminDb->updateAplikasi($aplikasiId, $validated, $request->user()?->id);
        abort_unless($updated, 404);

        return redirect()
            ->route('staff.aplikasi.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data aplikasi ('.$validated['app_name'].') berhasil diperbarui.');
    }

    public function destroy(Request $request, int $aplikasiId, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        $deleted = $adminDb->deleteAplikasi($aplikasiId, $request->user()?->id);
        abort_unless($deleted, 404);

        return redirect()
            ->route('staff.aplikasi.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data aplikasi berhasil dihapus permanen dari database.');
    }

    /**
     * @return array<string, int|string>
     */
    private function extractFilterRedirectParams(Request $request): array
    {
        $perPage = $request->integer('_filter_per_page');

        return array_filter([
            'search' => trim((string) $request->input('_filter_search', '')),
            'instansi_id' => $request->integer('_filter_instansi_id') ?: null,
            'state' => trim((string) $request->input('_filter_state', '')),
            'host' => trim((string) $request->input('_filter_host', '')),
            'laypemdi' => trim((string) $request->input('_filter_laypemdi', '')),
            'smartcity' => trim((string) $request->input('_filter_smartcity', '')),
            'per_page' => $perPage > 0 && $perPage !== 15 ? $perPage : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
