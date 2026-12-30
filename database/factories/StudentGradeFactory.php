<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentGrade>
 */
class StudentGradeFactory extends Factory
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
            'student_id' => Student::factory()->state(['tenant_id' => $tenant]),
            'classroom_id' => Classroom::factory()->state(['tenant_id' => $tenant]),
            'tutor_id' => Tutor::factory()->state(['tenant_id' => $tenant]),
            'subject' => fake()->randomElement(['Matematika', 'Fisika', 'Kimia', 'Bahasa Inggris']),
            'assessment_title' => 'Evaluasi '.fake()->word(),
            'assessment_type' => fake()->randomElement(array_keys(StudentGrade::TYPE_LABELS)),
            'score' => fake()->randomFloat(2, 65, 100),
            'max_score' => 100,
            'assessed_at' => now()->toDateString(),
            'notes' => null,
        ];
    }
}
