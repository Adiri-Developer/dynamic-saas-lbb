<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceProofController extends Controller
{
    /**
     * Stream an invoice's payment proof from private storage with tenant authorization.
     */
    public function show(Request $request, int $invoice): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $record = Invoice::withoutGlobalScopes()->findOrFail($invoice);

        if (! $user->is_super_admin && (int) $user->tenant_id !== (int) $record->tenant_id) {
            abort(404);
        }

        abort_if(empty($record->payment_proof_path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($record->payment_proof_path), 404);

        return $disk->response($record->payment_proof_path, basename($record->payment_proof_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
