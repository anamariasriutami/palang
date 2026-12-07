<?php

namespace App\Services;

use App\Models\Mahasiswa;
use Carbon\CarbonInterface;

/**
 * Menentukan periode akademik berdasarkan tanggal.
 *
 * Konvensi:
 * - Semester ganjil dimulai Juli, semester genap dimulai Januari.
 * - `tahun_akademik` = tahun awal tahun akademik (2026 untuk 2026/2027).
 * - `semester` = semester ke-berapa mahasiswa (1, 2, 3, ...), dihitung dari
 *   tahun masuk (`mahasiswas.tahun_akademik`).
 */
class AcademicTermResolver
{
    public function currentSemester(Mahasiswa $mahasiswa, ?CarbonInterface $now = null): int
    {
        $admissionYear = (int) substr((string) $mahasiswa->tahun_akademik, 0, 4);
        $currentDate = $now ?? now();

        $yearDifference = $currentDate->year - $admissionYear;

        return max(
            1,
            $yearDifference * 2 + ($currentDate->month >= 7 ? 1 : 0)
        );
    }

    /**
     * Periode yang sedang berjalan: dipakai untuk KRS dan jadwal kuliah.
     *
     * @return array{tahun_akademik:int, semester:int}
     */
    public function currentPeriod(
        Mahasiswa $mahasiswa,
        ?CarbonInterface $now = null
    ): array {
        $currentDate = $now ?? now();

        return [
            'tahun_akademik' => $this->academicYear($currentDate),
            'semester' => $this->currentSemester($mahasiswa, $currentDate),
        ];
    }

    /**
     * Periode sebelumnya: KHS dari periode inilah yang menentukan batas SKS
     * KRS periode berjalan. Mengembalikan null untuk mahasiswa semester 1
     * (belum punya KHS).
     *
     * @return array{tahun_akademik:int, semester:int}|null
     */
    public function previousPeriod(
        Mahasiswa $mahasiswa,
        ?CarbonInterface $now = null
    ): ?array {
        $currentDate = $now ?? now();
        $semester = $this->currentSemester($mahasiswa, $currentDate);

        if ($semester <= 1) {
            return null;
        }

        $year = $this->academicYear($currentDate);

        return [
            // Semester ganjil (Juli–Des) -> sebelumnya genap di tahun akademik lalu.
            // Semester genap (Jan–Jun)  -> sebelumnya ganjil di tahun akademik yang sama.
            'tahun_akademik' => $currentDate->month >= 7 ? $year - 1 : $year,
            'semester' => $semester - 1,
        ];
    }

    /** Tahun akademik berjalan (2026 = 2026/2027), tidak tergantung angkatan. */
    public function currentAcademicYear(?CarbonInterface $now = null): int
    {
        return $this->academicYear($now ?? now());
    }

    /** true = semester ganjil (Juli–Desember). */
    public function isOddTerm(?CarbonInterface $now = null): bool
    {
        return ($now ?? now())->month >= 7;
    }

    private function academicYear(CarbonInterface $date): int
    {
        return $date->month >= 7 ? $date->year : $date->year - 1;
    }
}
