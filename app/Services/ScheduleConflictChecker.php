<?php

namespace App\Services;

class ScheduleConflictChecker
{
    public function between($jadwal1, $jadwal2): bool
    {
        if ($jadwal1->hari !== $jadwal2->hari) {
            return false;
        }

        return $jadwal2->jam_mulai < $jadwal1->jam_selesai && $jadwal2->jam_selesai > $jadwal1->jam_mulai;
    }
}
