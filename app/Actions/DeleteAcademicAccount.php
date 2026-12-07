<?php

namespace App\Actions;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus akun mahasiswa/dosen beserta user login-nya secara aman.
 *
 * - Profil dihapus lebih dulu, baru user (foreign key `user_id` bersifat RESTRICT).
 * - Data akademik yang sudah tercatat (KRS, KHS, jadwal, mahasiswa bimbingan,
 *   mata kuliah) TIDAK ikut terhapus: penghapusan ditolak dengan pesan jelas.
 *   Untuk akun yang sudah punya riwayat, gunakan status user "nonaktif".
 */
class DeleteAcademicAccount
{
    public function mahasiswa(Mahasiswa $mahasiswa): void
    {
        if (
            $mahasiswa->krs()->exists()
            || $mahasiswa->khs()->exists()
            || $mahasiswa->jadwal_kuliahs()->exists()
        ) {
            throw new \RuntimeException(
                'Mahasiswa tidak dapat dihapus karena sudah memiliki data KRS/KHS/jadwal. Nonaktifkan akunnya saja.'
            );
        }

        DB::transaction(function () use ($mahasiswa) {
            $user = $mahasiswa->user;
            $mahasiswa->delete();
            $user?->delete();
        });
    }

    public function dosen(Dosen $dosen): void
    {
        if ($dosen->mahasiswas()->exists() || $dosen->matkuls()->exists()) {
            throw new \RuntimeException(
                'Dosen tidak dapat dihapus karena masih menjadi dosen wali atau pengampu mata kuliah.'
            );
        }

        DB::transaction(function () use ($dosen) {
            $user = $dosen->user;
            $dosen->delete();
            $user?->delete();
        });
    }
}
