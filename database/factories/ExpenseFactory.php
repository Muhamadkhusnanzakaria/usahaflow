<?php

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'category' => fake()->randomElement(ExpenseCategory::cases()),
            'description' => fake()->sentence(4),
            'amount' => number_format(fake()->randomFloat(2, 10000, 5000000), 2, '.', ''),
            'expense_date' => now()->toDateString(),
            'notes' => null,
            'created_by' => null,
        ];
    }

    public function forCategory(ExpenseCategory $category): static
    {
        return $this->state(fn (): array => [
            'category' => $category,
        ]);
    }
}
