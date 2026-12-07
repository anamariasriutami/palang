<?php

namespace Tests\Unit\Services;

use App\Services\KhsVerificationService;
use Tests\TestCase;

class KhsVerificationServiceTest extends TestCase
{
    private KhsVerificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new KhsVerificationService;
    }

    public function test_new_khs_always_starts_as_pending(): void
    {
        $this->assertSame('pending', $this->service->initialStatus());
    }

    public function test_valid_status_is_source_of_truth(): void
    {
        $this->assertTrue($this->service->isValid((object) ['status_verifikasi' => 'valid']));
        $this->assertFalse($this->service->isValid((object) ['status_verifikasi' => 'pending']));
        $this->assertFalse($this->service->isValid((object) ['status_verifikasi' => 'invalid']));
        $this->assertFalse($this->service->isValid(null));
    }

    public function test_ocr_match_uses_tolerance(): void
    {
        $this->assertTrue($this->service->ocrMatches(3.45, 3.45));
        $this->assertTrue($this->service->ocrMatches(3.45, 3.46));
        $this->assertFalse($this->service->ocrMatches(3.45, 3.47));
        $this->assertNull($this->service->ocrMatches(3.45, null));
    }

    public function test_extracts_ips_after_label_not_first_number(): void
    {
        $text = "Algoritma 3 A 4.00\nBasis Data 3 B 3.00\nIP Semester : 3.45\nIPK : 3.30";

        $this->assertSame(3.45, $this->service->extractIps($text));
    }

    public function test_extracts_ips_with_comma_decimal(): void
    {
        $this->assertSame(3.75, $this->service->extractIps('IPS = 3,75'));
    }

    public function test_does_not_confuse_ipk_with_ips(): void
    {
        // Tanpa label IPS, IPK tidak dianggap label -> fallback angka pertama.
        $this->assertSame(3.30, $this->service->extractIps('IPK : 3.30'));
        $this->assertSame(2.90, $this->service->extractIps("IPK : 3.30\nIPS : 2.90"));
    }

    public function test_returns_null_when_no_ips_found(): void
    {
        $this->assertNull($this->service->extractIps('NIM 2318001 tanpa nilai'));
    }
}
