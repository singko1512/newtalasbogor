<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PegawaiInstansiResolver
{
    public function resolve(User $user): int
    {
        $user->loadMissing('department');
        $department = $user->department;
        $instansiId = (int) ($department?->legacy_instansi_id ?? 0);

        abort_unless(
            $user->isPegawai()
                && $department?->instansi_type === 'SKPD'
                && $instansiId > 0,
            403
        );

        if (Schema::hasTable('app_md_instansi')) {
            $isActiveSkpd = DB::table('app_md_instansi')
                ->where('id_instansi', $instansiId)
                ->where('type_instansi', 'SKPD')
                ->where('flag_del', 0)
                ->exists();
            abort_unless($isActiveSkpd, 403);
        }

        return $instansiId;
    }
}
