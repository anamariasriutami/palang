<?php

namespace App\Actions;

use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Models\Riwayat;
use App\Services\AcademicTermResolver;
use App\Services\ActivityRecorder;
use App\Services\KrsEligibilityService;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan KRS sementara (session) ke database dengan status "pending".
 *
 * Semua aturan divalidasi ULANG di sini dan seluruh insert dibungkus
 * transaction: jika satu mata kuliah gagal, tidak ada yang tersimpan
 * (tidak ada KRS setengah jadi).
 */
class FinalizeKrs
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KrsEligibilityService $eligibility,
        private ActivityRecorder $recorder
    ) {}

    public function execute(Mahasiswa $mahasiswa, array $matkulIds): void
    {
        DB::transaction(function () use ($mahasiswa, $matkulIds) {
            $ids = array_values(array_unique(array_map('intval', $matkulIds)));

            if (! $ids) {
                throw new \RuntimeException('Tidak ada mata kuliah untuk difinalisasi.');
            }

            $check = $this->eligibility->check($mahasiswa);

            if (! $check['allowed']) {
                throw new \RuntimeException($check['reason']);
            }

            $period = $this->terms->currentPeriod($mahasiswa);
            $tahunAkademik = $period['tahun_akademik'];
            $semester = $period['semester'];

            $matkuls = Matkul::whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            if ($matkuls->count() !== count($ids)) {
                throw new \RuntimeException('Mata kuliah tidak ditemukan.');
            }

            foreach ($matkuls as $m) {
                if ((int) $m->prodi_id !== (int) $mahasiswa->prodi_id) {
                    throw new \RuntimeException(
                        'Mata kuliah tidak tersedia untuk program studi Anda.'
                    );
                }
            }

            $max = $check['max_sks'];

            $existing = Kr::where('mahasiswa_id', $mahasiswa->id)
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester)
                ->whereIn('status', ['aktif', 'pending'])
                ->with('matkul')
                ->lockForUpdate()
                ->get();

            $existingIds = $existing->pluck('matkul_id')->map(fn ($id) => (int) $id)->all();

            $currentSks = $existing->sum(
                fn ($k) => $k->matkul->sks
            );

            $newSks = $matkuls
                ->reject(
                    fn ($m) => in_array(
                        (int) $m->id,
                        $existingIds,
                        true
                    )
                )
                ->sum('sks');

            if ($currentSks + $newSks > $max) {
                throw new \RuntimeException(
                    "Total SKS melebihi batas {$max} SKS."
                );
            }

            foreach ($ids as $id) {
                $row = Kr::where('mahasiswa_id', $mahasiswa->id)
                    ->where('matkul_id', $id)
                    ->where('tahun_akademik', $tahunAkademik)
                    ->where('semester', $semester)
                    ->first();

                if ($row && in_array(
                    $row->status,
                    ['aktif', 'pending'],
                    true
                )) {
                    continue;
                }

                if ($row) {
                    // Mata kuliah yang sebelumnya ditolak diajukan ulang.
                    $row->update([
                        'status' => 'pending',
                    ]);
                } else {
                    Kr::create([
                        'mahasiswa_id' => $mahasiswa->id,
                        'matkul_id' => $id,
                        'tahun_akademik' => $tahunAkademik,
                        'semester' => $semester,
                        'status' => 'pending',
                    ]);
                }
            }

            $this->recorder->record(
                $mahasiswa->id,
                Riwayat::KRS_DIAJUKAN,
                $tahunAkademik,
                $semester,
                null,
                [
                    'matkul' => $matkuls->pluck('name')->values()->all(),
                    'sks' => (int) $matkuls->sum('sks'),
                ]
            );
        });
    }
}
