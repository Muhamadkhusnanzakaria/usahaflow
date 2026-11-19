<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = (string) fake()->numberBetween(1, 10);
        $unitPrice = (string) fake()->numberBetween(50_000, 5_000_000);

        return [
            'description' => fake()->sentence(3),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => Money::mul($quantity, $unitPrice),
            'sort_order' => 0,
        ];
    }
}
