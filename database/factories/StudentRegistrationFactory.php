<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\StudentRegistration;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentRegistration>
 */
class StudentRegistrationFactory extends Factory
{
    protected $model = StudentRegistration::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'program_id' => Program::factory(),
            'student_name' => fake()->name(),
            'gender' => fake()->randomElement(['L', 'P']),
            'school' => 'SMAN '.fake()->numberBetween(1, 10).' Kota',
            'grade' => fake()->randomElement(['10 SMA', '11 SMA', '12 SMA', '9 SMP']),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'parent_name' => fake()->name(),
            'parent_phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'notes' => fake()->sentence(),
            'status' => 'new',
            'converted_student_id' => null,
        ];
    }
}
