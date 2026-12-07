<?php

namespace App\Actions;

use App\Models\Kr;
use App\Models\Riwayat;
use App\Services\ActivityRecorder;
use App\Services\ScheduleAllocator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApproveKrs
{
    public function __construct(
        private ScheduleAllocator $allocator,
        private ActivityRecorder $recorder
    ) {}

    public function execute(int $mahasiswaId): array
    {
        return DB::transaction(function () use ($mahasiswaId) {
            $period = Kr::where('mahasiswa_id', $mahasiswaId)
                ->where('status', 'pending')
                ->orderByDesc('tahun_akademik')
                ->orderByDesc('semester')
                ->first();

            if (! $period) {
                throw new \RuntimeException(
                    'Tidak ada KRS yang perlu divalidasi.'
                );
            }

            $tahunAkademik = (int) $period->tahun_akademik;
            $semester = (int) $period->semester;

            $krsList = Kr::where('mahasiswa_id', $mahasiswaId)
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester)
                ->where('status', 'pending')
                ->with('matkul')
                ->get();

            $success = 0;
            $failed = [];
            $placed = [];

            foreach ($krsList as $krs) {
                $jadwal = $this->allocator->assign(
                    $mahasiswaId,
                    $krs->matkul_id,
                    $tahunAkademik,
                    $semester
                );

                if ($jadwal) {
                    $placed[] = $krs->matkul->name.' ('.$jadwal->kela->name.', '.$jadwal->hari.' '.$jadwal->jam_mulai->format('H.i').')';

                    $krs->update([
                        'status' => 'aktif',
                    ]);

                    $success++;
                } else {
                    $failed[] = $krs->matkul?->name
                        ?? (string) $krs->matkul_id;

                    Log::warning('Gagal assign jadwal', [
                        'mahasiswa_id' => $mahasiswaId,
                        'matkul_id' => $krs->matkul_id,
                        'tahun_akademik' => $tahunAkademik,
                        'semester' => $semester,
                    ]);
                }
            }

            $this->recorder->record(
                $mahasiswaId,
                Riwayat::KRS_DISETUJUI,
                $tahunAkademik,
                $semester,
                null,
                ['ditempatkan' => $placed, 'belum_dapat_kelas' => $failed]
            );

            return compact('success', 'failed');
        });
    }
}
