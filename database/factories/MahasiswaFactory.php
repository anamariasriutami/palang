<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    protected $model = Mahasiswa::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'doswal_id' => Dosen::factory(),
            'prodi_id' => Prodi::factory(),
            'angkatan' => fake()->year(),
            'nim' => fake()->unique()->numberBetween(100000000, 999999999),
            'alamat' => fake()->address(),
            'no_telp' => fake()->phoneNumber(),
            'gender' => fake()->randomElement(['L', 'P']),
            'religion' => 'Islam',
            'tahun_akademik' => fake()->year(),
        ];
    }
}
