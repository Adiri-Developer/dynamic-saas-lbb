<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\TutorPayroll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TutorPayroll>
 */
class TutorPayrollFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sessions = fake()->numberBetween(4, 20);
        $rate = fake()->randomElement([50000, 75000, 100000]);
        $base = $sessions * $rate;

        return [
            'tenant_id' => Tenant::factory(),
            'tutor_id' => Tutor::factory(),
            'period_month' => (int) now()->month,
            'period_year' => (int) now()->year,
            'total_sessions' => $sessions,
            'rate_per_session' => $rate,
            'base_amount' => $base,
            'bonus' => 0,
            'deduction' => 0,
            'total_amount' => $base,
            'status' => TutorPayroll::STATUS_DRAFT,
            'paid_at' => null,
            'notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TutorPayroll::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }
}
