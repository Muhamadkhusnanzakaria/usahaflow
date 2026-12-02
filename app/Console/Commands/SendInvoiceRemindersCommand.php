<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceReminderMail;
use App\Models\Invoice;
use App\Models\Scopes\WorkspaceScope;
use App\Support\AuditTrail;
use App\Support\InvoiceReminderSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendInvoiceRemindersCommand extends Command
{
    protected $signature = 'invoices:send-reminders {--dry-run : Tampilkan invoice yang akan diingatkan tanpa mengirim}';

    protected $description = 'Send due-date reminders for issued and partially paid invoices';

    public function handle(): int
    {
        if (! config('invoices.reminders.enabled')) {
            $this->info('Pengingat invoice dinonaktifkan.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $today = now();
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        Invoice::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->with('workspace')
            ->whereIn('status', InvoiceStatus::payableStates())
            ->whereNotNull('due_date')
            ->whereNotNull('client_email')
            ->where('client_email', '!=', '')
            ->where(fn ($query) => $query
                ->whereNull('last_reminder_at')
                ->orWhere('last_reminder_at', '<', $today->copy()->startOfDay()))
            ->chunkById(100, function ($invoices) use ($dryRun, $today, &$sent, &$skipped, &$failed): void {
                foreach ($invoices as $invoice) {
                    $kind = InvoiceReminderSchedule::kindFor($invoice, $today);

                    if ($kind === null) {
                        $skipped++;

                        continue;
                    }

                    if ($dryRun) {
                        $this->line("DRY-RUN {$invoice->invoice_number} ({$kind->value}) → {$invoice->client_email}");
                        $sent++;

                        continue;
                    }

                    try {
                        $invoice->ensurePublicToken();
                        Mail::to($invoice->client_email)->send(new InvoiceReminderMail($invoice, $kind));
                    } catch (Throwable $exception) {
                        report($exception);
                        $failed++;

                        continue;
                    }

                    $invoice->forceFill([
                        'last_reminder_at' => now(),
                        'reminder_count' => ((int) $invoice->reminder_count) + 1,
                    ])->save();

                    AuditTrail::record('invoice.reminder_sent', $invoice, [
                        'recipient' => $invoice->client_email,
                        'kind' => $kind->value,
                    ]);

                    $sent++;
                }
            });

        $this->info("Pengingat terkirim: {$sent}, gagal: {$failed}, dilewati: {$skipped}.");

        return self::SUCCESS;
    }
}
