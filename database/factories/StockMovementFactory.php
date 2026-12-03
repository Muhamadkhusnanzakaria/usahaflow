<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::factory()->create();

        return [
            'workspace_id' => $product->workspace_id,
            'product_id' => $product->getKey(),
            'type' => StockMovementType::In,
            'quantity' => '1.000',
            'stock_before' => '0.000',
            'stock_after' => '1.000',
            'note' => null,
            'reference_type' => null,
            'reference_id' => null,
            'created_by' => null,
        ];
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $product->workspace_id,
            'product_id' => $product->getKey(),
        ]);
    }
}
