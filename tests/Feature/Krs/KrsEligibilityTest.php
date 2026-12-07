<?php

namespace Tests\Feature\Krs;

use App\Models\Kh;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\KrsEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * Aturan: siapa yang boleh mengisi KRS dan berapa batas SKS-nya.
 */
class KrsEligibilityTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    private KrsEligibilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
        $this->service = app(KrsEligibilityService::class);
    }

    public function test_valid_previous_semester_khs_with_high_ips_allows_24_sks(): void
    {
        $result = $this->service->check($this->andi());

        $this->assertTrue($result['allowed']);
        $this->assertSame(24, $result['max_sks']);
    }

    public function test_ips_exactly_on_threshold_gets_high_limit(): void
    {
        Kh::where('mahasiswa_id', $this->andi()->id)->update(['ips' => 3.00]);

        $this->assertSame(24, $this->service->check($this->andi())['max_sks']);
    }

    public function test_ips_below_threshold_gets_low_limit(): void
    {
        Kh::where('mahasiswa_id', $this->andi()->id)->update(['ips' => 2.99]);

        $this->assertSame(20, $this->service->check($this->andi())['max_sks']);
    }

    public function test_pending_khs_is_not_allowed(): void
    {
        $result = $this->service->check($this->bunga());

        $this->assertFalse($result['allowed']);
        $this->assertStringContainsString('menunggu verifikasi', $result['reason']);
    }

    public function test_missing_khs_is_not_allowed(): void
    {
        $result = $this->service->check($this->citra());

        $this->assertFalse($result['allowed']);
        $this->assertStringContainsString('belum mengunggah', $result['reason']);
    }

    public function test_khs_from_the_wrong_period_does_not_count(): void
    {
        // KHS valid tetapi untuk semester BERJALAN (7), bukan semester sebelumnya (6).
        Kh::create([
            'mahasiswa_id' => $this->citra()->id,
            'ips' => 3.9,
            'tahun_akademik' => 2026,
            'semester' => 7,
            'status_verifikasi' => 'valid',
        ]);

        $this->assertFalse($this->service->check($this->citra())['allowed']);
    }

    public function test_first_semester_student_can_fill_krs_without_khs(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $baru = Mahasiswa::factory()->create([
            'user_id' => $user->id,
            'prodi_id' => $this->andi()->prodi_id,
            'tahun_akademik' => 2026, // masuk Agustus 2026 -> semester 1
        ]);

        $result = $this->service->check($baru);

        $this->assertTrue($result['allowed']);
        $this->assertTrue($result['first_semester']);
        $this->assertSame(20, $result['max_sks']);
    }

    public function test_limits_come_from_config(): void
    {
        config(['akademik.max_sks_high' => 22]);

        $this->assertSame(22, $this->service->check($this->andi())['max_sks']);
    }
}
