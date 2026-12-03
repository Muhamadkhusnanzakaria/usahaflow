<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->unique()->sentence(3),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-####-??')),
            'description' => fake()->optional()->paragraph(),
            'type' => ProductType::Product,
            'unit' => 'pcs',
            'price' => number_format(fake()->randomFloat(2, 10000, 1000000), 2, '.', ''),
            'cost_price' => null,
            'track_stock' => true,
            'stock_quantity' => '0.000',
            'is_active' => true,
            'created_by' => null,
        ];
    }

    public function service(): static
    {
        return $this->state(fn (): array => [
            'type' => ProductType::Service,
            'unit' => 'jasa',
            'track_stock' => false,
            'stock_quantity' => '0.000',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    public function withStock(string $quantity): static
    {
        return $this->state(fn (): array => [
            'track_stock' => true,
            'stock_quantity' => $quantity,
        ]);
    }
}
