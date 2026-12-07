<?php

namespace Tests\Feature\Krs;

use App\Models\JadwalKuliah;
use App\Models\Kh;
use App\Models\Kr;
use App\Models\Matkul;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * Alur lengkap KRS lewat HTTP:
 * mahasiswa pilih MK -> finalisasi -> dosen wali validasi/tolak -> jadwal otomatis.
 */
class KrsWorkflowTest extends TestCase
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
            $this->actingAs($user)
                ->post(route('mahasiswa.krs.addTemp'), ['matkul_id' => $this->course($kode)->id])
                ->assertSessionHasNoErrors()
                ->assertSessionMissing('error');
        }

        $this->actingAs($user)->post(route('mahasiswa.krs.finalize'))->assertSessionMissing('error');
    }

    public function test_student_can_submit_krs_and_it_becomes_pending(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7103']);

        $this->assertSame(2, Kr::where('mahasiswa_id', $this->andi()->id)->where('status', 'pending')->count());
        $this->assertDatabaseHas('krs', [
            'mahasiswa_id' => $this->andi()->id,
            'tahun_akademik' => 2026,
            'semester' => 7,
        ]);
    }

    public function test_student_without_valid_khs_cannot_add_courses(): void
    {
        $this->actingAs($this->user('mahasiswa2@palang.test'))
            ->post(route('mahasiswa.krs.addTemp'), ['matkul_id' => $this->course('IF7101')->id])
            ->assertSessionHas('error');

        $this->assertNull(session('temp_krs'));
    }

    public function test_sks_limit_is_enforced_when_adding(): void
    {
        // Batas Andi = 24. Semua MK demo = 23 SKS, tambah MK 3 SKS -> 26.
        $extra = Matkul::create([
            'prodi_id' => $this->andi()->prodi_id, 'dosen_id' => $this->andi()->doswal_id,
            'kode_mk' => 'IF7199', 'name' => 'MK Tambahan', 'sks' => 3, 'semester' => 7,
        ]);

        $user = $this->user('mahasiswa@palang.test');
        foreach (Matkul::where('id', '!=', $extra->id)->get() as $mk) {
            $this->actingAs($user)->post(route('mahasiswa.krs.addTemp'), ['matkul_id' => $mk->id]);
        }

        $this->actingAs($user)
            ->post(route('mahasiswa.krs.addTemp'), ['matkul_id' => $extra->id])
            ->assertSessionHas('error', 'Total SKS melebihi batas. Maksimal 24 SKS.');
    }

    public function test_finalize_revalidates_and_saves_nothing_when_a_rule_fails(): void
    {
        // Simulasi session dimanipulasi: berisi MK dari prodi lain.
        $prodiLain = Prodi::where('name', 'Sistem Informasi')->firstOrFail();
        $mkLain = Matkul::create([
            'prodi_id' => $prodiLain->id, 'dosen_id' => $this->andi()->doswal_id,
            'kode_mk' => 'SI7001', 'name' => 'MK Prodi Lain', 'sks' => 3, 'semester' => 7,
        ]);

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->withSession(['temp_krs' => [$this->course('IF7101')->id, $mkLain->id]])
            ->post(route('mahasiswa.krs.finalize'))
            ->assertSessionHas('error');

        // Transaction: MK yang valid pun tidak ikut tersimpan.
        $this->assertSame(0, Kr::count());
    }

    public function test_finalize_rejects_sks_over_limit_even_if_session_was_tampered(): void
    {
        Kh::where('mahasiswa_id', $this->andi()->id)->update(['ips' => 2.5]); // batas 20

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->withSession(['temp_krs' => Matkul::pluck('id')->all()]) // 23 SKS
            ->post(route('mahasiswa.krs.finalize'))
            ->assertSessionHas('error', 'Total SKS melebihi batas 20 SKS.');

        $this->assertSame(0, Kr::count());
    }

    public function test_dosen_approval_assigns_schedule(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7103']);

        $this->actingAs($this->user('dosen@palang.test'))
            ->put(route('dosen.krs.approve', $this->andi()->id))
            ->assertSessionHas('success');

        $this->assertSame(2, Kr::where('status', 'aktif')->count());
        $this->assertSame(2, JadwalKuliah::where('mahasiswa_id', $this->andi()->id)->count());
    }

    public function test_conflicting_schedule_is_not_assigned_and_stays_pending(): void
    {
        // IF7101 Senin 08:00-10:30 bentrok dengan IF7102 Senin 10:00-12:30.
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7102']);

        $this->actingAs($this->user('dosen@palang.test'))
            ->put(route('dosen.krs.approve', $this->andi()->id))
            ->assertSessionHas('warning');

        $this->assertSame('aktif', Kr::where('matkul_id', $this->course('IF7101')->id)->value('status'));
        $this->assertSame('pending', Kr::where('matkul_id', $this->course('IF7102')->id)->value('status'));
        $this->assertSame(1, JadwalKuliah::count());
    }

    public function test_full_class_is_not_assigned(): void
    {
        // IF7107 hanya punya kelas berkapasitas 1.
        Kh::where('mahasiswa_id', $this->bunga()->id)->update(['status_verifikasi' => 'valid']);

        $this->submitKrs('mahasiswa@palang.test', ['IF7107']);
        $this->submitKrs('mahasiswa2@palang.test', ['IF7107']);

        $dosen = $this->user('dosen@palang.test');
        $this->actingAs($dosen)->put(route('dosen.krs.approve', $this->andi()->id))->assertSessionHas('success');
        $this->actingAs($dosen)->put(route('dosen.krs.approve', $this->bunga()->id))->assertSessionHas('error');

        $this->assertSame(1, JadwalKuliah::count());
        $this->assertSame('pending', Kr::where('mahasiswa_id', $this->bunga()->id)->value('status'));
    }

    public function test_reject_only_affects_pending_courses(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101', 'IF7102']);
        $dosen = $this->user('dosen@palang.test');

        $this->actingAs($dosen)->put(route('dosen.krs.approve', $this->andi()->id)); // IF7101 aktif, IF7102 pending
        $this->actingAs($dosen)->put(route('dosen.krs.reject', $this->andi()->id))->assertSessionHas('success');

        $this->assertSame('aktif', Kr::where('matkul_id', $this->course('IF7101')->id)->value('status'));
        $this->assertSame('ditolak', Kr::where('matkul_id', $this->course('IF7102')->id)->value('status'));
    }

    public function test_rejected_course_can_be_resubmitted(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7103']);
        $this->actingAs($this->user('dosen@palang.test'))->put(route('dosen.krs.reject', $this->andi()->id));

        $this->submitKrs('mahasiswa@palang.test', ['IF7103']);

        $this->assertSame('pending', Kr::where('matkul_id', $this->course('IF7103')->id)->value('status'));
        $this->assertSame(1, Kr::count());
    }

    public function test_dosen_cannot_process_krs_of_another_dosens_student(): void
    {
        Kh::create([
            'mahasiswa_id' => $this->citra()->id, 'ips' => 3.2, 'tahun_akademik' => 2025,
            'semester' => 6, 'status_verifikasi' => 'valid',
        ]);
        $this->submitKrs('mahasiswa3@palang.test', ['IF7103']);

        $dosenBukanWali = $this->user('dosen@palang.test');

        $this->actingAs($dosenBukanWali)->get(route('dosen.krs.show', $this->citra()->id))->assertForbidden();
        $this->actingAs($dosenBukanWali)->put(route('dosen.krs.approve', $this->citra()->id))->assertNotFound();
        $this->actingAs($dosenBukanWali)->put(route('dosen.krs.reject', $this->citra()->id))->assertNotFound();

        $this->assertSame('pending', Kr::where('mahasiswa_id', $this->citra()->id)->value('status'));
    }

    public function test_student_can_only_delete_own_pending_krs(): void
    {
        $this->submitKrs('mahasiswa@palang.test', ['IF7101']);
        $krs = Kr::firstOrFail();

        // Mahasiswa lain tidak boleh menghapus.
        $this->actingAs($this->user('mahasiswa2@palang.test'))
            ->delete(route('mahasiswa.krs.destroy', $krs))
            ->assertForbidden();

        // Setelah aktif, pemiliknya pun tidak boleh menghapus.
        $this->actingAs($this->user('dosen@palang.test'))->put(route('dosen.krs.approve', $this->andi()->id));

        $this->actingAs($this->user('mahasiswa@palang.test'))
            ->delete(route('mahasiswa.krs.destroy', $krs))
            ->assertForbidden();

        $this->assertDatabaseHas('krs', ['id' => $krs->id, 'status' => 'aktif']);
    }
}
