<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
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
            'classroom_id' => Classroom::factory(),
            'class_schedule_id' => null,
            'tutor_id' => Tutor::factory(),
            'session_date' => fake()->dateTimeBetween('-1 month', '+1 week')->format('Y-m-d'),
            'start_time' => '15:00',
            'end_time' => '16:30',
            'topic' => fake()->sentence(4),
            'notes' => null,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'tutor_fee_snapshot' => null,
            'status' => ClassSession::STATUS_COMPLETED,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'tutor_status' => ClassSession::TUTOR_STATUS_SCHEDULED,
            'status' => ClassSession::STATUS_SCHEDULED,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'tutor_status' => ClassSession::TUTOR_STATUS_CANCELLED,
            'status' => ClassSession::STATUS_CANCELLED,
        ]);
    }
}
