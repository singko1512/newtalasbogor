<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminDatabaseService;
use App\Services\PegawaiInstansiResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AplikasiController extends Controller
{
    public function index(
        Request $request,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): View {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        $dataset = $adminDb->queryAplikasi([
            'search' => (string) $request->string('search'),
            'per_page' => $request->integer('per_page', 15),
        ], $instansiId);

        $editingAplikasi = null;
        if ($request->filled('edit') && $dataset['lookup_options_ready']) {
            $editingAplikasi = $adminDb->findAplikasiForEdit($request->integer('edit'), $instansiId);
            abort_unless($editingAplikasi !== null, 404);
        }

        return view('pegawai.aplikasi.index', [
            'dataset' => $dataset,
            'editingAplikasi' => $editingAplikasi,
            'departmentName' => $user->department?->name ?? 'Instansi',
        ]);
    }

    public function store(
        Request $request,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateAplikasiPayload($request, $instansiId);
        $adminDb->createAplikasi($validated, $user->id);

        return redirect()
            ->route('pegawai.aplikasi.index')
            ->with('success', 'Data aplikasi berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        int $aplikasiId,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateAplikasiPayload($request, $instansiId);
        $updated = $adminDb->updateAplikasiForInstansi($aplikasiId, $validated, $user->id, $instansiId);
        abort_unless($updated, 404);

        return redirect()
            ->route('pegawai.aplikasi.index')
            ->with('success', 'Data aplikasi berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $aplikasiId,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        if (! Schema::hasTable('app_md_webdata')) {
            return back()->withErrors(['app_md_webdata' => 'Tabel app_md_webdata belum tersedia di database aktif.']);
        }

        abort_unless($adminDb->deleteAplikasiForInstansi($aplikasiId, $instansiId), 404);

        return redirect()
            ->route('pegawai.aplikasi.index')
            ->with('success', 'Data aplikasi berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
