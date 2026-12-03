<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Sale;

/**
 * Recompute a document's subtotal, tax, and total from its stored line items
 * using exact decimal arithmetic. Invoices and sales share this path so their
 * money rules never drift apart. Never trust a client-side total.
 */
final class DocumentTotals
{
    public static function recalculate(Invoice|Sale $document): void
    {
        $subtotal = '0.00';

        foreach ($document->items()->get() as $item) {
            $subtotal = Money::add($subtotal, (string) $item->line_total);
        }

        $taxRate = (string) ($document->tax_rate ?? '0');
        $taxAmount = Money::percent($subtotal, $taxRate);

        $document->forceFill([
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => Money::add($subtotal, $taxAmount),
        ])->save();
    }
}
