<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\TenantSubscription;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MockPaymentController extends Controller
{
    /**
     * Show the mock payment checkout page for local development and pilot testing.
     */
    public function show(Request $request, string $orderId): Response
    {
        $payment = $this->resolveAuthorizedMockPayment($request, $orderId);
        $label = $this->resolvePayableLabel($payment);

        return Inertia::render('Payments/MockCheckout', [
            'payment' => [
                'order_id' => $payment->external_order_id,
                'amount' => (float) $payment->amount,
                'status' => $payment->status,
                'status_label' => Payment::STATUS_LABELS[$payment->status] ?? $payment->status,
                'provider' => $payment->provider,
                'label' => $label,
                'expires_at' => $payment->expires_at?->toIso8601String(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'return_url' => $this->resolveReturnUrl($request, $payment),
            ],
        ]);
    }

    /**
     * Simulate completing, expiring, or failing a mock payment.
     */
    public function complete(Request $request, string $orderId, PaymentGatewayService $gateway): RedirectResponse
    {
        $payment = $this->resolveAuthorizedMockPayment($request, $orderId);

        $validated = $request->validate([
            'action' => ['required', 'in:pay,expire,fail'],
        ]);

        $newStatus = match ($validated['action']) {
            'pay' => Payment::STATUS_PAID,
            'expire' => Payment::STATUS_EXPIRED,
            default => Payment::STATUS_FAILED,
        };

        $settled = $gateway->settlePayment(
            $payment,
            $newStatus,
            'MOCK-TX-'.$payment->external_order_id,
            ['simulated_action' => $validated['action'], 'simulated_at' => now()->toIso8601String()],
        );

        $message = match ($settled->status) {
            Payment::STATUS_PAID => 'Pembayaran simulasi berhasil dilunasi.',
            Payment::STATUS_EXPIRED => 'Pembayaran simulasi ditandai kedaluwarsa.',
            default => 'Pembayaran simulasi ditandai gagal.',
        };

        return redirect()->to($this->resolveReturnUrl($request, $settled))->with('status', $message);
    }

    /**
     * Resolve a mock payment only when it belongs to the authenticated user's tenant.
     */
    private function resolveAuthorizedMockPayment(Request $request, string $orderId): Payment
    {
        if (app()->isProduction() && config('services.payment_gateway.driver') !== Payment::PROVIDER_MOCK) {
            abort(404);
        }

        $payment = Payment::withoutGlobalScopes()
            ->where('external_order_id', $orderId)
            ->firstOrFail();

        if ($payment->provider !== Payment::PROVIDER_MOCK) {
            abort(404);
        }

        $user = $request->user();
        if (! $user || (! $user->is_super_admin && (int) $user->tenant_id !== (int) $payment->tenant_id)) {
            abort(404);
        }

        return $payment;
    }

    private function resolvePayableLabel(Payment $payment): string
    {
        if ($payment->payable_type === TenantSubscription::class) {
            $subscription = TenantSubscription::withoutGlobalScopes()->with('plan')->find($payment->payable_id);
            $planName = $subscription?->plan?->name ?? 'Langganan';

            return "Upgrade Paket {$planName} (1 Bulan)";
        }

        if ($payment->payable_type === Invoice::class) {
            $invoice = Invoice::withoutGlobalScopes()->with('student')->find($payment->payable_id);
            if ($invoice) {
                $studentName = $invoice->student?->name ?? 'Siswa';

                return "SPP {$invoice->invoice_number} - {$studentName} ({$invoice->period_label})";
            }
        }

        return 'Pembayaran Online';
    }

    private function resolveReturnUrl(Request $request, Payment $payment): string
    {
        if ($payment->payable_type === TenantSubscription::class) {
            return url('/app/subscription');
        }

        $user = $request->user();
        if ($user && $user->tenant_id && $user->hasRole(['student', 'parent']) && ! $user->hasRole(['owner', 'admin'])) {
            return url('/portal/siswa');
        }

        return url('/app/invoices');
    }
}
