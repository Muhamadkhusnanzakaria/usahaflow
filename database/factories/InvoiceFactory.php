<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Workspace;
use App\Support\InvoiceTotals;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Definition creates the invoice shell only — line items are attached
     * with `withItems()` so totals stay consistent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $client = Client::factory()->create();

        return [
            'workspace_id' => $client->workspace_id,
            'client_id' => $client->getKey(),
            'invoice_number' => 'INV/'.now()->format('Ym').'/'.fake()->unique()->numberBetween(1, 999999),
            'status' => InvoiceStatus::Draft,
            'issue_date' => null,
            'due_date' => now()->addDays(14)->toDateString(),
            'client_name' => $client->name,
            'client_email' => $client->email,
            'client_phone' => $client->phone,
            'client_address' => $client->address,
            'notes' => fake()->optional()->sentence(),
            'tax_rate' => '0.00',
            'created_by' => null,
        ];
    }

    /**
     * Attach items and recompute totals from them. Quantities/prices may be
     * passed explicitly to test rounding behaviour.
     *
     * @param  array<int, array{description?: string, quantity: string|int|float, unit_price: string|int|float}>  $items
     */
    public function withItems(array $items): static
    {
        return $this->afterCreating(function (Invoice $invoice) use ($items): void {
            foreach (array_values($items) as $index => $item) {
                $quantity = (string) $item['quantity'];
                $unitPrice = (string) $item['unit_price'];

                $invoice->items()->create([
                    'description' => $item['description'] ?? fake()->sentence(3),
                    'quantity' => Money::round($quantity, 3),
                    'unit_price' => Money::round($unitPrice),
                    'line_total' => Money::mul($quantity, $unitPrice),
                    'sort_order' => $index,
                ]);
            }

            InvoiceTotals::recalculate($invoice);
        });
    }

    /**
     * Force the invoice into the issued state with an issue date.
     */
    public function issued(): static
    {
        return $this->state(fn (): array => [
            'status' => InvoiceStatus::Issued,
            'issue_date' => now()->toDateString(),
        ])->afterCreating(function (Invoice $invoice): void {
            InvoiceTotals::recalculate($invoice);
        });
    }

    /**
     * Issue the invoice and attach payments to reach a specific paid amount.
     */
    public function paid(string $amount): static
    {
        return $this->afterCreating(function (Invoice $invoice) use ($amount): void {
            $invoice->forceFill(['status' => InvoiceStatus::Issued, 'issue_date' => now()])->save();
            InvoiceTotals::recalculate($invoice);

            $invoice->payments()->create([
                'workspace_id' => $invoice->workspace_id,
                'amount' => $amount,
                'paid_at' => now()->toDateString(),
                'method' => PaymentMethod::BankTransfer,
            ]);

            $invoice->recalculatePaymentState();
        });
    }

    /**
     * Bind the invoice to an explicit client (and its workspace).
     */
    public function forClient(Client $client): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $client->workspace_id,
            'client_id' => $client->getKey(),
            'client_name' => $client->name,
            'client_email' => $client->email,
            'client_phone' => $client->phone,
            'client_address' => $client->address,
        ]);
    }
}
