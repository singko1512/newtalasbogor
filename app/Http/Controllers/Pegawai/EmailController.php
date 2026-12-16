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

class EmailController extends Controller
{
    public function index(
        Request $request,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): View {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        $dataset = $adminDb->queryEmails([
            'search' => (string) $request->string('search'),
            'per_page' => $request->integer('per_page', 25),
        ], $instansiId);
        $editingEmail = null;
        if ($request->filled('edit')) {
            $editingEmail = $adminDb->findEmailForEdit($request->integer('edit'), $instansiId);
            abort_unless($editingEmail !== null, 404);
        }

        return view('pegawai.emails.index', [
            'dataset' => $dataset,
            'editingEmail' => $editingEmail,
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
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateEmailPayload($request, $instansiId);
        $adminDb->createEmail($validated, $user->getKey());

        return redirect()
            ->route('pegawai.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        int $emailId,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        $validated = $adminDb->validateEmailPayload($request, $instansiId);
        $updated = $adminDb->updateEmail($emailId, $validated, $user->getKey(), $instansiId);
        abort_unless($updated, 404);

        return redirect()
            ->route('pegawai.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $emailId,
        AdminDatabaseService $adminDb,
        PegawaiInstansiResolver $instansiResolver
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $instansiId = $instansiResolver->resolve($user);
        if (! Schema::hasTable('app_md_maildata')) {
            return back()->withErrors(['app_md_maildata' => 'Tabel app_md_maildata belum tersedia di database aktif.']);
        }

        abort_unless($adminDb->deleteEmail($emailId, $user->getKey(), $instansiId), 404);

        return redirect()
            ->route('pegawai.emails.index', $this->extractFilterRedirectParams($request))
            ->with('success', 'Data email berhasil dihapus.');
    }

    /**
     * @return array<string, string>
     */
    private function extractFilterRedirectParams(Request $request): array
    {
        $search = trim((string) $request->input('_filter_search', ''));

        return $search !== '' ? ['search' => $search] : [];
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
