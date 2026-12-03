<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\InvoiceNumberGenerator;
use App\Support\InvoiceWriter;
use Illuminate\Support\Facades\DB;

/**
 * Create a draft invoice with its number, billing snapshot, items, and totals
 * in one transaction. Number and status are server-owned; callers never supply
 * them.
 */
final class CreateDraftInvoiceAction
{
    /**
     * @param  array{due_date?: string|null, tax_rate?: string|null, notes?: string|null, items: list<array{description: string, quantity: string, unit_price: string}>}  $data
     */
    public function execute(Workspace $workspace, Client $client, array $data, int $createdBy): Invoice
    {
        return DB::transaction(function () use ($workspace, $client, $data, $createdBy): Invoice {
            $invoice = new Invoice([
                'workspace_id' => $workspace->getKey(),
                'client_id' => $client->getKey(),
                'due_date' => $data['due_date'] ?? null,
                'tax_rate' => $data['tax_rate'] ?? '0',
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            $invoice->forceFill([
                'invoice_number' => InvoiceNumberGenerator::next((int) $workspace->getKey()),
                'status' => InvoiceStatus::Draft,
            ]);

            InvoiceWriter::applySnapshot($invoice, $client);
            $invoice->save();

            InvoiceWriter::replaceItems($invoice, $data['items']);

            AuditTrail::record('invoice.created', $invoice, [
                'total' => $invoice->total,
                'items_count' => $invoice->items()->count(),
            ]);

            return $invoice;
        });
    }
}
