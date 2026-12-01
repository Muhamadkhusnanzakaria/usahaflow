<?php

namespace App\Actions;

use App\Enums\PlatformInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformInvoice;
use App\Models\WorkspaceSubscription;
use App\Support\AuditTrail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class MarkPlatformInvoicePaid
{
    /**
     * Mark a platform invoice as paid and, when the invoice carries a billing
     * period, extend the workspace subscription through that period.
     */
    public function handle(PlatformInvoice $invoice): PlatformInvoice
    {
        return DB::transaction(function () use ($invoice): PlatformInvoice {
            if ($invoice->isPaid()) {
                return $invoice;
            }

            $invoice->forceFill([
                'status' => PlatformInvoiceStatus::Paid,
                'paid_at' => now(),
            ])->save();

            $subscription = $invoice->subscription
                ?? WorkspaceSubscription::query()->where('workspace_id', $invoice->workspace_id)->first();

            if ($subscription instanceof WorkspaceSubscription && $invoice->period_end !== null) {
                $periodEnd = Carbon::instance($invoice->period_end)->endOfDay();
                $currentEnd = $subscription->current_period_end;

                if ($currentEnd === null || $periodEnd->greaterThan($currentEnd)) {
                    $subscription->forceFill([
                        'status' => SubscriptionStatus::Active,
                        'current_period_start' => $invoice->period_start?->copy()->startOfDay()
                            ?? $subscription->current_period_start
                            ?? now(),
                        'current_period_end' => $periodEnd,
                        'canceled_at' => null,
                    ])->save();
                }
            }

            AuditTrail::record('platform_invoice.paid', $invoice, [
                'amount' => $invoice->amount,
                'workspace_id' => $invoice->workspace_id,
            ]);

            return $invoice->refresh();
        });
    }
}
