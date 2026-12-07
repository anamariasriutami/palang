<?php

namespace App\Policies;

use App\Models\Kh;
use App\Models\User;

class KhsPolicy
{
    public function view(User $user, Kh $khs): bool
    {
        if ($user->isMahasiswa()) {
            return $user->mahasiswa?->id === $khs->mahasiswa_id;
        }

        if ($user->isDosen()) {
            return $user->dosens()
                ->whereKey($khs->mahasiswa?->doswal_id)
                ->exists();
        }

        return false;
    }

    public function verify(User $user, Kh $khs): bool
    {
        return $user->isDosen()
            && $user->dosens()
                ->whereKey($khs->mahasiswa?->doswal_id)
                ->exists();
    }

    /**
     * Mahasiswa hanya boleh menghapus KHS miliknya yang belum diverifikasi.
     * KHS terverifikasi adalah dasar batas SKS yang sudah disetujui dosen wali.
     */
    public function delete(User $user, Kh $khs): bool
    {
        return $user->isMahasiswa()
            && $user->mahasiswa?->id === $khs->mahasiswa_id
            && $khs->status_verifikasi !== 'valid';
    }
}
