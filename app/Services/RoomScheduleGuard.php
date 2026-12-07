<?php

namespace App\Services;

use App\Models\JadwalMatkul;
use Illuminate\Support\Carbon;

/**
 * Mencegah satu kelas/ruang dipakai dua jadwal pada waktu yang tumpang tindih
 * di periode yang sama.
 *
 * Periode dianggap sama jika tahun akademik sama dan paruh semesternya sama
 * (ganjil/genap): semester 3 dan 5 berjalan bersamaan, jadi tetap bisa bentrok.
 */
class RoomScheduleGuard
{
    public function conflictFor(array $data, ?int $ignoreId = null): ?JadwalMatkul
    {
        $start = Carbon::createFromFormat('H:i', substr($data['jam_mulai'], 0, 5))->format('H:i:s');
        $end = Carbon::createFromFormat('H:i', substr($data['jam_selesai'], 0, 5))->format('H:i:s');

        return JadwalMatkul::with('matkul')
            ->where('kelas_id', $data['kelas_id'])
            ->where('tahun_akademik', $data['tahun_akademik'])
            ->whereRaw('MOD(semester, 2) = ?', [((int) $data['semester']) % 2])
            ->where('hari', $data['hari'])
            ->whereTime('jam_mulai', '<', $end)
            ->whereTime('jam_selesai', '>', $start)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->first();
    }

    public function message(JadwalMatkul $clash): string
    {
        return sprintf(
            'Kelas ini sudah dipakai %s pada %s %s–%s.',
            $clash->matkul->name ?? 'mata kuliah lain',
            $clash->hari,
            $clash->jam_mulai->format('H:i'),
            $clash->jam_selesai->format('H:i')
        );
    }
}
