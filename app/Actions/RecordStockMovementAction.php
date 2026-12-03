<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Apply one stock movement and update the product's running quantity inside a
 * lock. The ledger row is append-only and records both sides of the change.
 */
final class RecordStockMovementAction
{
    public function execute(
        Product $product,
        StockMovementType $type,
        string $quantity,
        ?string $note,
        int $createdBy,
        ?Model $reference = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $quantity, $note, $createdBy, $reference): StockMovement {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->tracksStock()) {
                throw ValidationException::withMessages([
                    'quantity' => 'Produk jasa tidak memiliki stok. Ubah tipe produk menjadi Produk untuk mencatat stok.',
                ]);
            }

            $input = Money::round($quantity, 3);

            if ($type !== StockMovementType::Adjustment && Money::isNegative($input, 3)) {
                throw ValidationException::withMessages([
                    'quantity' => 'jumlah harus positif untuk stok masuk atau keluar.',
                ]);
            }

            $delta = $type === StockMovementType::Adjustment
                ? $input
                : Money::mul($input, (string) $type->direction(), 3);

            if (Money::isZero($delta, 3)) {
                throw ValidationException::withMessages([
                    'quantity' => 'jumlah tidak boleh nol.',
                ]);
            }

            $before = Money::round((string) $locked->stock_quantity, 3);
            $after = Money::add($before, $delta, 3);

            if (Money::isNegative($after, 3)) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak boleh negatif. Jumlah keluar melebihi stok tersedia.',
                ]);
            }

            $locked->forceFill(['stock_quantity' => $after])->save();

            $movement = $locked->stockMovements()->create([
                'workspace_id' => $locked->workspace_id,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $createdBy,
            ]);

            AuditTrail::record('product.stock_recorded', $locked, [
                'type' => $type->value,
                'quantity' => $delta,
                'stock_after' => $after,
            ]);

            $product->setAttribute('stock_quantity', $after);

            return $movement;
        });
    }
}
