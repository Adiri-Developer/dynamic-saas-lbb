<?php

namespace Database\Factories;

use App\Models\ClassSession;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAttendance>
 */
class StudentAttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'class_session_id' => ClassSession::factory(),
            'student_id' => Student::factory(),
            'status' => StudentAttendance::STATUS_PRESENT,
            'notes' => null,
        ];
    }
}
