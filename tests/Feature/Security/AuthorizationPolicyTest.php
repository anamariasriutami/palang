<?php

namespace Tests\Feature\Security;

use App\Models\Dosen;
use App\Models\Kh;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Policies\KhsPolicy;
use App\Policies\KrsPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_can_view_own_advisee_krs(): void
    {
        $d = User::factory()->create(['role' => 'dosen']);
        $dos = Dosen::factory()->create(['user_id' => $d->id]);
        $m = Mahasiswa::factory()->create(['doswal_id' => $dos->id]);
        $this->assertTrue((new KrsPolicy)->viewStudentKrs($d, $m));
    }

    public function test_dosen_cannot_view_other_dosens_advisee(): void
    {
        $a = User::factory()->create(['role' => 'dosen']);
        $b = User::factory()->create(['role' => 'dosen']);
        $dos = Dosen::factory()->create(['user_id' => $b->id]);
        $m = Mahasiswa::factory()->create(['doswal_id' => $dos->id]);
        $this->assertFalse((new KrsPolicy)->viewStudentKrs($a, $m));
    }

    public function test_student_cannot_delete_another_students_khs(): void
    {
        $a = User::factory()->create(['role' => 'mahasiswa']);
        $b = User::factory()->create(['role' => 'mahasiswa']);
        $ma = Mahasiswa::factory()->create(['user_id' => $a->id]);
        $mb = Mahasiswa::factory()->create(['user_id' => $b->id]);
        $khs = Kh::factory()->create(['mahasiswa_id' => $mb->id]);
        $this->assertFalse((new KhsPolicy)->delete($a, $khs));
    }
}
