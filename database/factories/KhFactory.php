<?php

namespace Database\Factories;

use App\Models\Kh;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kh>
 */
class KhFactory extends Factory
{
    protected $model = Kh::class;

    public function definition(): array
    {
        return [
            'mahasiswa_id' => Mahasiswa::factory(),
            'ips' => fake()->randomFloat(2, 0, 4),
            'khs_file' => null,
            'ips_ocr' => null,
            'tahun_akademik' => fake()->year(),
            'semester' => fake()->numberBetween(1, 8),
            'status_verifikasi' => 'pending',
            'alasan_penolakan' => null,
        ];
    }
}
