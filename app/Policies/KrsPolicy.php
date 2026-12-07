<?php

namespace App\Policies;

use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Models\User;

class KrsPolicy
{
    public function viewStudentKrs(
        User $user,
        Mahasiswa $mahasiswa
    ): bool {
        return $user->isDosen()
            && $user->dosens()
                ->whereKey($mahasiswa->doswal_id)
                ->exists();
    }

    public function delete(User $user, Kr $krs): bool
    {
        return $user->isMahasiswa()
            && $krs->mahasiswa_id === $user->mahasiswa?->id
            && $krs->status === 'pending';
    }
}
