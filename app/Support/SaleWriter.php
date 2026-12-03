<?php

namespace App\Support;

use App\Models\Sale;

/**
 * Shared sale write helpers. Line items are replaced and totals are recomputed
 * in one place so the create form, actions, and factories store identical data.
 */
final class SaleWriter
{
    /**
     * Replace the sale items and recompute subtotal, tax, and total using exact
     * decimal arithmetic.
     *
     * @param  array<int, array{product_id: int|null, description: string, unit: string, quantity: string, unit_price: string}>  $items
     */
    public static function replaceItems(Sale $sale, array $items): void
    {
        $sale->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quantity = Money::round((string) $item['quantity'], 3);
            $unitPrice = Money::round((string) $item['unit_price']);

            $sale->items()->create([
                'product_id' => $item['product_id'],
                'description' => $item['description'],
                'unit' => $item['unit'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => Money::mul($quantity, $unitPrice),
                'sort_order' => $index,
            ]);
        }

        DocumentTotals::recalculate($sale);
    }
}
