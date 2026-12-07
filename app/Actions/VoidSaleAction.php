<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Void an uninvoiced sale as an append-only correction. The sale keeps its
 * number, items, and totals; tracked stock is restored through the ledger and
 * the cancellation is written to the audit trail. Sales with an invoice or a
 * recorded return must use those documents instead.
 */
final class VoidSaleAction
{
    public function __construct(private RecordStockMovementAction $stockMovements) {}

    public function execute(Sale $sale, int $voidedBy, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $voidedBy, $reason): Sale {
            $locked = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isVoided()) {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan ini sudah dibatalkan.',
                ]);
            }

            if ($locked->hasInvoice()) {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan yang sudah memiliki invoice tidak dapat dibatalkan. Gunakan retur parsial.',
                ]);
            }

            if ($locked->returns()->exists()) {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan yang sudah memiliki retur tidak dapat dibatalkan. Gunakan retur untuk koreksi.',
                ]);
            }

            $items = $locked->items()->get();

            foreach ($items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                $product = Product::query()->find($item->product_id);

                if ($product === null || ! $product->tracksStock()) {
                    continue;
                }

                $this->stockMovements->execute(
                    $product,
                    StockMovementType::In,
                    (string) $item->quantity,
                    'Void penjualan '.$locked->sale_number,
                    $voidedBy,
                    $locked,
                );
            }

            $locked->forceFill([
                'voided_at' => now(),
                'voided_by' => $voidedBy,
                'void_reason' => $reason,
            ])->save();

            AuditTrail::record('sale.voided', $locked, [
                'reason' => $reason,
                'total' => $locked->total,
                'items_count' => $items->count(),
            ]);

            return $locked->refresh();
        });
    }
}
