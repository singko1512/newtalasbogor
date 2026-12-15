<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AdminDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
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

        $editingEmail = $request->filled('edit')
            ? $adminDb->findEmailForEdit($request->integer('edit'))
            : null;

        return view('staff.emails.index', [
            'dataset' => $dataset,
            'editingEmail' => $editingEmail,
        ]);
    }

    public function store(Request $request, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        $validated = $this->validateEmailPayload($request);
        $adminDb->createEmail($validated, $request->user()?->id);

        return redirect()
            ->route('staff.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email baru ('.$validated['data_mail'].') berhasil ditambahkan ke database.');
    }

    public function update(Request $request, int $emailId, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        $validated = $this->validateEmailPayload($request);
        $updated = $adminDb->updateEmail($emailId, $validated, $request->user()?->id);
        abort_unless($updated, 404);

        return redirect()
            ->route('staff.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email ('.$validated['data_mail'].') berhasil diperbarui.');
    }

    public function destroy(Request $request, int $emailId, AdminDatabaseService $adminDb): RedirectResponse
    {
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        $deleted = $adminDb->deleteEmail($emailId, $request->user()?->id);
        abort_unless($deleted, 404);

        return redirect()
            ->route('staff.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email berhasil dihapus permanen dari database.');
    }

    /**
     * @return array<string, int|string>
     */
    private function extractFilterRedirectParams(Request $request): array
    {
        return array_filter([
            'search' => trim((string) $request->input('_filter_search', '')),
            'instansi_id' => $request->integer('_filter_instansi_id') ?: null,
            'golongan_id' => $request->integer('_filter_golongan_id') ?: null,
            'domain' => trim((string) $request->input('_filter_domain', '')),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEmailPayload(Request $request): array
    {
        $instansiRules = ['required', 'integer'];
        if (Schema::hasTable('app_md_instansi')) {
            $instansiRules[] = Rule::exists('app_md_instansi', 'id_instansi')->where('flag_del', 0);
        }

        $golonganRules = ['nullable', 'integer'];
        if (Schema::hasTable('app_md_golongan')) {
            $golonganRules[] = Rule::exists('app_md_golongan', 'id_golongan')->where('flag_del', 0);
        }

        return $request->validate([
            'id_instansi' => $instansiRules,
            'data_name' => ['required', 'string', 'max:255'],
            'data_mail' => ['required', 'email', 'max:100'],
            'data_nip' => ['nullable', 'string', 'max:255'],
            'data_nik' => ['nullable', 'string', 'max:255'],
            'id_golongan' => $golonganRules,
            'data_jab' => ['nullable', 'string', 'max:255'],
            'data_phone' => ['nullable', 'string', 'max:255'],
            'comt_maildata' => ['nullable', 'string', 'max:255'],
        ], [
            'id_instansi.required' => 'Instansi wajib dipilih.',
            'id_instansi.exists' => 'Instansi tidak ditemukan di database.',
            'data_name.required' => 'Nama pemilik email wajib diisi.',
            'data_mail.required' => 'Alamat email wajib diisi.',
            'data_mail.email' => 'Format alamat email tidak valid.',
            'id_golongan.exists' => 'Golongan yang dipilih tidak valid.',
        ]);
    }
}
