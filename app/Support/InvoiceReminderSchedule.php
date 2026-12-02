<?php

namespace App\Support;

use App\Enums\InvoiceReminderKind;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Carbon\CarbonInterface;

/**
 * Decide whether an invoice falls inside a reminder window. Windows are
 * deliberate and bounded: shortly before the due date, on the due date, and
 * every N days while overdue. The same-day guard keeps the daily command
 * idempotent when it runs more than once.
 */
final class InvoiceReminderSchedule
{
    public static function kindFor(Invoice $invoice, ?CarbonInterface $today = null): ?InvoiceReminderKind
    {
        if (! in_array($invoice->status, InvoiceStatus::payableStates(), true)) {
            return null;
        }

        if ($invoice->due_date === null) {
            return null;
        }

        if (trim((string) $invoice->client_email) === '') {
            return null;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $due = $invoice->due_date->copy()->startOfDay();

        if ($invoice->last_reminder_at !== null
            && $invoice->last_reminder_at->copy()->startOfDay()->equalTo($today)) {
            return null;
        }

        if ($due->lt($today)) {
            $overdueDays = (int) $due->diffInDays($today);
            $interval = max(1, (int) config('invoices.reminders.overdue_interval_days', 7));

            return $overdueDays % $interval === 0
                ? InvoiceReminderKind::Overdue
                : null;
        }

        $daysBefore = (int) $today->diffInDays($due);

        if ($daysBefore === 0) {
            return InvoiceReminderKind::Due;
        }

        $leadDays = max(0, (int) config('invoices.reminders.days_before', 3));

        return $daysBefore === $leadDays
            ? InvoiceReminderKind::Upcoming
            : null;
    }
}
