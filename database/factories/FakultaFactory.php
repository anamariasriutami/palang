<?php

namespace Database\Factories;

use App\Models\Fakulta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fakulta>
 */
class FakultaFactory extends Factory
{
    protected $model = Fakulta::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
        ];
    }
}
