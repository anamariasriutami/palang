<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Matkul;
use Illuminate\Support\Collection;

/**
 * Pemeriksaan otomatis sebuah rencana studi, seperti "checks" pada pull request.
 *
 * Dipakai di dua tempat:
 * - mahasiswa: sebelum KRS dikirim (draf),
 * - dosen wali: sebelum menekan "Setujui" (pratinjau penempatan kelas).
 *
 * Tidak ada yang ditulis ke database.
 */
class KrsReview
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KrsEligibilityService $eligibility,
        private ScheduleAllocator $allocator
    ) {}

    /**
     * @param  Collection<int, Matkul>  $toPlace  mata kuliah yang belum punya kelas (draf atau menunggu)
     * @param  int  $totalSks  total SKS rencana (aktif + menunggu + draf)
     * @return array{
     *   checks: array<int, array{key: string, ok: ?bool, title: string, detail: string}>,
     *   placement: array<int, array{jadwal: ?\App\Models\JadwalMatkul, alasan: string}>,
     *   passed: int,
     *   failed: int,
     *   max_sks: int
     * }
     */
    public function run(Mahasiswa $mahasiswa, Collection $toPlace, int $totalSks): array
    {
        $eligibility = $this->eligibility->check($mahasiswa);
        $period = $this->terms->currentPeriod($mahasiswa);
        $max = $eligibility['max_sks'];

        $checks = [];

        $checks[] = [
            'key' => 'khs',
            'ok' => $eligibility['allowed'],
            'title' => $eligibility['first_semester'] ? 'Semester pertama, KHS tidak diperlukan' : 'KHS semester lalu terverifikasi',
            'detail' => $eligibility['allowed']
                ? ($eligibility['first_semester']
                    ? "Batas semester pertama {$max} SKS."
                    : 'IPS '.number_format((float) $eligibility['khs']->ips, 2).", batas {$max} SKS.")
                : (string) $eligibility['reason'],
        ];

        $checks[] = [
            'key' => 'sks',
            'ok' => $eligibility['allowed'] && $totalSks > 0 ? $totalSks <= $max : null,
            'title' => 'Total SKS dalam batas',
            'detail' => $eligibility['allowed']
                ? ($totalSks === 0 ? 'Belum ada mata kuliah.' : "{$totalSks} dari {$max} SKS.")
                : 'Menunggu syarat KHS.',
        ];

        $placement = $toPlace->isEmpty()
            ? []
            : $this->allocator->simulate(
                $mahasiswa->id,
                $toPlace->pluck('id')->map(fn ($id) => (int) $id)->all(),
                $period['tahun_akademik'],
                $period['semester']
            );

        $problems = collect($placement)
            ->reject(fn ($p) => $p['alasan'] === ScheduleAllocator::OK)
            ->map(fn ($p, $matkulId) => $toPlace->firstWhere('id', $matkulId)?->name.': '.self::reasonLabel($p['alasan']));

        $checks[] = [
            'key' => 'kelas',
            'ok' => $toPlace->isEmpty() ? null : $problems->isEmpty(),
            'title' => 'Setiap mata kuliah mendapat kelas',
            'detail' => match (true) {
                $toPlace->isEmpty() => 'Tidak ada mata kuliah yang menunggu kelas.',
                $problems->isEmpty() => 'Perkiraan saat ini: semua mendapat kelas yang belum penuh dan tidak bentrok.',
                default => $problems->implode('; ').'.',
            },
        ];

        return [
            'checks' => $checks,
            'placement' => $placement,
            'passed' => collect($checks)->filter(fn ($c) => $c['ok'] === true)->count(),
            'failed' => collect($checks)->filter(fn ($c) => $c['ok'] === false)->count(),
            'max_sks' => $max,
        ];
    }

    public static function reasonLabel(string $alasan): string
    {
        return match ($alasan) {
            ScheduleAllocator::OK => 'dapat kelas',
            ScheduleAllocator::PENUH => 'semua kelas penuh',
            ScheduleAllocator::BENTROK => 'bentrok dengan kelas lain',
            default => 'belum ada jadwal kelas',
        };
    }
}
