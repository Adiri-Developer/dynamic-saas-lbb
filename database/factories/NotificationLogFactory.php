<?php

namespace Database\Factories;

use App\Models\NotificationLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLog>
 */
class NotificationLogFactory extends Factory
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
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'type' => NotificationLog::TYPE_INVOICE_REMINDER,
            'recipient' => '6281234567890',
            'recipient_name' => fake()->name(),
            'subject' => 'Pengingat Tagihan SPP',
            'message' => 'Pengingat pembayaran SPP bulan ini.',
            'notifiable_type' => null,
            'notifiable_id' => null,
            'status' => NotificationLog::STATUS_LOGGED,
            'error_message' => null,
            'sent_at' => now(),
        ];
    }
}
