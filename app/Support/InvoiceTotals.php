<?php

namespace App\Support;

use App\Models\Invoice;

/**
 * Recompute an invoice's subtotal, tax, and total from its stored line items.
 * The shared calculation lives in DocumentTotals so sales use the same rules.
 */
final class InvoiceTotals
{
    public static function recalculate(Invoice $invoice): void
    {
        DocumentTotals::recalculate($invoice);
    }
}
