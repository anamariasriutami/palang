<?php

namespace Tests\Feature\Khs;

use App\Models\Kh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * Unggah KHS oleh mahasiswa dan verifikasi oleh dosen wali.
 */
class KhsWorkflowTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
        Storage::fake('local');
    }

    private function upload(string $email, float $ips = 3.45): \Illuminate\Testing\TestResponse
    {
        $file = new UploadedFile(base_path('tests/fixtures/khs-sample.png'), 'khs.png', 'image/png', null, true);

        return $this->actingAs($this->user($email))
            ->post(route('mahasiswa.khs.store'), ['ips' => $ips, 'khs_file' => $file]);
    }

    public function test_uploaded_khs_is_saved_for_previous_semester_as_pending(): void
    {
        $this->upload('mahasiswa3@palang.test')->assertRedirect(route('mahasiswa.krs.index'));

        $khs = Kh::where('mahasiswa_id', $this->citra()->id)->firstOrFail();

        $this->assertSame(6, (int) $khs->semester);
        $this->assertSame(2025, (int) $khs->tahun_akademik);
        $this->assertSame('pending', $khs->status_verifikasi);
        Storage::disk('local')->assertExists($khs->khs_file);
    }

    public function test_ocr_reads_ips_from_khs_image(): void
    {
        if (! $this->tesseractAvailable()) {
            $this->markTestSkipped('Binary tesseract tidak terpasang.');
        }

        $this->upload('mahasiswa3@palang.test');

        $this->assertEquals(3.45, (float) Kh::where('mahasiswa_id', $this->citra()->id)->value('ips_ocr'));
    }

    public function test_cannot_reupload_while_khs_is_pending(): void
    {
        $this->upload('mahasiswa2@palang.test')->assertSessionHas('warning');

        $this->assertSame(1, Kh::where('mahasiswa_id', $this->bunga()->id)->count());
    }

    public function test_upload_rejects_non_image_and_invalid_ips(): void
    {
        $this->actingAs($this->user('mahasiswa3@palang.test'))
            ->post(route('mahasiswa.khs.store'), [
                'ips' => 4.5,
                'khs_file' => UploadedFile::fake()->create('malware.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors(['ips', 'khs_file']);

        $this->assertSame(0, Kh::where('mahasiswa_id', $this->citra()->id)->count());
    }

    public function test_dosen_wali_can_verify_pending_khs_only_once(): void
    {
        $khs = Kh::where('mahasiswa_id', $this->bunga()->id)->firstOrFail();
        $dosen = $this->user('dosen@palang.test');

        $this->actingAs($dosen)->put(route('dosen.khs.verify', $khs))->assertSessionHas('success');
        $this->assertSame('valid', $khs->fresh()->status_verifikasi);

        // KHS yang sudah diproses tidak bisa diubah lagi lewat tombol tolak.
        $this->actingAs($dosen)
            ->put(route('dosen.khs.reject', $khs), ['alasan_penolakan' => 'coba ubah'])
            ->assertSessionHas('error');
        $this->assertSame('valid', $khs->fresh()->status_verifikasi);
    }

    public function test_reject_requires_reason_and_allows_reupload(): void
    {
        $khs = Kh::where('mahasiswa_id', $this->bunga()->id)->firstOrFail();
        $dosen = $this->user('dosen@palang.test');

        $this->actingAs($dosen)->put(route('dosen.khs.reject', $khs), [])->assertSessionHasErrors('alasan_penolakan');

        $this->actingAs($dosen)
            ->put(route('dosen.khs.reject', $khs), ['alasan_penolakan' => 'Foto buram'])
            ->assertSessionHas('success');

        $this->assertSame('invalid', $khs->fresh()->status_verifikasi);

        // Setelah ditolak, mahasiswa boleh unggah ulang (record diperbarui, bukan diduplikasi).
        $this->upload('mahasiswa2@palang.test', 2.80)->assertRedirect(route('mahasiswa.krs.index'));
        $this->assertSame(1, Kh::where('mahasiswa_id', $this->bunga()->id)->count());
        $this->assertSame('pending', $khs->fresh()->status_verifikasi);
    }

    public function test_other_dosen_cannot_view_or_verify_khs(): void
    {
        $khs = Kh::where('mahasiswa_id', $this->bunga()->id)->firstOrFail();
        $bukanWali = $this->user('dosen2@palang.test');

        $this->actingAs($bukanWali)->get(route('dosen.khs.show', $khs))->assertForbidden();
        $this->actingAs($bukanWali)->get(route('dosen.khs.file', $khs))->assertForbidden();
        $this->actingAs($bukanWali)->put(route('dosen.khs.verify', $khs))->assertForbidden();

        $this->assertSame('pending', $khs->fresh()->status_verifikasi);
    }

    public function test_student_cannot_access_or_delete_another_students_khs(): void
    {
        $khsBunga = Kh::where('mahasiswa_id', $this->bunga()->id)->firstOrFail();
        $andi = $this->user('mahasiswa@palang.test');

        $this->actingAs($andi)->get(route('mahasiswa.khs.file', $khsBunga))->assertForbidden();
        $this->actingAs($andi)->delete(route('mahasiswa.khs.destroy', $khsBunga))->assertForbidden();

        $this->assertDatabaseHas('khs', ['id' => $khsBunga->id]);
    }

    public function test_student_cannot_delete_a_verified_khs(): void
    {
        $khsAndi = Kh::where('mahasiswa_id', $this->andi()->id)->firstOrFail(); // valid

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->delete(route('mahasiswa.khs.destroy', $khsAndi))
            ->assertForbidden();

        $this->assertDatabaseHas('khs', ['id' => $khsAndi->id]);
    }

    public function test_khs_files_are_not_publicly_accessible(): void
    {
        $this->upload('mahasiswa3@palang.test');
        $path = Kh::where('mahasiswa_id', $this->citra()->id)->value('khs_file');

        // Disimpan di disk "local" (storage/app), bukan "public".
        Storage::disk('local')->assertExists($path);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    private function tesseractAvailable(): bool
    {
        return trim((string) shell_exec('command -v tesseract 2>/dev/null')) !== '';
    }
}
