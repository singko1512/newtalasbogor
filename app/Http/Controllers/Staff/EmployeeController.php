<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\Technician;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $roleFilter = $request->string('role')->toString();

        $users = User::query()
            ->with(['role', 'department', 'technician'])
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.trim((string) $request->string('search')).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nip', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($statusFilter !== '', fn (Builder $q) => $q->where('account_status', $statusFilter))
            ->when($roleFilter !== '', fn (Builder $q) => $q->whereHas('role', fn (Builder $r) => $r->where('slug', $roleFilter)))
            ->orderByRaw("CASE account_status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 WHEN 'inactive' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $pendingCount = User::query()->where('account_status', User::STATUS_PENDING)->count();
        $roles = Role::query()->orderBy('id')->get();
        $departments = Department::query()->active()->orderBy('name')->get();

        return view('staff.employees.index', compact(
            'users',
            'pendingCount',
            'roles',
            'departments',
            'statusFilter',
            'roleFilter'
        ));
    }

    public function approve(Request $request, User $user, NotificationService $notifications): RedirectResponse
    {
        if ($user->account_status !== User::STATUS_PENDING) {
            return back()->with('success', 'Akun tersebut sudah diproses sebelumnya.');
        }

        $user->update([
            'account_status' => User::STATUS_ACTIVE,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        $notifications->notifyUser(
            $user,
            'account_approved',
            'Akun Anda Telah Diaktifkan',
            'Akun pegawai Kominfo Anda telah diverifikasi. Anda kini dapat login dan mengajukan tiket.',
            null,
            route('pegawai.dashboard')
        );

        return back()->with('success', "Akun {$user->name} berhasil diaktifkan.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->user()->isSupervisor() && ! $user->isPegawai()) {
            abort(403, 'Hanya Supervisor yang dapat menolak akun petugas/supervisor.');
        }

        $user->update([
            'account_status' => User::STATUS_REJECTED,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => $validated['rejection_reason'] ?? 'Data kepegawaian tidak sesuai.',
        ]);

        return back()->with('success', "Pendaftaran akun {$user->name} ditolak.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $newStatus = $user->account_status === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        $user->update(['account_status' => $newStatus]);

        $label = $newStatus === User::STATUS_ACTIVE ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$label}.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'min:8', 'max:30', 'unique:users,nip'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'position' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', Rule::in(array_keys(Technician::SPECIALTIES))],
            'password' => ['required', Password::min(8)],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);

        DB::transaction(function () use ($validated, $role, $request): void {
            $user = User::query()->create([
                'role_id' => $role->id,
                'department_id' => $validated['department_id'],
                'nip' => trim($validated['nip']),
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'position' => $validated['position'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'account_status' => User::STATUS_ACTIVE,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'password' => Hash::make($validated['password']),
            ]);

            if (in_array($role->slug, [Role::PETUGAS, Role::SUPERVISOR], true)) {
                Technician::query()->create([
                    'user_id' => $user->id,
                    'specialty' => $validated['specialty'] ?? 'Lainnya',
                    'is_available' => true,
                ]);
            }
        });

        return back()->with('success', "Akun {$validated['name']} berhasil dibuat dan langsung aktif.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'position' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', Rule::in(array_keys(Technician::SPECIALTIES))],
            'is_available' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(8)],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);

        DB::transaction(function () use ($validated, $role, $user, $request): void {
            $updates = [
                'name' => trim($validated['name']),
                'role_id' => $role->id,
                'department_id' => $validated['department_id'],
                'position' => $validated['position'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $updates['password'] = Hash::make($validated['password']);
            }

            $user->update($updates);

            if (in_array($role->slug, [Role::PETUGAS, Role::SUPERVISOR], true)) {
                Technician::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'specialty' => $validated['specialty'] ?? ($user->technician?->specialty ?? 'Lainnya'),
                        'is_available' => $request->boolean('is_available', true),
                    ]
                );
            }
        });

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }
}
