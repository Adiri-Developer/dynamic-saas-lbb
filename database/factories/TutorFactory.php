<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tutor>
 */
class TutorFactory extends Factory
{
    protected $model = Tutor::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'subjects' => fake()->randomElement([
                'Matematika, Fisika',
                'Kimia, Biologi',
                'Bahasa Indonesia, TPS UTBK',
                'Bahasa Inggris, TOEFL',
                'Ekonomi, Sosiologi',
            ]),
            'bio' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
