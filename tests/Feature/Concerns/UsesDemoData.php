<?php

namespace Tests\Feature\Concerns;

use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

/**
 * Memakai data demo (DatabaseSeeder) dengan tanggal yang dibekukan
 * agar hasil test tidak bergantung pada kapan test dijalankan.
 *
 * Tanggal: 15 Agustus 2026 -> semester ganjil, tahun akademik 2026/2027.
 * Mahasiswa angkatan 2023 -> semester 7; KHS syarat = semester 6 (TA 2025).
 */
trait UsesDemoData
{
    protected function setUpDemoData(): void
    {
        Carbon::setTestNow('2026-08-15 09:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function student(int $nim): Mahasiswa
    {
        return Mahasiswa::where('nim', $nim)->firstOrFail();
    }

    protected function course(string $kode): Matkul
    {
        return Matkul::where('kode_mk', $kode)->firstOrFail();
    }

    /** Andi: KHS semester 6 valid, IPS 3.45 -> maks 24 SKS. */
    protected function andi(): Mahasiswa
    {
        return $this->student(2318001);
    }

    /** Bunga: KHS semester 6 masih pending. */
    protected function bunga(): Mahasiswa
    {
        return $this->student(2318002);
    }

    /** Citra: belum punya KHS, dosen wali = dosen2. */
    protected function citra(): Mahasiswa
    {
        return $this->student(2318003);
    }
}
