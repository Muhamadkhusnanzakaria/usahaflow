<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_marks_the_invoice_partially_paid_and_updates_the_balance(): void
    {
        [$user, $workspace, $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('400000.00'))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHasNoErrors();

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->status);
        $this->assertSame('400000.00', (string) $invoice->paid_amount);
        $this->assertSame('600000.00', $invoice->balanceDue());

        $payment = Payment::withoutGlobalScopes()->where('invoice_id', $invoice->id)->firstOrFail();

        $this->assertSame($workspace->id, $payment->workspace_id);
        $this->assertSame('400000.00', (string) $payment->amount);
        $this->assertSame(PaymentMethod::BankTransfer, $payment->method);
        $this->assertSame($user->id, $payment->recorded_by);
        $this->assertSame(now()->toDateString(), $payment->paid_at->toDateString());

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'invoice.payment_recorded',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_paying_the_exact_balance_marks_the_invoice_paid(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('400000.00'));
        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('600000.00'));

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('1000000.00', (string) $invoice->paid_amount);
        $this->assertSame('0.00', $invoice->balanceDue());
    }

    public function test_overpayment_is_rejected_and_leaves_the_invoice_untouched(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('1000000.01'))
            ->assertSessionHasErrors('amount');

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_a_draft_invoice_cannot_accept_payments(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '1000000.00']])
            ->create();

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('500000.00'))
            ->assertSessionHasErrors('status');

        $this->assertSame(InvoiceStatus::Draft, $invoice->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_a_fully_paid_invoice_rejects_further_payments(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('500000.00');

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('500000.00'));

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('1.00'))
            ->assertSessionHasErrors('status');

        $this->assertSame('500000.00', (string) $invoice->fresh()->paid_amount);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_deleting_one_payment_recalculates_status_and_balance(): void
    {
        [$user, $workspace, $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('400000.00'));
        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('600000.00'));

        $first = Payment::withoutGlobalScopes()->orderBy('id')->firstOrFail();

        $this->actingAs($user)
            ->delete(route('payments.destroy', $first))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHasNoErrors();

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->status);
        $this->assertSame('600000.00', (string) $invoice->paid_amount);
        $this->assertSame('400000.00', $invoice->balanceDue());
        $this->assertSoftDeleted('payments', ['id' => $first->id]);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'invoice.payment_deleted',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_deleting_the_only_payment_returns_the_invoice_to_issued(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('250000.00');

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('250000.00'));

        $payment = Payment::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($user)->delete(route('payments.destroy', $payment));

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertSame('250000.00', $invoice->balanceDue());
    }

    public function test_multiple_payments_sum_exactly_with_decimal_amounts(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('333333.33'));
        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('333333.33'));

        $this->assertSame('666666.66', (string) $invoice->fresh()->paid_amount);
        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->fresh()->status);

        $this->actingAs($user)->post(route('invoices.payments.store', $invoice), $this->paymentPayload('333333.34'));

        $invoice->refresh();

        $this->assertSame('1000000.00', (string) $invoice->paid_amount);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('0.00', $invoice->balanceDue());
    }

    public function test_payment_payload_is_validated(): void
    {
        [$user, , $invoice] = $this->issuedInvoice('1000000.00');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('abc'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('0'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('100.999'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('100000.00', [
                'paid_at' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('paid_at');

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('100000.00', [
                'method' => 'bitcoin',
            ]))
            ->assertSessionHasErrors('method');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_members_can_view_payments_but_cannot_record_or_delete_them(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create();

        $payment = Payment::factory()->forInvoice($invoice)->create(['amount' => '100000.00']);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('invoices.show', $invoice))->assertOk();

        $this->actingAs($member)
            ->post(route('invoices.payments.store', $invoice), $this->paymentPayload('100000.00'))
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('payments.destroy', $payment))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Workspace, 2: Invoice}
     */
    private function issuedInvoice(string $unitPrice): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => $unitPrice]])
            ->create();

        return [$user, $workspace, $invoice];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPayload(string $amount, array $overrides = []): array
    {
        return array_merge([
            'amount' => $amount,
            'paid_at' => now()->toDateString(),
            'method' => PaymentMethod::BankTransfer->value,
            'reference' => 'TRF-001',
            'notes' => 'Pembayaran manual.',
        ], $overrides);
    }
}
