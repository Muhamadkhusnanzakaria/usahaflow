<?php

namespace Database\Factories;

use App\Enums\PlatformInvoiceStatus;
use App\Models\PlatformInvoice;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformInvoice>
 */
class PlatformInvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'subscription_id' => null,
            'number' => 'PLT/'.now()->format('Ym').'/'.fake()->unique()->numberBetween(1, 9999),
            'status' => PlatformInvoiceStatus::Issued,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'amount' => 99000,
            'currency' => config('billing.currency', 'IDR'),
            'notes' => null,
            'paid_at' => null,
            'created_by' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => PlatformInvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
