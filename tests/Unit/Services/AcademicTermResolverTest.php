<?php

namespace Tests\Unit\Services;

use App\Models\Mahasiswa;
use App\Services\AcademicTermResolver;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AcademicTermResolverTest extends TestCase
{
    public function test_july_starts_odd_semester(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2023']);
        $this->assertSame(7, (new AcademicTermResolver)->currentSemester($m, Carbon::parse('2026-07-01')));
    }

    public function test_june_is_even_semester(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2023']);
        $this->assertSame(6, (new AcademicTermResolver)->currentSemester($m, Carbon::parse('2026-06-30')));
    }

    public function test_semester_never_below_one(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2030']);
        $this->assertSame(1, (new AcademicTermResolver)->currentSemester($m, Carbon::parse('2026-06-30')));
    }

    public function test_previous_period_of_odd_semester_is_even_semester_of_last_academic_year(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2023']);
        $this->assertSame(['tahun_akademik' => 2025, 'semester' => 6], (new AcademicTermResolver)->previousPeriod($m, Carbon::parse('2026-08-15')));
    }

    public function test_previous_period_of_even_semester_is_odd_semester_of_same_academic_year(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2023']);
        $this->assertSame(['tahun_akademik' => 2025, 'semester' => 5], (new AcademicTermResolver)->previousPeriod($m, Carbon::parse('2026-02-10')));
    }

    public function test_first_semester_has_no_previous_period(): void
    {
        $m = new Mahasiswa(['tahun_akademik' => '2026']);
        $this->assertNull((new AcademicTermResolver)->previousPeriod($m, Carbon::parse('2026-08-15')));
    }
}
