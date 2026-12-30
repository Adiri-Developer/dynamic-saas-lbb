<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\LearningMaterial;
use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tenant = Tenant::factory();

        return [
            'tenant_id' => $tenant,
            'classroom_id' => Classroom::factory()->state(['tenant_id' => $tenant]),
            'tutor_id' => Tutor::factory()->state(['tenant_id' => $tenant]),
            'title' => 'Modul '.fake()->sentence(3),
            'description' => fake()->sentence(),
            'file_path' => null,
            'original_filename' => null,
            'external_url' => fake()->url(),
        ];
    }
}
