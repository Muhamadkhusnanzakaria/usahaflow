<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Issue a draft invoice: freeze it for editing, stamp the issue date, and
 * require a positive total and a due date that does not precede it.
 */
final class IssueInvoiceAction
{
    public function execute(Invoice $invoice, ?string $issueDate = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $issueDate): Invoice {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            if ($invoice->status !== InvoiceStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'hanya invoice berstatus draf yang dapat diterbitkan.',
                ]);
            }

            if (Money::isZero((string) $invoice->total) || Money::isNegative((string) $invoice->total)) {
                throw ValidationException::withMessages([
                    'total' => 'invoice tanpa nilai tidak dapat diterbitkan.',
                ]);
            }

            $issueDate = $issueDate ?? now()->toDateString();

            if ($invoice->due_date !== null && $invoice->due_date->toDateString() < $issueDate) {
                throw ValidationException::withMessages([
                    'due_date' => 'tanggal jatuh tempo tidak boleh mendahului tanggal penerbitan.',
                ]);
            }

            $invoice->forceFill([
                'status' => InvoiceStatus::Issued,
                'issue_date' => $issueDate,
                'public_token' => $invoice->public_token ?? Str::random(64),
            ])->save();

            AuditTrail::record('invoice.issued', $invoice, [
                'issue_date' => $issueDate,
                'total' => $invoice->total,
            ]);

            return $invoice;
        });
    }
}
