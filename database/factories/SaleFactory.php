<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Sale;
use App\Models\Workspace;
use App\Support\SaleWriter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Definition creates the sale shell only — line items are attached with
     * `withItems()` so totals stay consistent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'client_id' => null,
            'invoice_id' => null,
            'sale_number' => 'SAL/'.now()->format('Ym').'/'.fake()->unique()->numberBetween(1, 999999),
            'sale_date' => now()->toDateString(),
            'notes' => null,
            'subtotal' => '0.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'total' => '0.00',
            'created_by' => null,
        ];
    }

    /**
     * Attach items and recompute totals from them.
     *
     * @param  array<int, array{product_id?: int|null, description?: string, unit?: string, quantity: string|int|float, unit_price: string|int|float, cost_price?: string|int|float|null}>  $items
     */
    public function withItems(array $items): static
    {
        return $this->afterCreating(function (Sale $sale) use ($items): void {
            $lines = [];

            foreach (array_values($items) as $item) {
                $lines[] = [
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'] ?? fake()->sentence(3),
                    'unit' => $item['unit'] ?? 'pcs',
                    'quantity' => (string) $item['quantity'],
                    'unit_price' => (string) $item['unit_price'],
                    'cost_price' => isset($item['cost_price']) ? (string) $item['cost_price'] : null,
                ];
            }

            SaleWriter::replaceItems($sale, $lines);
        });
    }

    /**
     * Bind the sale to an explicit client (and its workspace).
     */
    public function forClient(Client $client): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $client->workspace_id,
            'client_id' => $client->getKey(),
        ]);
    }
}
