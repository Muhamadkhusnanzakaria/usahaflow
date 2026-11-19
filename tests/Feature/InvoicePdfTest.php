<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_download_the_invoice_as_pdf(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'PT Contoh']);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([
                ['description' => 'Jasa desain', 'quantity' => '1', 'unit_price' => '750000.00'],
                ['description' => 'Hosting', 'quantity' => '12', 'unit_price' => '25000.00'],
            ])
            ->create();

        $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());

        $disposition = (string) $response->headers->get('content-disposition');

        $this->assertStringContainsString(
            str_replace('/', '-', $invoice->invoice_number).'.pdf',
            $disposition,
        );
    }

    public function test_members_can_download_invoice_pdf(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pdf_of_another_workspace_invoice_is_not_found(): void
    {
        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        $otherClient = Client::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $foreign = Invoice::factory()
            ->forClient($otherClient)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)->get(route('invoices.pdf', $foreign))->assertNotFound();
    }
}
