<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Sale;
use App\Support\AuditTrail;
use App\Support\WorkspaceEntitlements;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turn one sale into a draft invoice through the shared invoice writer, then
 * link the invoice back to the sale. One sale can only be invoiced once.
 */
final class CreateInvoiceFromSaleAction
{
    public function __construct(private CreateDraftInvoiceAction $invoices) {}

    public function execute(Sale $sale, int $createdBy): Invoice
    {
        return DB::transaction(function () use ($sale, $createdBy): Invoice {
            $locked = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isVoided()) {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan yang sudah dibatalkan tidak dapat dibuatkan invoice.',
                ]);
            }

            if ($locked->hasInvoice()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Penjualan ini sudah memiliki invoice.',
                ]);
            }

            if ($locked->client_id === null) {
                throw ValidationException::withMessages([
                    'client_id' => 'Pilih klien pada penjualan sebelum membuat invoice.',
                ]);
            }

            $workspace = $locked->workspace()->firstOrFail();

            WorkspaceEntitlements::for($workspace)->ensureWithinLimit('invoices_per_month');

            $client = Client::query()->findOrFail($locked->client_id);

            $items = $locked->items()
                ->get()
                ->map(static fn ($item): array => [
                    'description' => $item->description,
                    'quantity' => (string) $item->quantity,
                    'unit_price' => (string) $item->unit_price,
                ])
                ->all();

            $notes = collect([$locked->notes, 'Dibuat dari penjualan '.$locked->sale_number])
                ->filter(static fn (?string $value): bool => $value !== null && trim($value) !== '')
                ->implode("\n\n");

            $invoice = $this->invoices->execute(
                $workspace,
                $client,
                [
                    'due_date' => null,
                    'tax_rate' => (string) $locked->tax_rate,
                    'notes' => $notes !== '' ? $notes : null,
                    'items' => $items,
                ],
                $createdBy,
            );

            $locked->forceFill(['invoice_id' => $invoice->getKey()])->save();
            $sale->setAttribute('invoice_id', $invoice->getKey());

            AuditTrail::record('sale.invoiced', $locked, [
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->invoice_number,
            ]);

            return $invoice;
        });
    }
}
