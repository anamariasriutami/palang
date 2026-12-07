<?php

namespace Tests\Feature;

use App\Models\JadwalMatkul;
use App\Models\Kela;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
    }

    private function scheduleData(array $override = []): array
    {
        return array_merge([
            'kelas_id' => Kela::where('name', 'Kelas A')->value('id'),
            'matkul_id' => $this->course('IF7104')->id,
            'tahun_akademik' => 2026,
            'semester' => 7,
            'hari' => 'Senin', // Kelas A dipakai Cloud Computing Senin 08:00–10:30
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ], $override);
    }

    public function test_room_cannot_be_double_booked(): void
    {
        $before = JadwalMatkul::count();

        $this->actingAs($this->user('admin@palang.test'))
            ->from(route('admin.jadwal_matkul.create'))
            ->post(route('admin.jadwal_matkul.store'), $this->scheduleData())
            ->assertSessionHasErrors('kelas_id');

        $this->assertSame($before, JadwalMatkul::count());
    }

    public function test_room_clash_also_applies_to_other_semester_numbers_in_the_same_term(): void
    {
        // Semester 5 berjalan bersamaan dengan semester 7 (sama-sama ganjil).
        $this->actingAs($this->user('admin@palang.test'))
            ->post(route('admin.jadwal_matkul.store'), $this->scheduleData(['semester' => 5]))
            ->assertSessionHasErrors('kelas_id');
    }

    public function test_back_to_back_and_other_term_schedules_are_allowed(): void
    {
        $admin = $this->user('admin@palang.test');

        $this->actingAs($admin)
            ->post(route('admin.jadwal_matkul.store'), $this->scheduleData(['jam_mulai' => '10:30', 'jam_selesai' => '12:00']))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.jadwal_matkul.store'), $this->scheduleData(['semester' => 6]))
            ->assertSessionHasNoErrors();
    }

    public function test_editing_a_schedule_does_not_clash_with_itself(): void
    {
        $jadwal = JadwalMatkul::where('matkul_id', $this->course('IF7101')->id)->firstOrFail();

        $this->actingAs($this->user('admin@palang.test'))
            ->put(route('admin.jadwal_matkul.update', $jadwal), $this->scheduleData([
                'matkul_id' => $jadwal->matkul_id, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_api_rejects_room_clash(): void
    {
        $token = $this->postJson('/api/login', ['email' => 'admin@palang.test', 'password' => 'password'])->json('token');

        $this->withToken($token)->postJson('/api/admin/jadwal-matkul', $this->scheduleData())
            ->assertStatus(422)
            ->assertJsonValidationErrors('kelas_id');
    }

    public function test_course_search_by_lecturer_name_works(): void
    {
        $this->actingAs($this->user('admin@palang.test'))
            ->get(route('admin.matkul.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSee('Cloud Computing');
    }

    public function test_schedules_are_listed_monday_first(): void
    {
        $html = $this->actingAs($this->user('admin@palang.test'))
            ->get(route('admin.jadwal_matkul.index'))
            ->getContent();

        $this->assertLessThan(strpos($html, 'Jumat'), strpos($html, 'Senin'));
    }

    public function test_admin_can_deactivate_a_student_account(): void
    {
        $andi = $this->andi();

        $this->actingAs($this->user('admin@palang.test'))
            ->put(route('admin.mahasiswa.update', $andi), [
                'name' => $andi->user->name, 'email' => $andi->user->email, 'nim' => $andi->nim,
                'doswal_id' => $andi->doswal_id, 'prodi_id' => $andi->prodi_id, 'angkatan' => $andi->angkatan,
                'alamat' => $andi->alamat, 'no_telp' => $andi->no_telp, 'gender' => $andi->gender,
                'religion' => $andi->religion, 'tahun_akademik' => $andi->tahun_akademik, 'status' => 'nonaktif',
            ])
            ->assertRedirect(route('admin.mahasiswa.index'));

        $this->assertSame('nonaktif', $andi->user->fresh()->status);
        $this->actingAs($andi->user->fresh())->get('/mahasiswa/krs')->assertForbidden();
    }
}
