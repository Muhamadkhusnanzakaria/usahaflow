<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_a_draft_invoice_with_server_computed_totals(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'PT Andi Kreatif',
            'email' => 'andi@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka 1',
            'city' => 'Bandung',
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), $this->payload($client));

        $invoice = Invoice::withoutGlobalScopes()->latest('id')->firstOrFail();

        $response->assertRedirect(route('invoices.show', $invoice));
        $response->assertSessionHasNoErrors();

        $this->assertSame($workspace->id, $invoice->workspace_id);
        $this->assertSame($client->id, $invoice->client_id);
        $this->assertSame(InvoiceStatus::Draft, $invoice->status);
        $this->assertSame('INV/'.now()->format('Ym').'/0001', $invoice->invoice_number);
        $this->assertNull($invoice->issue_date);
        $this->assertSame('2000000.00', (string) $invoice->subtotal);
        $this->assertSame('220000.00', (string) $invoice->tax_amount);
        $this->assertSame('2220000.00', (string) $invoice->total);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertCount(2, $invoice->items);
        $this->assertSame('1500000.00', (string) $invoice->items[0]->line_total);
        $this->assertSame('500000.00', (string) $invoice->items[1]->line_total);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'invoice.created',
            'subject_type' => $invoice->getMorphClass(),
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_billing_snapshot_is_frozen_and_cannot_be_overridden_by_payload(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Asli Klien',
            'email' => 'asli@example.test',
            'phone' => '0811000000',
            'address' => 'Jl. Asli 10',
            'city' => null,
            'country' => null,
        ]);

        $this->actingAs($user)->post(route('invoices.store'), $this->payload($client, [
            'client_name' => 'Nama Penyusup',
            'client_email' => 'penyusup@example.test',
            'subtotal' => '1.00',
            'total' => '1.00',
            'status' => InvoiceStatus::Paid->value,
            'invoice_number' => 'HACK/0001',
        ]))->assertSessionHasNoErrors();

        $invoice = Invoice::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame('Nama Asli Klien', $invoice->client_name);
        $this->assertSame('asli@example.test', $invoice->client_email);
        $this->assertSame('0811000000', $invoice->client_phone);
        $this->assertSame('Jl. Asli 10', $invoice->client_address);
        $this->assertSame('2220000.00', (string) $invoice->total);
        $this->assertSame(InvoiceStatus::Draft, $invoice->status);
        $this->assertNotSame('HACK/0001', $invoice->invoice_number);

        // Changing the client later must not rewrite the historical snapshot.
        $client->forceFill(['name' => 'Nama Baru Klien', 'email' => 'baru@example.test'])->save();

        $this->assertSame('Nama Asli Klien', $invoice->fresh()->client_name);
        $this->assertSame('asli@example.test', $invoice->fresh()->client_email);
    }

    public function test_invoice_numbers_are_sequential_per_workspace_and_independent_across_workspaces(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)->post(route('invoices.store'), $this->payload($client));
        $this->actingAs($owner)->post(route('invoices.store'), $this->payload($client));

        $numbers = Invoice::withoutGlobalScopes()->orderBy('id')->pluck('invoice_number')->all();

        $this->assertSame([
            'INV/'.now()->format('Ym').'/0001',
            'INV/'.now()->format('Ym').'/0002',
        ], $numbers);

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        $otherClient = Client::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $this->actingAs($otherOwner)->post(route('invoices.store'), $this->payload($otherClient));

        $this->assertDatabaseHas('invoices', [
            'workspace_id' => $otherWorkspace->id,
            'invoice_number' => 'INV/'.now()->format('Ym').'/0001',
        ]);
    }

    public function test_updating_a_draft_replaces_items_and_recomputes_totals(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Lama', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), $this->payload($client, [
                'tax_rate' => '0',
                'items' => [
                    ['description' => 'Konsultasi', 'quantity' => '3', 'unit_price' => '333333.33'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $invoice->refresh();

        $this->assertCount(1, $invoice->items);
        $this->assertSame('Konsultasi', $invoice->items[0]->description);
        $this->assertSame('999999.99', (string) $invoice->items[0]->line_total);
        $this->assertSame('999999.99', (string) $invoice->subtotal);
        $this->assertSame('0.00', (string) $invoice->tax_amount);
        $this->assertSame('999999.99', (string) $invoice->total);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'invoice.updated',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_issued_invoices_are_immutable_through_http_actions(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '750000.00']])
            ->create();

        $this->actingAs($user)->get(route('invoices.edit', $invoice))->assertForbidden();
        $this->actingAs($user)->put(route('invoices.update', $invoice), $this->payload($client))->assertForbidden();
        $this->actingAs($user)->delete(route('invoices.destroy', $invoice))->assertForbidden();
        $this->actingAs($user)->post(route('invoices.issue', $invoice))->assertForbidden();

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertNull($invoice->deleted_at);
    }

    public function test_issuing_a_draft_sets_issue_date_and_records_an_audit_entry(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create();

        $this->actingAs($user)
            ->post(route('invoices.issue', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHasNoErrors();

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertSame(now()->toDateString(), $invoice->issue_date->toDateString());

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'invoice.issued',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_an_invoice_without_value_cannot_be_issued(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()->forClient($client)->create();

        $this->actingAs($user)
            ->post(route('invoices.issue', $invoice))
            ->assertSessionHasErrors('total');

        $this->assertSame(InvoiceStatus::Draft, $invoice->fresh()->status);
    }

    public function test_an_invoice_cannot_be_issued_with_a_due_date_before_the_issue_date(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create(['due_date' => now()->subDay()->toDateString()]);

        $this->actingAs($user)
            ->post(route('invoices.issue', $invoice))
            ->assertSessionHasErrors('due_date');

        $this->assertSame(InvoiceStatus::Draft, $invoice->fresh()->status);
    }

    public function test_deleting_a_draft_soft_deletes_it_and_records_an_audit_entry(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create();

        $this->actingAs($user)
            ->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'invoice.deleted',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_store_validates_items_client_ownership_and_decimal_precision(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignClient = Client::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $this->actingAs($user)
            ->post(route('invoices.store'), $this->payload($client, ['items' => []]))
            ->assertSessionHasErrors('items');

        $this->actingAs($user)
            ->post(route('invoices.store'), $this->payload($client, [
                'client_id' => $foreignClient->id,
            ]))
            ->assertSessionHasErrors('client_id');

        $this->actingAs($user)
            ->post(route('invoices.store'), $this->payload($client, [
                'items' => [
                    ['description' => 'Jasa', 'quantity' => '1.2345', 'unit_price' => '100000.00'],
                ],
            ]))
            ->assertSessionHasErrors('items.0.quantity');

        $this->actingAs($user)
            ->post(route('invoices.store'), $this->payload($client, [
                'items' => [
                    ['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.999'],
                ],
            ]))
            ->assertSessionHasErrors('items.0.unit_price');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_members_cannot_create_or_modify_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $member = User::factory()->create([
            'current_workspace_id' => $workspace->id,
        ]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $invoice = Invoice::factory()->forClient($client)->create();

        $this->actingAs($member)->get(route('invoices.index'))->assertOk();
        $this->actingAs($member)->get(route('invoices.create'))->assertForbidden();
        $this->actingAs($member)->post(route('invoices.store'), $this->payload($client))->assertForbidden();
        $this->actingAs($member)->get(route('invoices.edit', $invoice))->assertForbidden();
        $this->actingAs($member)->delete(route('invoices.destroy', $invoice))->assertForbidden();
    }

    public function test_create_edit_show_and_dashboard_pages_render_finance_data(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'PT Render']);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Item Draf', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $this->actingAs($user)->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Tambah invoice')
            ->assertSee('PT Render');

        $this->actingAs($user)->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('Item Draf');

        $this->actingAs($user)->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Invoice terbaru')
            ->assertSee($invoice->invoice_number);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Client $client, array $overrides = []): array
    {
        return array_merge([
            'client_id' => $client->id,
            'tax_rate' => '11',
            'due_date' => now()->addDays(14)->toDateString(),
            'notes' => 'Pembayaran melalui transfer bank.',
            'items' => [
                ['description' => 'Desain', 'quantity' => '1', 'unit_price' => '1500000.00'],
                ['description' => 'Hosting', 'quantity' => '2', 'unit_price' => '250000.00'],
            ],
        ], $overrides);
    }
}
