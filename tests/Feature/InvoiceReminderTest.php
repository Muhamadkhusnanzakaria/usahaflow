<?php

namespace Tests\Feature;

use App\Enums\InvoiceReminderKind;
use App\Enums\InvoiceStatus;
use App\Mail\InvoiceReminderMail;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvoiceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_upcoming_invoice_gets_a_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $workspace = $this->workspace();
        $invoice = $this->issuedInvoice($workspace, Carbon::parse('2026-12-04'));
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertSent(InvoiceReminderMail::class, function (InvoiceReminderMail $mail) use ($invoice): bool {
            return $mail->invoice->is($invoice)
                && $mail->kind === InvoiceReminderKind::Upcoming
                && $mail->hasTo('klien@example.test');
        });

        $reloaded = $this->reload($invoice);

        $this->assertNotNull($reloaded->last_reminder_at);
        $this->assertSame(1, $reloaded->reminder_count);
        $this->assertSame(64, strlen((string) $reloaded->public_token));

        $audit = AuditLog::query()
            ->where('action', 'invoice.reminder_sent')
            ->where('subject_id', $invoice->getKey())
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame('klien@example.test', $audit->properties['recipient']);
        $this->assertSame('upcoming', $audit->properties['kind']);
    }

    public function test_invoice_due_today_gets_a_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $invoice = $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'));
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertSent(InvoiceReminderMail::class, fn (InvoiceReminderMail $mail): bool => $mail->invoice->is($invoice)
            && $mail->kind === InvoiceReminderKind::Due);
    }

    public function test_overdue_invoice_on_the_interval_gets_a_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $invoice = $this->issuedInvoice($workspace, Carbon::parse('2026-12-03'));
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertSent(InvoiceReminderMail::class, fn (InvoiceReminderMail $mail): bool => $mail->invoice->is($invoice)
            && $mail->kind === InvoiceReminderKind::Overdue);
    }

    public function test_invoices_outside_the_reminder_window_are_skipped(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $this->issuedInvoice($workspace, Carbon::parse('2026-12-15'));
        $this->issuedInvoice($workspace, Carbon::parse('2026-12-09'), [], 'kedua@example.test');
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_reminder_is_not_sent_twice_on_the_same_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'));
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();
        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertSentOnce(InvoiceReminderMail::class);
    }

    public function test_reminder_is_sent_again_after_the_overdue_interval(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $workspace = $this->workspace();
        $invoice = $this->issuedInvoice($workspace, Carbon::parse('2026-12-04'));
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        $this->travelTo(Carbon::parse('2026-12-11 09:00:00'));

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        $this->assertSame(2, $this->reload($invoice)->reminder_count);
        Mail::assertSentCount(2);
    }

    public function test_partially_paid_invoice_gets_a_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->paid('100000.00')
            ->state(['due_date' => Carbon::parse('2026-12-10')->toDateString()])
            ->create();

        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        $this->assertSame(InvoiceStatus::PartiallyPaid, $this->reload($invoice)->status);
        Mail::assertSent(InvoiceReminderMail::class, fn (InvoiceReminderMail $mail): bool => $mail->invoice->is($invoice));
    }

    public function test_paid_draft_and_deleted_invoices_are_skipped(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->paid('250000.00')
            ->state(['due_date' => Carbon::parse('2026-12-10')->toDateString()])
            ->create();

        Invoice::factory()
            ->forClient($client)
            ->state(['due_date' => Carbon::parse('2026-12-10')->toDateString()])
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();

        $deleted = $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'));
        $deleted->delete();

        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_invoice_without_client_email_is_skipped(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'), ['client_email' => null]);
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_dry_run_does_not_send_or_mark_the_invoice(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $invoice = $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'));
        Mail::fake();

        $this->artisan('invoices:send-reminders', ['--dry-run' => true])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($this->reload($invoice)->last_reminder_at);
    }

    public function test_reminders_can_be_disabled(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $workspace = $this->workspace();
        $this->issuedInvoice($workspace, Carbon::parse('2026-12-10'));
        Mail::fake();

        config(['invoices.reminders.enabled' => false]);

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    private function workspace(): Workspace
    {
        return $this->createWorkspaceFor(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function issuedInvoice(Workspace $workspace, Carbon $dueDate, array $overrides = [], string $clientEmail = 'klien@example.test'): Invoice
    {
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => $clientEmail,
        ]);

        return Invoice::factory()
            ->forClient($client)
            ->issued()
            ->state(array_merge(['due_date' => $dueDate->toDateString()], $overrides))
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();
    }

    private function reload(Invoice $invoice): Invoice
    {
        return Invoice::query()->withoutGlobalScopes()->findOrFail($invoice->getKey());
    }
}
