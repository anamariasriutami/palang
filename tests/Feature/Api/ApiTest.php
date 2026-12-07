<?php

namespace Tests\Feature\Api;

use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\UsesDemoData;
use Tests\TestCase;

/**
 * REST API (Laravel Sanctum).
 */
class ApiTest extends TestCase
{
    use RefreshDatabase, UsesDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDemoData();
    }

    private function token(string $email): string
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => 'password'])
            ->assertOk()
            ->json('token');
    }

    public function test_login_returns_token_and_me_returns_user(): void
    {
        $token = $this->token('admin@palang.test');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@palang.test');
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@palang.test', 'password' => 'salah'])
            ->assertUnauthorized();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => 'admin@palang.test', 'password' => 'salah']);
        }

        $this->postJson('/api/login', ['email' => 'admin@palang.test', 'password' => 'salah'])
            ->assertStatus(429);
    }

    public function test_api_requires_token(): void
    {
        $this->getJson('/api/admin/mahasiswa')->assertUnauthorized();
    }

    public function test_admin_endpoints_are_admin_only(): void
    {
        $this->withToken($this->token('mahasiswa@palang.test'))
            ->getJson('/api/admin/mahasiswa')
            ->assertForbidden();
    }

    public function test_admin_can_list_master_data(): void
    {
        $token = $this->token('admin@palang.test');

        foreach (['mahasiswa', 'dosen', 'fakultas', 'prodi', 'kelas', 'matkul', 'jadwal-matkul'] as $resource) {
            $this->withToken($token)->getJson("/api/admin/{$resource}")->assertOk();
        }
    }

    public function test_admin_can_read_detail_of_each_resource(): void
    {
        $token = $this->token('admin@palang.test');
        $ids = [
            'mahasiswa' => \App\Models\Mahasiswa::first()->id,
            'dosen' => \App\Models\Dosen::first()->id,
            'fakultas' => \App\Models\Fakulta::first()->id,
            'prodi' => Prodi::first()->id,
            'kelas' => \App\Models\Kela::first()->id,
            'matkul' => \App\Models\Matkul::first()->id,
            'jadwal-matkul' => \App\Models\JadwalMatkul::first()->id,
        ];

        foreach ($ids as $resource => $id) {
            $this->withToken($token)->getJson("/api/admin/{$resource}/{$id}")->assertOk();
        }
    }

    public function test_validation_error_returns_422(): void
    {
        $this->withToken($this->token('admin@palang.test'))
            ->postJson('/api/admin/kelas', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_student_can_read_own_schedule_via_api(): void
    {
        $this->withToken($this->token('mahasiswa@palang.test'))
            ->getJson('/api/mahasiswa/jadwal-kuliah')
            ->assertOk();
    }

    public function test_deleting_prodi_in_use_returns_conflict(): void
    {
        $prodi = Prodi::where('name', 'Teknik Informatika')->firstOrFail();

        $this->withToken($this->token('admin@palang.test'))
            ->deleteJson("/api/admin/prodi/{$prodi->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('prodis', ['id' => $prodi->id]);
    }

    public function test_logout_revokes_token(): void
    {
        $token = $this->token('admin@palang.test');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // Token dihapus dari database -> tidak bisa dipakai lagi.
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
