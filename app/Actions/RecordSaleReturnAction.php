<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\Money;
use App\Support\SaleReturnNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Record a partial sale return as an append-only correction document. The
 * return snapshots the original sale lines, restores tracked stock, and keeps
 * its own value. Refunds are handled manually outside this document.
 */
final class RecordSaleReturnAction
{
    public function __construct(private RecordStockMovementAction $stockMovements) {}

    /**
     * @param  array{return_date: string, reason?: string|null, notes?: string|null, items: list<array{sale_item_id: int|string, quantity: string}>}  $data
     */
    public function execute(Sale $sale, Workspace $workspace, array $data, int $createdBy): SaleReturn
    {
        return DB::transaction(function () use ($sale, $workspace, $data, $createdBy): SaleReturn {
            $lockedSale = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->isVoided()) {
                throw ValidationException::withMessages([
                    'items' => 'Penjualan yang sudah dibatalkan tidak dapat diretur.',
                ]);
            }

            $lines = array_values($data['items']);
            $saleItemIds = array_map(static fn (array $line): int => (int) $line['sale_item_id'], $lines);

            if (count($saleItemIds) !== count(array_unique($saleItemIds))) {
                throw ValidationException::withMessages([
                    'items' => 'Setiap item hanya boleh muncul sekali dalam satu retur.',
                ]);
            }

            $saleItems = SaleItem::query()
                ->where('sale_id', $lockedSale->getKey())
                ->whereIn('id', $saleItemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy(static fn (SaleItem $item): int => (int) $item->getKey());

            if ($saleItems->count() !== count($saleItemIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu item bukan bagian dari penjualan ini.',
                ]);
            }

            $alreadyReturned = SaleReturnItem::query()
                ->whereIn('sale_item_id', $saleItemIds)
                ->selectRaw('sale_item_id, COALESCE(SUM(quantity), 0) as returned_quantity')
                ->groupBy('sale_item_id')
                ->pluck('returned_quantity', 'sale_item_id');

            $returnDate = Carbon::parse($data['return_date']);

            $saleReturn = new SaleReturn([
                'workspace_id' => $workspace->getKey(),
                'sale_id' => $lockedSale->getKey(),
                'return_date' => $returnDate->toDateString(),
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            $saleReturn->forceFill([
                'return_number' => SaleReturnNumberGenerator::next((int) $workspace->getKey(), $returnDate),
                'subtotal' => '0.00',
                'total' => '0.00',
            ])->save();

            $subtotal = '0.00';
            $stockLines = [];

            foreach ($lines as $index => $line) {
                /** @var SaleItem $saleItem */
                $saleItem = $saleItems[(int) $line['sale_item_id']];
                $quantity = Money::round((string) $line['quantity'], 3);
                $returned = Money::round((string) ($alreadyReturned[$saleItem->getKey()] ?? '0'), 3);
                $remaining = Money::sub((string) $saleItem->quantity, $returned, 3);

                if (Money::isNegative($quantity, 3) || Money::isZero($quantity, 3)) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah retur harus lebih dari nol.',
                    ]);
                }

                if (Money::compare($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah retur melebihi sisa yang dapat dikembalikan ('.Money::trim($remaining).').',
                    ]);
                }

                $lineTotal = Money::mul($quantity, (string) $saleItem->unit_price);
                $subtotal = Money::add($subtotal, $lineTotal);

                $saleReturn->items()->create([
                    'sale_item_id' => $saleItem->getKey(),
                    'product_id' => $saleItem->product_id,
                    'description' => $saleItem->description,
                    'unit' => $saleItem->unit,
                    'quantity' => $quantity,
                    'unit_price' => (string) $saleItem->unit_price,
                    'cost_price' => $saleItem->cost_price !== null ? (string) $saleItem->cost_price : null,
                    'line_total' => $lineTotal,
                    'sort_order' => $index,
                ]);

                $stockLines[] = [
                    'product_id' => $saleItem->product_id,
                    'quantity' => $quantity,
                ];
            }

            $saleReturn->forceFill([
                'subtotal' => $subtotal,
                'total' => $subtotal,
            ])->save();

            foreach ($stockLines as $line) {
                if ($line['product_id'] === null) {
                    continue;
                }

                $product = Product::query()->find($line['product_id']);

                if ($product === null || ! $product->tracksStock()) {
                    continue;
                }

                $this->stockMovements->execute(
                    $product,
                    StockMovementType::In,
                    $line['quantity'],
                    'Retur '.$saleReturn->return_number,
                    $createdBy,
                    $saleReturn,
                );
            }

            AuditTrail::record('sale_return.created', $saleReturn, [
                'sale_number' => $lockedSale->sale_number,
                'return_number' => $saleReturn->return_number,
                'total' => $saleReturn->total,
                'items_count' => $saleReturn->items()->count(),
            ]);

            return $saleReturn->refresh();
        });
    }
}
