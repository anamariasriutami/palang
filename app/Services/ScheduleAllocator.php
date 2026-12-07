<?php

namespace App\Services;

use App\Models\JadwalKuliah;
use App\Models\JadwalMatkul;
use Illuminate\Support\Collection;

/**
 * Menempatkan mahasiswa ke kelas (jadwal_matkul) untuk satu mata kuliah.
 *
 * Aturan pemilihan kelas, berurutan dari id terkecil:
 *   1. kelas belum penuh, dan
 *   2. jamnya tidak bentrok dengan kelas lain milik mahasiswa di periode itu.
 *
 * assign()   menulis ke database (dipanggil saat dosen menyetujui KRS).
 * simulate() menjalankan aturan yang sama TANPA menulis, untuk pratinjau
 *            "apa yang akan terjadi jika KRS ini disetujui".
 */
class ScheduleAllocator
{
    public const OK = 'ok';

    public const TANPA_JADWAL = 'tanpa_jadwal';

    public const PENUH = 'penuh';

    public const BENTROK = 'bentrok';

    public function __construct(
        private ScheduleConflictChecker $conflictChecker
    ) {}

    /**
     * @return JadwalMatkul|null kelas yang ditempati, atau null jika tidak ada yang cocok
     */
    public function assign(
        int $mahasiswaId,
        int $matkulId,
        int $tahunAkademik,
        int $semester
    ): ?JadwalMatkul {
        $existing = $this->existingSchedule($mahasiswaId, $tahunAkademik, $semester);

        $candidates = JadwalMatkul::where('matkul_id', $matkulId)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->pluck('id');

        foreach ($candidates as $id) {
            /*
             * ApproveKrs sudah menjalankan proses ini di dalam
             * DB::transaction(). Lock row jadwal sebelum membaca
             * jumlah peserta agar pengecekan kapasitas tidak
             * mengalami race condition.
             */
            $jadwal = JadwalMatkul::whereKey($id)
                ->with(['kela', 'matkul'])
                ->withCount('jadwal_kuliahs')
                ->lockForUpdate()
                ->first();

            if (! $jadwal || $this->reasonFor($jadwal, $jadwal->jadwal_kuliahs_count, $existing) !== self::OK) {
                continue;
            }

            JadwalKuliah::create([
                'jadwal_matkul_id' => $jadwal->id,
                'mahasiswa_id' => $mahasiswaId,
            ]);

            return $jadwal;
        }

        return null;
    }

    /**
     * Pratinjau penempatan untuk beberapa mata kuliah sekaligus, dalam urutan
     * yang sama dengan ApproveKrs. Tidak mengunci dan tidak menulis apa pun.
     *
     * @param  int[]  $matkulIds
     * @return array<int, array{jadwal: ?JadwalMatkul, alasan: string}> indeks = matkul_id
     */
    public function simulate(int $mahasiswaId, array $matkulIds, int $tahunAkademik, int $semester): array
    {
        $existing = $this->existingSchedule($mahasiswaId, $tahunAkademik, $semester);

        $candidates = JadwalMatkul::with(['kela', 'matkul'])
            ->withCount('jadwal_kuliahs')
            ->whereIn('matkul_id', $matkulIds)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get()
            ->groupBy('matkul_id');

        $result = [];

        foreach ($matkulIds as $matkulId) {
            $options = $candidates->get($matkulId, collect());
            $outcome = ['jadwal' => null, 'alasan' => self::TANPA_JADWAL];

            foreach ($options as $jadwal) {
                $reason = $this->reasonFor($jadwal, $jadwal->jadwal_kuliahs_count, $existing);

                if ($reason === self::OK) {
                    $outcome = ['jadwal' => $jadwal, 'alasan' => self::OK];
                    $existing->push($jadwal);
                    break;
                }

                // Laporkan alasan yang paling "dekat": bentrok lebih berguna daripada penuh.
                if ($outcome['alasan'] !== self::BENTROK) {
                    $outcome['alasan'] = $reason;
                }
            }

            $result[$matkulId] = $outcome;
        }

        return $result;
    }

    /** Kelas yang sudah dimiliki mahasiswa pada periode itu. */
    private function existingSchedule(int $mahasiswaId, int $tahunAkademik, int $semester): Collection
    {
        return JadwalKuliah::where('mahasiswa_id', $mahasiswaId)
            ->whereHas('jadwal_matkul', fn ($q) => $q
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester))
            ->with('jadwal_matkul')
            ->get()
            ->pluck('jadwal_matkul')
            ->values();
    }

    private function reasonFor(JadwalMatkul $jadwal, int $taken, Collection $existing): string
    {
        if ($taken >= (int) $jadwal->kela->kapasitas) {
            return self::PENUH;
        }

        $clash = $existing->contains(fn ($other) => $this->conflictChecker->between($other, $jadwal));

        return $clash ? self::BENTROK : self::OK;
    }
}
