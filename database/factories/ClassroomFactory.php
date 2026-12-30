<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'program_id' => Program::factory(),
            'tutor_id' => Tutor::factory(),
            'name' => fake()->randomElement(['Kelas 12 IPA 1', 'Intensif SNBT A', 'Privat Mandiri 1', 'Batch Reguler 2']),
            'academic_year' => '2026/2027',
            'room' => 'Ruang '.fake()->randomElement(['A1', 'B2', 'Utama', 'Lab 1']),
            'capacity' => fake()->numberBetween(10, 30),
            'is_active' => true,
        ];
    }
}
