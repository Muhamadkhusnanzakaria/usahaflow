<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Scopes\WorkspaceScope;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;

/**
 * Remove a recorded payment (soft delete) and recalculate the invoice's paid
 * amount and automatic status inside one transaction.
 */
final class DeleteInvoicePaymentAction
{
    public function execute(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $invoice = $payment->invoice()
                ->withoutGlobalScope(WorkspaceScope::class)
                ->firstOrFail();

            $amount = $payment->amount;
            $paymentId = $payment->getKey();

            $payment->delete();

            $invoice->recalculatePaymentState();

            AuditTrail::record('invoice.payment_deleted', $invoice, [
                'payment_id' => $paymentId,
                'amount' => $amount,
            ]);
        });
    }
}
