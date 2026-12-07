<?php

namespace App\Actions;

use App\Models\Kr;
use App\Models\Riwayat;
use App\Services\ActivityRecorder;
use Illuminate\Support\Facades\DB;

class RejectKrs
{
    public function __construct(
        private ActivityRecorder $recorder
    ) {}

    /**
     * @param  string|null  $catatan  alasan dari dosen wali, ditampilkan ke mahasiswa
     */
    public function execute(int $mahasiswaId, ?string $catatan = null): int
    {
        return DB::transaction(function () use ($mahasiswaId, $catatan) {
            $period = Kr::where('mahasiswa_id', $mahasiswaId)
                ->where('status', 'pending')
                ->orderByDesc('tahun_akademik')
                ->orderByDesc('semester')
                ->first();

            if (! $period) {
                throw new \RuntimeException(
                    'Tidak ada KRS pending yang dapat ditolak.'
                );
            }

            $updated = Kr::where('mahasiswa_id', $mahasiswaId)
                ->where('tahun_akademik', $period->tahun_akademik)
                ->where('semester', $period->semester)
                ->where('status', 'pending')
                ->update([
                    'status' => 'ditolak',
                ]);

            if ($updated === 0) {
                throw new \RuntimeException(
                    'Tidak ada KRS pending yang dapat ditolak.'
                );
            }

            $this->recorder->record(
                $mahasiswaId,
                Riwayat::KRS_DITOLAK,
                (int) $period->tahun_akademik,
                (int) $period->semester,
                $catatan ?: null,
                ['jumlah' => $updated]
            );

            return $updated;
        });
    }
}
