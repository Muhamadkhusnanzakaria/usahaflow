<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $invoice = Invoice::factory()->issued()->withItems([
            ['quantity' => '1', 'unit_price' => fake()->numberBetween(500_000, 2_000_000)],
        ]);

        return [
            'workspace_id' => Workspace::factory(),
            'invoice_id' => $invoice,
            'amount' => (string) fake()->numberBetween(100_000, 1_000_000),
            'paid_at' => now()->toDateString(),
            'method' => PaymentMethod::BankTransfer,
            'reference' => fake()->optional()->bothify('REF-####'),
            'notes' => fake()->optional()->sentence(),
            'recorded_by' => null,
        ];
    }

    /**
     * Bind the payment to an explicit invoice and inherit its workspace.
     */
    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $invoice->workspace_id,
            'invoice_id' => $invoice->getKey(),
        ]);
    }
}
