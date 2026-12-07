<?php

namespace Tests\Feature\Security;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * Pembatasan akses berdasarkan role & kepemilikan data, serta penanganan
 * akun yang tidak lengkap atau nonaktif.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
    }

    public function test_each_role_is_blocked_from_other_roles_areas(): void
    {
        $cases = [
            'mahasiswa@palang.test' => ['/admin/dashboard', '/admin/mahasiswa', '/dosen/krs'],
            'dosen@palang.test' => ['/admin/mahasiswa', '/mahasiswa/krs'],
            'admin@palang.test' => ['/dosen/krs', '/mahasiswa/krs'],
        ];

        foreach ($cases as $email => $urls) {
            foreach ($urls as $url) {
                $this->actingAs($this->user($email))->get($url)->assertForbidden();
            }
        }
    }

    public function test_student_account_without_profile_gets_403_instead_of_500(): void
    {
        $orphan = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($orphan)->get('/mahasiswa/krs')->assertForbidden();
        $this->actingAs($orphan)->get('/mahasiswa/khs')->assertForbidden();
    }

    public function test_dosen_account_without_profile_gets_403_instead_of_500(): void
    {
        $orphan = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($orphan)->get('/dosen/krs')->assertForbidden();
    }

    public function test_inactive_account_is_blocked(): void
    {
        $andi = $this->user('mahasiswa@palang.test');
        $andi->update(['status' => 'nonaktif']);

        $this->actingAs($andi)->get('/mahasiswa/krs')->assertForbidden();
    }

    public function test_admin_cannot_delete_student_with_academic_history(): void
    {
        $andi = $this->andi(); // punya KHS

        $this->actingAs($this->user('admin@palang.test'))
            ->delete(route('admin.mahasiswa.destroy', $andi))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('mahasiswas', ['id' => $andi->id]);
        $this->assertDatabaseHas('users', ['id' => $andi->user_id]);
    }

    public function test_admin_can_delete_student_without_history_including_login(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $baru = Mahasiswa::factory()->create(['user_id' => $user->id, 'doswal_id' => Dosen::first()->id, 'prodi_id' => Prodi::first()->id]);

        $this->actingAs($this->user('admin@palang.test'))
            ->delete(route('admin.mahasiswa.destroy', $baru))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('mahasiswas', ['id' => $baru->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_dosen_who_still_advises_students(): void
    {
        $dosen = Dosen::whereHas('user', fn ($q) => $q->where('email', 'dosen@palang.test'))->firstOrFail();

        $this->actingAs($this->user('admin@palang.test'))
            ->delete(route('admin.dosen.destroy', $dosen))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('dosens', ['id' => $dosen->id]);
    }

    public function test_deleting_data_still_in_use_shows_message_not_server_error(): void
    {
        $prodi = Prodi::where('name', 'Teknik Informatika')->firstOrFail(); // masih dipakai mahasiswa

        $this->actingAs($this->user('admin@palang.test'))
            ->from(route('admin.prodi.index'))
            ->delete(route('admin.prodi.destroy', $prodi))
            ->assertRedirect(route('admin.prodi.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('prodis', ['id' => $prodi->id]);
    }

    public function test_validation_errors_are_sent_as_text_not_html(): void
    {
        $this->actingAs($this->user('admin@palang.test'))
            ->from(route('admin.kelas.create'))
            ->post(route('admin.kelas.store'), ['name' => '', 'ruang' => '', 'kapasitas' => 0])
            ->assertSessionHas('error_list');

        $this->assertStringNotContainsString('<', session('error'));
    }
}
