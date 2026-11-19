<?php

namespace App\Support;

use App\Models\Invoice;

/**
 * Recompute an invoice's subtotal, tax, and total from its stored line items
 * using exact decimal arithmetic. Never trust a client-side total.
 */
final class InvoiceTotals
{
    public static function recalculate(Invoice $invoice): void
    {
        $subtotal = '0.00';

        foreach ($invoice->items()->get() as $item) {
            $subtotal = Money::add($subtotal, (string) $item->line_total);
        }

        $taxRate = (string) ($invoice->tax_rate ?? '0');
        $taxAmount = Money::percent($subtotal, $taxRate);

        $invoice->forceFill([
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => Money::add($subtotal, $taxAmount),
        ])->save();
    }
}
