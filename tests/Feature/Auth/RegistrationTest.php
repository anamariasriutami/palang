<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registrasi publik sengaja dinonaktifkan: akun dibuat oleh admin agar
 * setiap akun pasti memiliki profil mahasiswa/dosen yang lengkap.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_web_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_public_api_registration_is_disabled(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Penyusup',
            'email' => 'x@example.com',
            'password' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }
}
