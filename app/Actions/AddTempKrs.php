<?php

namespace App\Actions;

use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Services\AcademicTermResolver;
use App\Services\KrsEligibilityService;

/**
 * Menambahkan mata kuliah ke daftar KRS sementara (session).
 *
 * Validasi di sini hanya untuk umpan balik cepat ke mahasiswa.
 * Validasi final tetap dilakukan ulang di FinalizeKrs, karena session
 * bukan sumber kebenaran.
 */
class AddTempKrs
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KrsEligibilityService $eligibility
    ) {}

    public function execute(
        Mahasiswa $mahasiswa,
        int $matkulId
    ): void {
        $check = $this->eligibility->check($mahasiswa);

        if (! $check['allowed']) {
            throw new \RuntimeException($check['reason']);
        }

        $period = $this->terms->currentPeriod($mahasiswa);
        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        $temp = array_map('intval', session('temp_krs', []));

        if (in_array($matkulId, $temp, true)) {
            throw new \RuntimeException(
                'Mata kuliah sudah ada dalam daftar.'
            );
        }

        $matkul = Matkul::findOrFail($matkulId);

        if ((int) $matkul->prodi_id !== (int) $mahasiswa->prodi_id) {
            throw new \RuntimeException(
                'Mata kuliah tidak tersedia untuk program studi Anda.'
            );
        }

        $saved = Kr::where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->whereIn('status', ['aktif', 'pending'])
            ->with('matkul')
            ->get();

        if ($saved->contains('matkul_id', $matkulId)) {
            throw new \RuntimeException(
                'Mata kuliah sudah ada di KRS Anda.'
            );
        }

        $savedSks = $saved->sum(
            fn ($item) => $item->matkul->sks
        );

        $tempSks = Matkul::whereIn('id', $temp)->sum('sks');

        $total = $savedSks + $tempSks + $matkul->sks;
        $max = $check['max_sks'];

        if ($total > $max) {
            throw new \RuntimeException(
                "Total SKS melebihi batas. Maksimal {$max} SKS."
            );
        }

        $temp[] = $matkulId;

        session([
            'temp_krs' => $temp,
        ]);
    }
}
