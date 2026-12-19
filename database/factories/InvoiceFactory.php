<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $month = (int) now()->month;
        $year = (int) now()->year;

        return [
            'tenant_id' => Tenant::factory(),
            'student_id' => Student::factory(),
            'program_id' => null,
            'invoice_number' => sprintf('INV-%04d%02d-%04d', $year, $month, fake()->unique()->numberBetween(1, 9999)),
            'period_month' => $month,
            'period_year' => $year,
            'amount' => fake()->randomElement([250000, 350000, 500000, 750000]),
            'due_date' => now()->endOfMonth()->toDateString(),
            'status' => Invoice::STATUS_UNPAID,
            'payment_method' => null,
            'payment_proof_path' => null,
            'paid_at' => null,
            'notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_PAID,
            'payment_method' => 'transfer',
            'paid_at' => now(),
        ]);
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_PENDING_VERIFICATION,
            'payment_method' => 'transfer',
            'payment_proof_path' => 'payment-proofs/sample-proof.jpg',
        ]);
    }
}
