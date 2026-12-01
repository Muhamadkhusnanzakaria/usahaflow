<?php

namespace App\Actions;

use App\Enums\PlatformInvoiceStatus;
use App\Models\PlatformInvoice;
use App\Models\User;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\PlatformInvoiceNumberGenerator;
use Illuminate\Support\Facades\DB;

final class CreatePlatformInvoice
{
    /**
     * Create a manual invoice for a workspace subscription. The number is
     * generated server-side and the invoice starts as issued.
     *
     * @param  array{amount: string|int|float, issue_date?: string|null, due_date?: string|null, period_start?: string|null, period_end?: string|null, notes?: string|null}  $data
     */
    public function handle(Workspace $workspace, array $data, User $admin): PlatformInvoice
    {
        return DB::transaction(function () use ($workspace, $data, $admin): PlatformInvoice {
            $subscription = $workspace->subscription()->with('plan')->first();

            $invoice = PlatformInvoice::query()->create([
                'workspace_id' => $workspace->getKey(),
                'subscription_id' => $subscription?->getKey(),
                'number' => PlatformInvoiceNumberGenerator::next(),
                'status' => PlatformInvoiceStatus::Issued,
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->addDays(7)->toDateString(),
                'period_start' => $data['period_start'] ?? null,
                'period_end' => $data['period_end'] ?? null,
                'amount' => $data['amount'],
                'currency' => config('billing.currency', 'IDR'),
                'notes' => $data['notes'] ?? null,
                'created_by' => $admin->getKey(),
            ]);

            AuditTrail::record('platform_invoice.created', $invoice, [
                'amount' => $invoice->amount,
                'workspace_id' => $workspace->getKey(),
            ]);

            return $invoice;
        });
    }
}
