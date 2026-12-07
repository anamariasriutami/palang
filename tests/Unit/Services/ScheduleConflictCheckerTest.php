<?php

namespace Tests\Unit\Services;

use App\Services\ScheduleConflictChecker;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    private function schedule(string $day, string $start, string $end): object
    {
        return (object) ['hari' => $day, 'jam_mulai' => Carbon::parse($start), 'jam_selesai' => Carbon::parse($end)];
    }

    public function test_different_days_do_not_conflict(): void
    {
        $c = new ScheduleConflictChecker;
        $this->assertFalse($c->between($this->schedule('Senin', '08:00', '10:00'), $this->schedule('Selasa', '08:00', '10:00')));
    }

    public function test_overlapping_times_conflict(): void
    {
        $c = new ScheduleConflictChecker;
        $this->assertTrue($c->between($this->schedule('Senin', '08:00', '10:00'), $this->schedule('Senin', '09:00', '11:00')));
    }

    public function test_back_to_back_times_do_not_conflict(): void
    {
        $c = new ScheduleConflictChecker;
        $this->assertFalse($c->between($this->schedule('Senin', '08:00', '10:00'), $this->schedule('Senin', '10:00', '12:00')));
    }
}
