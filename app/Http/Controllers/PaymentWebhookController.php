<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentWebhookController extends Controller
{
    /**
     * Handle incoming Midtrans transaction notification webhook.
     */
    public function midtrans(Request $request, PaymentGatewayService $gateway): JsonResponse
    {
        try {
            $payment = $gateway->handleMidtransWebhook($request->all());
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'message' => 'Webhook Midtrans diproses.',
            'order_id' => $payment->external_order_id,
            'status' => $payment->status,
        ]);
    }

    /**
     * Handle incoming Xendit invoice callback webhook.
     */
    public function xendit(Request $request, PaymentGatewayService $gateway): JsonResponse
    {
        $callbackToken = $request->header('x-callback-token');

        try {
            $payment = $gateway->handleXenditWebhook($request->all(), $callbackToken);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'message' => 'Webhook Xendit diproses.',
            'order_id' => $payment->external_order_id,
            'status' => $payment->status,
        ]);
    }
}
