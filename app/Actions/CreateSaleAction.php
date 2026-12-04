<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\SaleNumberGenerator;
use App\Support\SaleWriter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Record a sale as an append-only operational document, snapshot the catalog
 * items, compute totals, and deduct tracked stock — all in one transaction.
 */
final class CreateSaleAction
{
    public function __construct(private RecordStockMovementAction $stockMovements) {}

    /**
     * @param  array{client_id?: int|string|null, sale_date: string, tax_rate?: string|null, notes?: string|null, items: list<array{product_id: int|string, quantity: string}>}  $data
     */
    public function execute(Workspace $workspace, array $data, int $createdBy): Sale
    {
        return DB::transaction(function () use ($workspace, $data, $createdBy): Sale {
            $items = array_values($data['items']);
            $productIds = array_map(static fn (array $item): int => (int) $item['product_id'], $items);

            if (count($productIds) !== count(array_unique($productIds))) {
                throw ValidationException::withMessages([
                    'items' => 'Setiap produk hanya boleh muncul sekali dalam satu penjualan.',
                ]);
            }

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->where('is_active', true)
                ->get()
                ->keyBy(static fn (Product $product): int => (int) $product->getKey());

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu produk tidak ditemukan, nonaktif, atau bukan milik workspace ini.',
                ]);
            }

            $saleDate = Carbon::parse($data['sale_date']);

            $sale = new Sale([
                'workspace_id' => $workspace->getKey(),
                'client_id' => $data['client_id'] ?? null,
                'sale_date' => $saleDate->toDateString(),
                'tax_rate' => $data['tax_rate'] ?? '0',
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            $sale->forceFill([
                'sale_number' => SaleNumberGenerator::next((int) $workspace->getKey(), $saleDate),
            ])->save();

            $lines = [];

            foreach ($items as $item) {
                $product = $products[(int) $item['product_id']];

                $lines[] = [
                    'product_id' => (int) $product->getKey(),
                    'description' => $product->name,
                    'unit' => $product->unit,
                    'quantity' => (string) $item['quantity'],
                    'unit_price' => (string) $product->price,
                    'cost_price' => $product->cost_price !== null ? (string) $product->cost_price : null,
                ];
            }

            SaleWriter::replaceItems($sale, $lines);

            foreach ($lines as $line) {
                $product = $products[$line['product_id']];

                if (! $product->tracksStock()) {
                    continue;
                }

                $this->stockMovements->execute(
                    $product,
                    StockMovementType::Out,
                    $line['quantity'],
                    'Penjualan '.$sale->sale_number,
                    $createdBy,
                    $sale,
                );
            }

            AuditTrail::record('sale.created', $sale, [
                'total' => $sale->total,
                'items_count' => $sale->items()->count(),
            ]);

            return $sale->refresh();
        });
    }
}
