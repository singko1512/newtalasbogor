<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;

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

        $validated = $this->validateAplikasiPayload($request, $adminDb);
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

        $validated = $this->validateAplikasiPayload($request, $adminDb);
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

    /**
     * @return array<string, mixed>
     */
    private function validateAplikasiPayload(Request $request, AdminDatabaseService $adminDb): array
    {
        $comboOptions = $adminDb->getAplikasiComboOptions();
        $missingLookupCodes = [];
        foreach (AdminDatabaseService::APLIKASI_LOOKUP_CODES as $field => $code) {
            if (($comboOptions[$field] ?? []) === []) {
                $missingLookupCodes[] = $code;
            }
        }

        if ($missingLookupCodes !== []) {
            throw ValidationException::withMessages([
                'lookup' => 'Pilihan lookup belum lengkap untuk: '.implode(', ', $missingLookupCodes).'. Jalankan seeder AplikasiLookupSeeder.',
            ]);
        }

        $instansiRules = ['required', 'integer'];
        if (Schema::hasTable('app_md_instansi')) {
            $instansiRules[] = Rule::exists('app_md_instansi', 'id_instansi')
                ->where('flag_del', 0)
                ->whereNot('type_instansi', 'ADMIN');
        }

        $rules = [
            'id_instansi' => $instansiRules,
            'app_name' => ['required', 'string', 'max:255'],
            'app_desc' => ['nullable', 'string', 'max:255'],
            'app_year' => ['nullable', 'integer', 'min:1990', 'max:2099'],
            'app_dev' => ['nullable', 'string', 'max:255'],
            'app_web' => ['nullable', 'string', 'max:255'],
            'app_ip' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_hp' => ['nullable', 'string', 'max:255'],
            'comt_webdata' => ['nullable', 'string', 'max:255'],
            'mod_crud' => ['nullable', 'array'],
            'mod_crud.*' => [
                'integer',
                Rule::in(array_column($comboOptions['mod_crud'], 'id')),
            ],
            'mod_api' => ['nullable', 'array'],
            'mod_api.*' => [
                'integer',
                Rule::in(array_column($comboOptions['mod_api'], 'id')),
            ],
        ];

        foreach (array_keys(AdminDatabaseService::APLIKASI_LOOKUP_CODES) as $comboField) {
            if (in_array($comboField, ['mod_crud', 'mod_api'], true)) {
                continue;
            }

            $allowed = $comboOptions[$comboField] ?? [];
            $rules[$comboField] = [
                'nullable',
                'integer',
                Rule::in(array_column($allowed, 'id')),
            ];
        }

        $validated = $request->validate($rules, [
            'id_instansi.required' => 'Instansi wajib dipilih.',
            'id_instansi.exists' => 'Instansi tidak ditemukan atau bukan instansi operasional.',
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'app_year.integer' => 'Tahun aplikasi harus berupa angka tahun.',
            'app_year.min' => 'Tahun aplikasi minimal 1990.',
            'app_year.max' => 'Tahun aplikasi maksimal 2099.',
        ]);

        foreach (AdminDatabaseService::APLIKASI_LOOKUP_CODES as $field => $code) {
            if (in_array($field, ['mod_crud', 'mod_api'], true) || ! isset($validated[$field])) {
                continue;
            }

            $validated[$field] = $this->lookupValueForId($comboOptions[$field], $validated[$field]);
        }

        foreach (['mod_crud', 'mod_api'] as $field) {
            $validated[$field] = array_map(
                fn (int|string $id): string => $this->lookupValueForId($comboOptions[$field], $id),
                $validated[$field] ?? [],
            );
        }

        return $validated;
    }

    /**
     * @param  array<int, array{id: int, value: string}>  $options
     */
    private function lookupValueForId(array $options, int|string $lookupId): string
    {
        foreach ($options as $option) {
            if ($option['id'] === (int) $lookupId) {
                return $option['value'];
            }
        }

        throw new LogicException('Lookup yang lolos validasi tidak ditemukan pada pilihan aktif.');
    }
}
