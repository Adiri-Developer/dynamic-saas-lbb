<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'nis' => 'NIS-'.fake()->unique()->numerify('####'),
            'gender' => fake()->randomElement(['L', 'P']),
            'school' => 'SMAN '.fake()->numberBetween(1, 20).' Kota',
            'grade' => fake()->randomElement(['10 SMA', '11 SMA', '12 SMA', '9 SMP', '6 SD']),
            'phone' => fake()->phoneNumber(),
            'parent_name' => fake()->name(),
            'parent_phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'status' => 'active',
        ];
    }
}
