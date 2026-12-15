<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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

        $editingWebsite = $request->filled('edit')
            ? $adminDb->findWebsiteInstansiForEdit($kategori, $request->integer('edit'))
            : null;

        return view('staff.websites.category', [
            'kategori' => $kategori,
            'allCategories' => AdminDatabaseService::WEBSITE_CATEGORIES,
            'dataset' => $dataset,
            'editingWebsite' => $editingWebsite,
        ]);
    }

    public function store(Request $request, string $kategori, AdminDatabaseService $adminDb): RedirectResponse
    {
        abort_unless(array_key_exists($kategori, AdminDatabaseService::WEBSITE_CATEGORIES), 404);

        if (! Schema::hasTable('app_md_instansi')) {
            return back()->withErrors(['app_md_instansi' => 'Tabel app_md_instansi belum tersedia di database aktif.']);
        }

        $validated = $this->validateWebsitePayload($request, $kategori);
        $adminDb->createWebsiteInstansi($kategori, $validated, $request->user()?->id);

        return redirect()
            ->route('staff.websites.category', $this->extractFilterRedirectParams($request, $kategori))
            ->with('success', 'Data website instansi ('.$validated['name_instansi'].') berhasil ditambahkan.');
    }

    public function update(Request $request, string $kategori, int $instansiId, AdminDatabaseService $adminDb): RedirectResponse
    {
        abort_unless(array_key_exists($kategori, AdminDatabaseService::WEBSITE_CATEGORIES), 404);

        if (! Schema::hasTable('app_md_instansi')) {
            return back()->withErrors(['app_md_instansi' => 'Tabel app_md_instansi belum tersedia di database aktif.']);
        }

        $validated = $this->validateWebsitePayload($request, $kategori);
        $updated = $adminDb->updateWebsiteInstansi($kategori, $instansiId, $validated, $request->user()?->id);
        abort_unless($updated, 404);

        return redirect()
            ->route('staff.websites.category', $this->extractFilterRedirectParams($request, $kategori))
            ->with('success', 'Data website instansi ('.$validated['name_instansi'].') berhasil diperbarui.');
    }

    public function destroy(Request $request, string $kategori, int $instansiId, AdminDatabaseService $adminDb): RedirectResponse
    {
        abort_unless(array_key_exists($kategori, AdminDatabaseService::WEBSITE_CATEGORIES), 404);

        if (! Schema::hasTable('app_md_instansi')) {
            return back()->withErrors(['app_md_instansi' => 'Tabel app_md_instansi belum tersedia di database aktif.']);
        }

        $deleted = $adminDb->deleteWebsiteInstansi($kategori, $instansiId, $request->user()?->id);
        abort_unless($deleted, 404);

        return redirect()
            ->route('staff.websites.category', $this->extractFilterRedirectParams($request, $kategori))
            ->with('success', 'Data website instansi berhasil dihapus permanen dari database.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateWebsitePayload(Request $request, string $kategori): array
    {
        $isWilayah = in_array($kategori, ['desa', 'kelurahan'], true);
        $isDesa = $kategori === 'desa';

        return $request->validate([
            'name_instansi' => ['required', 'string', 'max:255'],
            'comt_instansi' => ['nullable', 'string', 'max:255'],
            'opd_web' => ['nullable', 'string', 'max:255'],
            'opd_oprnama' => ['nullable', 'string', 'max:255'],
            'opd_oprjab' => ['nullable', 'string', 'max:255'],
            'opd_oprtelp' => ['nullable', 'string', 'max:255'],
            'opd_webnote' => ['nullable', 'string', 'max:255'],
            'idx_kec' => $isWilayah ? ['nullable', 'integer', 'min:0'] : ['nullable'],
            'idx_kel' => $isWilayah ? ['nullable', 'integer', 'min:0'] : ['nullable'],
            'jum_konten' => $isDesa ? ['nullable'] : ['nullable', 'integer', 'min:0'],
            'jum_inovasi' => $isDesa ? ['nullable'] : ['nullable', 'integer', 'min:0'],
            'last_update' => $isDesa ? ['nullable'] : ['nullable', 'date'],
            'reg_thn' => $isDesa ? ['nullable', 'integer', 'min:1990', 'max:2100'] : ['nullable'],
            'web_form' => $isDesa ? ['nullable', 'string', 'max:50'] : ['nullable'],
            'portal_password' => ['nullable', 'string', 'min:4', 'max:100'],
        ], [
            'name_instansi.required' => 'Nama website / instansi wajib diisi.',
            'jum_konten.integer' => 'Jumlah konten harus berupa angka bulat.',
            'jum_inovasi.integer' => 'Jumlah inovasi harus berupa angka bulat.',
            'reg_thn.integer' => 'Tahun registrasi harus berupa tahun 4 digit.',
            'portal_password.min' => 'Kata sandi portal minimal 4 karakter jika diisi.',
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function extractFilterRedirectParams(Request $request, string $kategori): array
    {
        return array_filter([
            'kategori' => $kategori,
            'search' => trim((string) $request->input('_filter_search', '')),
            'domain_status' => trim((string) $request->input('_filter_domain_status', '')),
            'kecamatan_id' => $request->integer('_filter_kecamatan_id') ?: null,
            'reg_thn' => $request->integer('_filter_reg_thn') ?: null,
            'sort' => trim((string) $request->input('_filter_sort', '')) !== 'name_asc'
                ? trim((string) $request->input('_filter_sort', ''))
                : null,
            'per_page' => ($pp = $request->integer('_filter_per_page')) > 0 && $pp !== 15 ? $pp : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
