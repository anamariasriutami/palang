<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dosen>
 */
class DosenFactory extends Factory
{
    protected $model = Dosen::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'prodi_id' => Prodi::factory(),
            'name' => fake()->name(),
            'nip' => fake()->unique()->numberBetween(1000000000, 9999999999),
            'alamat' => fake()->address(),
            'gender' => fake()->randomElement(['L', 'P']),
            'religion' => 'Islam',
        ];
    }
}
