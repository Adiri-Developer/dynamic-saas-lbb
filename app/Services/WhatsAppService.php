<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    /**
     * Normalize Indonesian phone numbers to international MSISDN digits (e.g., 62812...).
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Send a WhatsApp message and persist a tenant-scoped NotificationLog entry.
     */
    public function send(
        Tenant $tenant,
        string $phone,
        string $message,
        string $type,
        ?Model $notifiable = null,
        ?string $recipientName = null,
        ?string $subject = null,
    ): NotificationLog {
        $normalizedPhone = $this->normalizePhone($phone);
        $driver = (string) config('services.whatsapp.driver', 'log');

        $logAttributes = [
            'tenant_id' => $tenant->id,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'type' => $type,
            'recipient' => $normalizedPhone !== '' ? $normalizedPhone : $phone,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'message' => $message,
            'notifiable_type' => $notifiable?->getMorphClass(),
            'notifiable_id' => $notifiable?->getKey(),
        ];

        if ($normalizedPhone === '') {
            return NotificationLog::withoutGlobalScopes()->create([
                ...$logAttributes,
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => 'Nomor WhatsApp tidak valid.',
            ]);
        }

        if ($driver === 'log') {
            Log::info('WhatsApp notification (log driver)', [
                'tenant_id' => $tenant->id,
                'to' => $normalizedPhone,
                'type' => $type,
                'message' => $message,
            ]);

            return NotificationLog::withoutGlobalScopes()->create([
                ...$logAttributes,
                'status' => NotificationLog::STATUS_LOGGED,
                'sent_at' => now(),
            ]);
        }

        $token = (string) config('services.whatsapp.token', '');
        $timeout = max(3, (int) config('services.whatsapp.timeout', 10));

        if ($token === '') {
            return NotificationLog::withoutGlobalScopes()->create([
                ...$logAttributes,
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => 'Token API WhatsApp belum dikonfigurasi.',
            ]);
        }

        try {
            $request = Http::connectTimeout(3)->timeout($timeout);

            if ($driver === 'fonnte') {
                $endpoint = (string) (config('services.whatsapp.endpoint') ?: 'https://api.fonnte.com/send');
                $response = $request
                    ->withHeaders(['Authorization' => $token])
                    ->asForm()
                    ->post($endpoint, [
                        'target' => $normalizedPhone,
                        'message' => $message,
                    ]);
            } else {
                $endpoint = (string) config('services.whatsapp.endpoint', '');
                if ($endpoint === '') {
                    return NotificationLog::withoutGlobalScopes()->create([
                        ...$logAttributes,
                        'status' => NotificationLog::STATUS_FAILED,
                        'error_message' => 'Endpoint API WhatsApp belum dikonfigurasi.',
                    ]);
                }

                $response = $request
                    ->withToken($token)
                    ->post($endpoint, [
                        'to' => $normalizedPhone,
                        'message' => $message,
                    ]);
            }

            if ($response->successful()) {
                return NotificationLog::withoutGlobalScopes()->create([
                    ...$logAttributes,
                    'status' => NotificationLog::STATUS_SENT,
                    'sent_at' => now(),
                ]);
            }

            return NotificationLog::withoutGlobalScopes()->create([
                ...$logAttributes,
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => "HTTP {$response->status()}: ".substr($response->body(), 0, 250),
            ]);
        } catch (Throwable $exception) {
            return NotificationLog::withoutGlobalScopes()->create([
                ...$logAttributes,
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
            ]);
        }
    }
}
