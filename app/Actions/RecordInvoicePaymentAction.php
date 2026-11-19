<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Record a manual payment against an issued invoice. The invoice row is
 * locked for update inside the transaction, the amount may never exceed the
 * remaining balance, and the invoice status follows the paid total
 * automatically (issued → partially_paid → paid).
 */
final class RecordInvoicePaymentAction
{
    /**
     * @param  array{amount: string, paid_at: string, method: string|PaymentMethod, reference?: ?string, notes?: ?string}  $data
     */
    public function execute(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            if (! $invoice->status->isPayable()) {
                throw ValidationException::withMessages([
                    'status' => $invoice->isDraft()
                        ? 'pembayaran hanya dapat dicatat pada invoice yang sudah diterbitkan.'
                        : 'invoice ini sudah lunas dan tidak dapat menerima pembayaran lagi.',
                ]);
            }

            $amount = Money::round((string) $data['amount']);

            if (Money::isPositive(Money::sub($amount, $invoice->balanceDue()))) {
                throw ValidationException::withMessages([
                    'amount' => 'nominal pembayaran melebihi sisa tagihan.',
                ]);
            }

            $method = $data['method'] instanceof PaymentMethod
                ? $data['method']
                : PaymentMethod::from((string) $data['method']);

            $payment = $invoice->payments()->create([
                'workspace_id' => $invoice->workspace_id,
                'amount' => $amount,
                'paid_at' => (string) $data['paid_at'],
                'method' => $method,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
            ]);

            $invoice->recalculatePaymentState();

            AuditTrail::record('invoice.payment_recorded', $invoice, [
                'payment_id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method->value,
                'paid_at' => $payment->paid_at->toDateString(),
            ]);

            return $payment;
        });
    }
}
