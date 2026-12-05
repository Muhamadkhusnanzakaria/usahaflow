<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleReturn>
 */
class SaleReturnFactory extends Factory
{
    /**
     * Definition creates the return shell only. Tests usually exercise the
     * return action so items, totals, and stock movements stay consistent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'sale_id' => Sale::factory(),
            'return_number' => 'RET/'.now()->format('Ym').'/'.fake()->unique()->numberBetween(1, 999999),
            'return_date' => now()->toDateString(),
            'reason' => null,
            'notes' => null,
            'subtotal' => '0.00',
            'total' => '0.00',
            'created_by' => null,
        ];
    }

    /**
     * Bind the return to an explicit sale and its workspace.
     */
    public function forSale(Sale $sale): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $sale->workspace_id,
            'sale_id' => $sale->getKey(),
        ]);
    }
}
