<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'plan-'.fake()->unique()->numberBetween(1, 999999),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'price_monthly' => 0,
            'price_yearly' => 0,
            'currency' => config('billing.currency', 'IDR'),
            'limits' => [
                'clients' => 5,
                'projects' => 5,
                'invoices_per_month' => 10,
                'members' => 2,
            ],
            'features' => [],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
