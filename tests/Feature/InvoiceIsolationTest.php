<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoices_from_another_workspace_are_invisible_and_unreachable(): void
    {
        [$foreignInvoice, $foreignPayment] = $this->foreignInvoice();

        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)->get(route('invoices.show', $foreignInvoice))->assertNotFound();
        $this->actingAs($user)->get(route('invoices.edit', $foreignInvoice))->assertNotFound();
        $this->actingAs($user)->get(route('invoices.pdf', $foreignInvoice))->assertNotFound();

        $this->actingAs($user)->put(route('invoices.update', $foreignInvoice), [])->assertNotFound();
        $this->actingAs($user)->delete(route('invoices.destroy', $foreignInvoice))->assertNotFound();
        $this->actingAs($user)->post(route('invoices.issue', $foreignInvoice))->assertNotFound();

        $this->actingAs($user)
            ->post(route('invoices.payments.store', $foreignInvoice), [
                'amount' => '1.00',
                'paid_at' => now()->toDateString(),
                'method' => PaymentMethod::Cash->value,
            ])
            ->assertNotFound();

        $this->actingAs($user)->delete(route('payments.destroy', $foreignPayment))->assertNotFound();
    }

    public function test_index_only_lists_invoices_of_the_active_workspace(): void
    {
        [$foreignInvoice] = $this->foreignInvoice();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $ownInvoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Milik sendiri', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $response = $this->actingAs($user)->get(route('invoices.index'));

        $response->assertOk();
        $response->assertSee($ownInvoice->invoice_number);
        $response->assertDontSee($foreignInvoice->invoice_number);
    }

    public function test_an_invoice_cannot_reference_a_client_from_another_workspace(): void
    {
        [$foreignInvoice] = $this->foreignInvoice();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'client_id' => $foreignInvoice->client_id,
                'tax_rate' => '0',
                'items' => [
                    ['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00'],
                ],
            ])
            ->assertSessionHasErrors('client_id');

        $this->assertDatabaseMissing('invoices', ['workspace_id' => $workspace->id]);
    }

    public function test_a_payment_cannot_be_deleted_across_workspaces(): void
    {
        [$foreignInvoice, $foreignPayment] = $this->foreignInvoice();

        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)->delete(route('payments.destroy', $foreignPayment))->assertNotFound();

        $this->assertNull($foreignPayment->fresh()->deleted_at);
        $this->assertSame('100000.00', (string) $foreignInvoice->fresh()->paid_amount);
    }

    /**
     * @return array{0: Invoice, 1: Payment}
     */
    private function foreignInvoice(): array
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Rahasia', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create();

        $payment = Payment::factory()->forInvoice($invoice)->create(['amount' => '100000.00']);

        $invoice->recalculatePaymentState();

        return [$invoice, $payment];
    }
}
