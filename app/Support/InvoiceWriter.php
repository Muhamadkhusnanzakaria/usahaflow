<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Invoice;

/**
 * Shared invoice write helpers. Snapshotting and item replacement are kept in
 * one place so the create form, the edit form, and CSV imports all produce the
 * same stored data and totals.
 */
final class InvoiceWriter
{
    /**
     * Freeze the client's billing identity onto the invoice.
     */
    public static function applySnapshot(Invoice $invoice, Client $client): void
    {
        $invoice->forceFill([
            'client_name' => $client->name,
            'client_email' => $client->email,
            'client_phone' => $client->phone,
            'client_address' => collect([
                $client->address,
                $client->city,
                $client->country,
            ])->filter()->implode(', '),
        ]);
    }

    /**
     * Replace the invoice items and recompute subtotal, tax, and total using
     * exact decimal arithmetic.
     *
     * @param  array<int, array{description: string, quantity: string, unit_price: string}>  $items
     */
    public static function replaceItems(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quantity = (string) $item['quantity'];
            $unitPrice = (string) $item['unit_price'];

            $invoice->items()->create([
                'description' => $item['description'],
                'quantity' => Money::round($quantity, 3),
                'unit_price' => Money::round($unitPrice),
                'line_total' => Money::mul($quantity, $unitPrice),
                'sort_order' => $index,
            ]);
        }

        InvoiceTotals::recalculate($invoice);
    }
}
