<?php

namespace App\Http\Controllers;

use App\Actions\DeleteInvoicePaymentAction;
use App\Actions\RecordInvoicePaymentAction;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scopes\WorkspaceScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class InvoicePaymentController extends Controller
{
    /**
     * Record a manual payment against an issued invoice. Balance and status
     * recalculation happen inside the payment action's transaction.
     */
    public function store(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('create', Payment::class);

        app(RecordInvoicePaymentAction::class)->execute($invoice, $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Pembayaran untuk invoice '.$invoice->invoice_number.' berhasil dicatat.');
    }

    /**
     * Remove a recorded payment and recalculate the invoice state.
     */
    public function destroy(Payment $payment): RedirectResponse
    {
        Gate::authorize('delete', $payment);

        $invoiceId = $payment->invoice_id;

        app(DeleteInvoicePaymentAction::class)->execute($payment);

        $invoice = Invoice::withoutGlobalScope(WorkspaceScope::class)->findOrFail($invoiceId);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Pembayaran berhasil dihapus dan saldo invoice diperbarui.');
    }
}
