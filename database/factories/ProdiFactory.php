<?php

namespace Database\Factories;

use App\Models\Fakulta;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prodi>
 */
class ProdiFactory extends Factory
{
    protected $model = Prodi::class;

    public function definition(): array
    {
        return [
            'fakultas_id' => Fakulta::factory(),
            'name' => fake()->unique()->company(),
        ];
    }
}
