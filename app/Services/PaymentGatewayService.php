<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentGatewayService
{
    /**
     * Create a checkout payment for upgrading a tenant to a paid plan.
     */
    public function createSubscriptionCheckout(
        Tenant $tenant,
        Plan $plan,
        ?string $payerEmail = null,
        ?string $provider = null,
    ): Payment {
        if ($plan->isFree()) {
            throw new RuntimeException('Paket Free tidak memerlukan pembayaran.');
        }

        $selectedProvider = $provider ?: (string) config('services.payment_gateway.driver', Payment::PROVIDER_MOCK);
        $orderId = sprintf('SUB-%d-%s-%s', $tenant->id, now()->format('YmdHis'), Str::upper(Str::random(4)));

        $subscription = TenantSubscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => TenantSubscription::STATUS_PENDING,
            'billing_cycle' => 'monthly',
            'external_reference' => $orderId,
        ]);

        return $this->initiateGatewayPayment(
            tenant: $tenant,
            payableType: TenantSubscription::class,
            payableId: $subscription->id,
            orderId: $orderId,
            amount: (float) $plan->price_monthly,
            description: "Langganan {$plan->name} - {$tenant->name}",
            payerEmail: $payerEmail,
            provider: $selectedProvider,
        );
    }

    /**
     * Create an online payment checkout for a student's tuition invoice.
     */
    public function createInvoiceCheckout(
        Invoice $invoice,
        ?string $payerEmail = null,
        ?string $provider = null,
    ): Payment {
        if (in_array($invoice->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true)) {
            throw new RuntimeException('Tagihan ini sudah lunas atau dibatalkan.');
        }

        $tenant = $invoice->tenant ?? Tenant::findOrFail($invoice->tenant_id);
        $selectedProvider = $provider ?: (string) config('services.payment_gateway.driver', Payment::PROVIDER_MOCK);
        $orderId = sprintf('SPP-%d-%d-%s', $tenant->id, $invoice->id, Str::upper(Str::random(4)));

        return $this->initiateGatewayPayment(
            tenant: $tenant,
            payableType: Invoice::class,
            payableId: $invoice->id,
            orderId: $orderId,
            amount: (float) $invoice->amount,
            description: "SPP {$invoice->invoice_number} ({$invoice->period_label})",
            payerEmail: $payerEmail,
            provider: $selectedProvider,
        );
    }

    /**
     * Verify Midtrans SHA-512 webhook signature using constant-time comparison.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyMidtransSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        if ($serverKey === '' || $signatureKey === '' || $orderId === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Verify Xendit webhook callback token using constant-time comparison.
     */
    public function verifyXenditToken(?string $callbackToken): bool
    {
        $expected = (string) config('services.xendit.webhook_token', '');

        if ($expected === '' || empty($callbackToken)) {
            return false;
        }

        return hash_equals($expected, $callbackToken);
    }

    /**
     * Handle incoming Midtrans payment notification webhook idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleMidtransWebhook(array $payload): Payment
    {
        if (! $this->verifyMidtransSignature($payload)) {
            throw new RuntimeException('Signature webhook Midtrans tidak valid.');
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $payment = Payment::withoutGlobalScopes()->where('external_order_id', $orderId)->firstOrFail();

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        $status = match ($transactionStatus) {
            'capture' => $fraudStatus === 'challenge' ? Payment::STATUS_PENDING : Payment::STATUS_PAID,
            'settlement' => Payment::STATUS_PAID,
            'expire' => Payment::STATUS_EXPIRED,
            'cancel', 'deny', 'failure' => Payment::STATUS_FAILED,
            default => Payment::STATUS_PENDING,
        };

        return $this->settlePayment(
            $payment,
            $status,
            isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
            $payload,
        );
    }

    /**
     * Handle incoming Xendit invoice webhook idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleXenditWebhook(array $payload, ?string $callbackToken): Payment
    {
        if (! $this->verifyXenditToken($callbackToken)) {
            throw new RuntimeException('Token webhook Xendit tidak valid.');
        }

        $externalId = (string) ($payload['external_id'] ?? '');
        $payment = Payment::withoutGlobalScopes()->where('external_order_id', $externalId)->firstOrFail();

        $xenditStatus = strtoupper((string) ($payload['status'] ?? ''));
        $status = match ($xenditStatus) {
            'PAID', 'SETTLED' => Payment::STATUS_PAID,
            'EXPIRED' => Payment::STATUS_EXPIRED,
            'FAILED' => Payment::STATUS_FAILED,
            default => Payment::STATUS_PENDING,
        };

        return $this->settlePayment(
            $payment,
            $status,
            isset($payload['id']) ? (string) $payload['id'] : null,
            $payload,
        );
    }

    /**
     * Atomically and idempotently settle a payment and activate its payable model.
     *
     * @param  array<string, mixed>  $rawPayload
     */
    public function settlePayment(Payment $payment, string $newStatus, ?string $transactionId = null, array $rawPayload = []): Payment
    {
        return DB::transaction(function () use ($payment, $newStatus, $transactionId, $rawPayload): Payment {
            $locked = Payment::withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->id);

            // Idempotency: never downgrade or re-activate an already-paid payment
            if ($locked->status === Payment::STATUS_PAID) {
                return $locked;
            }

            $locked->forceFill([
                'status' => $newStatus,
                'external_transaction_id' => $transactionId ?? $locked->external_transaction_id,
                'raw_payload' => ! empty($rawPayload) ? $rawPayload : $locked->raw_payload,
                'paid_at' => $newStatus === Payment::STATUS_PAID ? now() : $locked->paid_at,
            ])->save();

            if ($newStatus === Payment::STATUS_PAID) {
                if ($locked->payable_type === TenantSubscription::class) {
                    $subscription = TenantSubscription::withoutGlobalScopes()->find($locked->payable_id);
                    if ($subscription) {
                        // Cancel previous active subscriptions for the same tenant
                        TenantSubscription::withoutGlobalScopes()
                            ->where('tenant_id', $subscription->tenant_id)
                            ->where('id', '!=', $subscription->id)
                            ->where('status', TenantSubscription::STATUS_ACTIVE)
                            ->update(['status' => TenantSubscription::STATUS_CANCELLED]);

                        $subscription->forceFill([
                            'status' => TenantSubscription::STATUS_ACTIVE,
                            'starts_at' => now(),
                            'ends_at' => now()->addMonth(),
                        ])->save();
                    }
                } elseif ($locked->payable_type === Invoice::class) {
                    $invoice = Invoice::withoutGlobalScopes()->find($locked->payable_id);
                    if ($invoice && $invoice->status !== Invoice::STATUS_PAID) {
                        $invoice->markAsPaid($locked->provider);
                    }
                }
            }

            return $locked->fresh();
        });
    }

    private function initiateGatewayPayment(
        Tenant $tenant,
        string $payableType,
        int $payableId,
        string $orderId,
        float $amount,
        string $description,
        ?string $payerEmail,
        string $provider,
    ): Payment {
        $paymentUrl = null;
        $snapToken = null;
        $externalTransactionId = null;
        $rawPayload = null;

        if ($provider === Payment::PROVIDER_MIDTRANS) {
            $serverKey = (string) config('services.midtrans.server_key', '');
            if ($serverKey === '') {
                throw new RuntimeException('Server key Midtrans belum dikonfigurasi.');
            }

            $baseUrl = config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            $response = Http::connectTimeout(3)
                ->timeout((int) config('services.midtrans.timeout', 15))
                ->withBasicAuth($serverKey, '')
                ->post($baseUrl, [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => (int) round($amount),
                    ],
                    'item_details' => [[
                        'id' => $orderId,
                        'price' => (int) round($amount),
                        'quantity' => 1,
                        'name' => substr($description, 0, 50),
                    ]],
                    'customer_details' => array_filter([
                        'email' => $payerEmail,
                    ]),
                ])
                ->throw()
                ->json();

            $snapToken = $response['token'] ?? null;
            $paymentUrl = $response['redirect_url'] ?? null;
            $rawPayload = $response;
        } elseif ($provider === Payment::PROVIDER_XENDIT) {
            $secretKey = (string) config('services.xendit.secret_key', '');
            if ($secretKey === '') {
                throw new RuntimeException('Secret key Xendit belum dikonfigurasi.');
            }

            $response = Http::connectTimeout(3)
                ->timeout((int) config('services.xendit.timeout', 15))
                ->withBasicAuth($secretKey, '')
                ->post('https://api.xendit.co/v2/invoices', array_filter([
                    'external_id' => $orderId,
                    'amount' => (int) round($amount),
                    'description' => $description,
                    'payer_email' => $payerEmail,
                    'currency' => 'IDR',
                ]))
                ->throw()
                ->json();

            $externalTransactionId = $response['id'] ?? null;
            $paymentUrl = $response['invoice_url'] ?? null;
            $rawPayload = $response;
        } else {
            // Safe local/mock gateway for development and pilot testing without API keys
            $provider = Payment::PROVIDER_MOCK;
            $paymentUrl = url("/payments/mock/{$orderId}");
            $snapToken = 'mock-'.$orderId;
        }

        return Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'payable_type' => $payableType,
            'payable_id' => $payableId,
            'provider' => $provider,
            'external_order_id' => $orderId,
            'external_transaction_id' => $externalTransactionId,
            'amount' => $amount,
            'status' => Payment::STATUS_PENDING,
            'payment_url' => $paymentUrl,
            'snap_token' => $snapToken,
            'raw_payload' => $rawPayload,
            'expires_at' => now()->addDay(),
        ]);
    }
}
