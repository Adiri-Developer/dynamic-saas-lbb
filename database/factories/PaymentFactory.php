<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'payable_type' => Tenant::class,
            'payable_id' => Tenant::factory(),
            'provider' => Payment::PROVIDER_MOCK,
            'external_order_id' => 'ORD-'.Str::upper(Str::random(10)),
            'external_transaction_id' => null,
            'amount' => 149000,
            'status' => Payment::STATUS_PENDING,
            'payment_url' => null,
            'snap_token' => null,
            'raw_payload' => null,
            'paid_at' => null,
            'expires_at' => now()->addDay(),
        ];
    }
}
