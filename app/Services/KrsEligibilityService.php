<?php

namespace App\Services;

use App\Models\Kh;
use App\Models\Mahasiswa;
use Carbon\CarbonInterface;

/**
 * Satu-satunya tempat yang menjawab:
 *   "Apakah mahasiswa ini boleh mengisi KRS, dan berapa batas SKS-nya?"
 *
 * Aturan:
 * 1. Semester 1 tidak membutuhkan KHS -> batas = max_sks_first_semester.
 * 2. Semester >= 2 membutuhkan KHS semester SEBELUMNYA yang sudah
 *    diverifikasi dosen (status_verifikasi = valid).
 * 3. Batas SKS ditentukan IPS pada KHS tersebut (lihat config/akademik.php).
 */
class KrsEligibilityService
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KhsVerificationService $verification
    ) {}

    /**
     * KHS yang menjadi syarat KRS periode berjalan (KHS semester sebelumnya).
     */
    public function requiredKhs(Mahasiswa $mahasiswa, ?CarbonInterface $now = null): ?Kh
    {
        $previous = $this->terms->previousPeriod($mahasiswa, $now);

        if ($previous === null) {
            return null;
        }

        return Kh::where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $previous['tahun_akademik'])
            ->where('semester', $previous['semester'])
            ->latest('id')
            ->first();
    }

    /**
     * @return array{
     *   allowed: bool,
     *   max_sks: int,
     *   first_semester: bool,
     *   khs: ?Kh,
     *   reason: ?string
     * }
     */
    public function check(Mahasiswa $mahasiswa, ?CarbonInterface $now = null): array
    {
        if ($this->terms->previousPeriod($mahasiswa, $now) === null) {
            return [
                'allowed' => true,
                'max_sks' => (int) config('akademik.max_sks_first_semester'),
                'first_semester' => true,
                'khs' => null,
                'reason' => null,
            ];
        }

        $khs = $this->requiredKhs($mahasiswa, $now);

        if (! $this->verification->isValid($khs)) {
            $reason = match ($khs?->status_verifikasi) {
                null => 'Anda belum mengunggah KHS semester sebelumnya.',
                'pending' => 'KHS semester sebelumnya masih menunggu verifikasi dosen wali.',
                'invalid' => 'KHS semester sebelumnya ditolak dosen wali. Silakan unggah ulang.',
                default => 'KHS semester sebelumnya belum valid.',
            };

            return [
                'allowed' => false,
                'max_sks' => 0,
                'first_semester' => false,
                'khs' => $khs,
                'reason' => $reason,
            ];
        }

        return [
            'allowed' => true,
            'max_sks' => $this->maxSksForIps((float) $khs->ips),
            'first_semester' => false,
            'khs' => $khs,
            'reason' => null,
        ];
    }

    public function maxSksForIps(float $ips): int
    {
        return $ips >= (float) config('akademik.ips_threshold')
            ? (int) config('akademik.max_sks_high')
            : (int) config('akademik.max_sks_low');
    }
}
