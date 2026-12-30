<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    protected $model = Program::class;

    public function definition(): array
    {
        $name = fake()->randomElement([
            'Reguler SD Juara',
            'Intensif SMP Bintang',
            'Super Intensif SNBT UTBK',
            'Persiapan Kedinasan & Akpol',
            'Privat Bahasa Inggris Prestasi',
        ]).' '.fake()->unique()->randomNumber(3);

        return [
            'tenant_id' => Tenant::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'level' => fake()->randomElement(['SD', 'SMP', 'SMA', 'UTBK', 'Alumni']),
            'price' => fake()->randomElement([500000, 750000, 1200000, 2500000]),
            'is_active' => true,
        ];
    }
}
