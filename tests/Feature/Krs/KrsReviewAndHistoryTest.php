<?php

namespace Tests\Feature\Krs;

use App\Models\JadwalKuliah;
use App\Models\Kh;
use App\Models\Riwayat;
use App\Services\KrsReview;
use App\Services\ScheduleAllocator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * Pemeriksaan otomatis (pratinjau penempatan kelas) dan riwayat kejadian.
 */
class KrsReviewAndHistoryTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
    }

    private function submitKrs(string $email, array $kodes): void
    {
        $user = $this->user($email);

        foreach ($kodes as $kode) {
            $this->actingAs($user)->post(route('mahasiswa.krs.addTemp'), ['matkul_id' => $this->course($kode)->id]);
        }

        $this->actingAs($user)->post(route('mahasiswa.krs.finalize'))->assertSessionMissing('error');
    }

    public function test_simulation_predicts_clash_without_writing_anything(): void
    {
        $result = app(ScheduleAllocator::class)->simulate(
            $this->andi()->id,
            [$this->course('IF7101')->id, $this->course('IF7102')->id],
            2026,
            7
        );

        $this->assertSame(ScheduleAllocator::OK, $result[$this->course('IF7101')->id]['alasan']);
        $this->assertSame(ScheduleAllocator::BENTROK, $result[$this->course('IF7102')->id]['alasan']);
        $this->assertSame(0, JadwalKuliah::count());
    }

    public function test_simulation_reports_full_class(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7107']);
        $this->actingAs($this->user('dosen@palang.test'))->put(route('dosen.krs.approve', $this->andi()->id));

        $result = app(ScheduleAllocator::class)->simulate($this->bunga()->id, [$this->course('IF7107')->id], 2026, 7);

        $this->assertSame(ScheduleAllocator::PENUH, $result[$this->course('IF7107')->id]['alasan']);
    }

    public function test_simulation_matches_the_real_approval(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7102', 'IF7103']);
        $ids = collect(['IF7101', 'IF7102', 'IF7103'])->map(fn ($k) => $this->course($k)->id)->all();

        $predicted = collect(app(ScheduleAllocator::class)->simulate($this->andi()->id, $ids, 2026, 7))
            ->filter(fn ($p) => $p['alasan'] === ScheduleAllocator::OK)
            ->keys()->sort()->values()->all();

        $this->actingAs($this->user('dosen@palang.test'))->put(route('dosen.krs.approve', $this->andi()->id));

        $actual = JadwalKuliah::with('jadwal_matkul')->get()->pluck('jadwal_matkul.matkul_id')->sort()->values()->all();

        $this->assertSame($predicted, $actual);
    }

    public function test_review_fails_khs_check_for_student_without_valid_khs(): void
    {
        $review = app(KrsReview::class)->run($this->bunga(), collect(), 0);

        $this->assertFalse($review['checks'][0]['ok']);
        $this->assertNull($review['checks'][1]['ok']);
    }

    public function test_dosen_sees_checks_before_approving(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7102']);

        $this->actingAs($this->user('dosen@palang.test'))
            ->get(route('dosen.krs.show', $this->andi()->id))
            ->assertOk()
            ->assertSee('Manajemen Proyek Perangkat Lunak: bentrok dengan kelas lain')
            ->assertSee('KRS-2318001-2026-7');
    }

    public function test_submit_approve_and_reject_are_recorded_in_order(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7102']);
        $dosen = $this->user('dosen@palang.test');

        $this->actingAs($dosen)->put(route('dosen.krs.approve', $this->andi()->id));
        $this->actingAs($dosen)->put(route('dosen.krs.reject', $this->andi()->id), ['catatan' => 'Ganti dengan mata kuliah lain.']);

        $events = Riwayat::where('mahasiswa_id', $this->andi()->id)->orderBy('id')->get();

        $this->assertSame([Riwayat::KRS_DIAJUKAN, Riwayat::KRS_DISETUJUI, Riwayat::KRS_DITOLAK], $events->pluck('kejadian')->all());
        $this->assertSame(['Cloud Computing', 'Manajemen Proyek Perangkat Lunak'], $events[0]->data['matkul']);
        $this->assertSame(['Manajemen Proyek Perangkat Lunak'], $events[1]->data['belum_dapat_kelas']);
        $this->assertSame('Ganti dengan mata kuliah lain.', $events[2]->keterangan);
        $this->assertSame($dosen->id, $events[1]->user_id);
        $this->assertSame(2026, $events[0]->tahun_akademik);
        $this->assertSame(7, $events[0]->semester);
    }

    public function test_student_sees_rejection_note_on_krs_page(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101']);
        $this->actingAs($this->user('dosen@palang.test'))
            ->put(route('dosen.krs.reject', $this->andi()->id), ['catatan' => 'Tambah satu mata kuliah wajib.']);

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->get(route('mahasiswa.krs.index'))
            ->assertOk()
            ->assertSee('Tambah satu mata kuliah wajib.');
    }

    public function test_withdrawal_is_recorded(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101']);
        $krs = \App\Models\Kr::firstOrFail();

        $this->actingAs($this->user('mahasiswa@palang.test'))->delete(route('mahasiswa.krs.destroy', $krs));

        $this->assertDatabaseHas('riwayat', ['mahasiswa_id' => $this->andi()->id, 'kejadian' => Riwayat::KRS_DITARIK]);
    }

    public function test_khs_events_are_filed_under_the_krs_period_they_unlock(): void
    {
        // Citra belum punya KHS semester 6 (TA 2025). Unggah, lalu dosen2 menolak.
        Storage::fake('local');
        $this->actingAs($this->user('mahasiswa3@palang.test'))
            ->post(route('mahasiswa.khs.store'), [
                'ips' => '3.10',
                'khs_file' => UploadedFile::fake()->image('khs.png'),
            ]);

        $kh = Kh::where('mahasiswa_id', $this->citra()->id)->firstOrFail();

        $this->actingAs($this->user('dosen2@palang.test'))
            ->put(route('dosen.khs.reject', $kh), ['alasan_penolakan' => 'Foto buram.']);

        $this->assertSame(
            [Riwayat::KHS_DIUNGGAH, Riwayat::KHS_DITOLAK],
            Riwayat::where('mahasiswa_id', $this->citra()->id)->periode(2026, 7)->orderBy('id')->pluck('kejadian')->all()
        );
    }
}
