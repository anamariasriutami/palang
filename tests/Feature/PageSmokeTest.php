<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakulta;
use App\Models\JadwalMatkul;
use App\Models\Kela;
use App\Models\Kh;
use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Models\Prodi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test: setiap halaman GET dibuka oleh role pemiliknya dan tidak
 * boleh menghasilkan error server (5xx). Menangkap halaman yang rusak
 * (view hilang, method tidak ada, relasi null) sebelum sampai ke user.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->as('admin@palang.test');

        $urls = [
            '/admin/dashboard',
            '/admin/mahasiswa', '/admin/mahasiswa/create', '/admin/mahasiswa/'.Mahasiswa::first()->id.'/edit',
            '/admin/dosen', '/admin/dosen/create', '/admin/dosen/'.Dosen::first()->id.'/edit',
            '/admin/fakultas', '/admin/fakultas/create', '/admin/fakultas/'.Fakulta::first()->id.'/edit',
            '/admin/prodi', '/admin/prodi/create', '/admin/prodi/'.Prodi::first()->id.'/edit',
            '/admin/matkul', '/admin/matkul/create', '/admin/matkul/'.Matkul::first()->id.'/edit',
            '/admin/kelas', '/admin/kelas/create', '/admin/kelas/'.Kela::first()->id.'/edit',
            '/admin/jadwal_matkul', '/admin/jadwal_matkul/create', '/admin/jadwal_matkul/'.JadwalMatkul::first()->id.'/edit',
            '/admin/mahasiswa?search=Andi', '/admin/matkul?search=Budi', '/admin/dosen?search=Budi', '/admin/kelas?search=A', '/admin/jadwal_matkul?search=Senin', '/admin/prodi?search=Teknik', '/admin/fakultas?search=Teknologi',
            '/profile',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_dosen_pages_render(): void
    {
        $dosen = $this->as('dosen@palang.test');
        $andi = Mahasiswa::where('nim', 2318001)->firstOrFail();
        $khs = Kh::where('mahasiswa_id', $andi->id)->firstOrFail();

        $urls = [
            '/dosen/dashboard',
            '/dosen/krs',
            '/dosen/krs?search=Andi',
            '/dosen/krs?search=2318001',
            '/dosen/krs/'.$andi->id,
            '/dosen/khs',
            '/dosen/khs?status=pending',
            '/dosen/khs/'.$khs->id,
        ];

        foreach ($urls as $url) {
            $this->actingAs($dosen)->get($url)->assertOk();
        }
    }

    public function test_mahasiswa_pages_render_for_every_khs_state(): void
    {
        // Andi = KHS valid, Bunga = KHS pending, Citra = belum ada KHS
        foreach (['mahasiswa@palang.test', 'mahasiswa2@palang.test', 'mahasiswa3@palang.test'] as $email) {
            $user = $this->as($email);

            foreach (['/mahasiswa/dashboard', '/mahasiswa/krs', '/mahasiswa/khs', '/mahasiswa/biodata', '/mahasiswa/jadwal_kuliah'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }

        // Halaman unggah KHS hanya untuk yang belum punya KHS valid/pending
        $this->actingAs($this->as('mahasiswa3@palang.test'))->get('/mahasiswa/khs/create')->assertOk();
        $this->actingAs($this->as('mahasiswa@palang.test'))->get('/mahasiswa/khs/create')->assertRedirect();
    }

    public function test_dashboard_redirects_each_role_to_its_own_area(): void
    {
        $this->actingAs($this->as('admin@palang.test'))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->as('dosen@palang.test'))->get('/dashboard')->assertRedirect(route('dosen.dashboard'));
        $this->actingAs($this->as('mahasiswa@palang.test'))->get('/dashboard')->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/admin/dashboard', '/dosen/krs', '/mahasiswa/krs'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
