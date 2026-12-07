<?php

namespace App\Services;

use App\Models\Riwayat;
use Illuminate\Support\Facades\Auth;

/**
 * Mencatat kejadian KRS/KHS ke tabel riwayat.
 * Dipanggil di dalam transaction yang sama dengan perubahan datanya,
 * jadi riwayat tidak pernah mencatat sesuatu yang batal.
 */
class ActivityRecorder
{
    public function record(
        int $mahasiswaId,
        string $kejadian,
        ?int $tahunAkademik = null,
        ?int $semester = null,
        ?string $keterangan = null,
        array $data = []
    ): Riwayat {
        return Riwayat::create([
            'mahasiswa_id' => $mahasiswaId,
            'user_id' => Auth::id(),
            'kejadian' => $kejadian,
            'tahun_akademik' => $tahunAkademik,
            'semester' => $semester,
            'keterangan' => $keterangan,
            'data' => $data ?: null,
        ]);
    }
}
