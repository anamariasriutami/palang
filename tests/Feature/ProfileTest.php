<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman Akun: identitas hanya-baca, hanya kata sandi yang dapat diubah.
 * Nama/email adalah data identitas akademik yang dikelola admin, dan akun
 * tidak boleh dihapus sendiri karena terhubung dengan riwayat KRS/KHS.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_page_shows_identity_and_password_form_only(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'name' => 'Rina Admin']);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Rina Admin')
            ->assertSeeVolt('profile.update-password-form')
            ->assertDontSee('Hapus akun');
    }
}
