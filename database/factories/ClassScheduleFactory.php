<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
{
    protected $model = ClassSchedule::class;

    public function definition(): array
    {
        $start = fake()->randomElement(['07:00', '08:00', '09:00', '13:00', '14:00', '15:00', '16:00']);

        [$h, $m] = explode(':', $start);
        $end = sprintf('%02d:%s', (int) $h + 2, $m);

        return [
            'tenant_id' => Tenant::factory(),
            'classroom_id' => Classroom::factory(),
            'tutor_id' => null,
            'day_of_week' => fake()->numberBetween(1, 6), // Senin-Sabtu
            'start_time' => $start,
            'end_time' => $end,
            'room' => 'Ruang '.fake()->randomElement(['A1', 'B2', 'Utama', 'Lab 1']),
            'notes' => null,
            'is_active' => true,
        ];
    }
}
