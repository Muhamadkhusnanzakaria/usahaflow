<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class InvoicePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_draft_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $invoice = $this->draftInvoice($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Invoice::class));
        $this->assertTrue($gate->allows('view', $invoice));
        $this->assertTrue($gate->allows('create', Invoice::class));
        $this->assertTrue($gate->allows('update', $invoice));
        $this->assertTrue($gate->allows('delete', $invoice));
        $this->assertTrue($gate->allows('issue', $invoice));
    }

    public function test_admin_can_manage_draft_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $invoice = $this->draftInvoice($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Invoice::class));
        $this->assertTrue($gate->allows('view', $invoice));
        $this->assertTrue($gate->allows('create', Invoice::class));
        $this->assertTrue($gate->allows('update', $invoice));
        $this->assertTrue($gate->allows('delete', $invoice));
        $this->assertTrue($gate->allows('issue', $invoice));
    }

    public function test_members_can_only_view_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $invoice = $this->draftInvoice($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Invoice::class));
        $this->assertTrue($gate->allows('view', $invoice));
        $this->assertFalse($gate->allows('create', Invoice::class));
        $this->assertFalse($gate->allows('update', $invoice));
        $this->assertFalse($gate->allows('delete', $invoice));
        $this->assertFalse($gate->allows('issue', $invoice));
    }

    public function test_issued_invoices_cannot_be_updated_deleted_or_issued_again(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $invoice = Invoice::factory()
            ->forClient(Client::factory()->create(['workspace_id' => $workspace->id]))
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $invoice));
        $this->assertFalse($gate->allows('update', $invoice));
        $this->assertFalse($gate->allows('delete', $invoice));
        $this->assertFalse($gate->allows('issue', $invoice));
    }

    public function test_invoice_of_another_workspace_is_not_accessible(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $foreignOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($foreignOwner);
        $foreignInvoice = $this->draftInvoice($foreignWorkspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignInvoice));
        $this->assertFalse($gate->allows('update', $foreignInvoice));
        $this->assertFalse($gate->allows('delete', $foreignInvoice));
        $this->assertFalse($gate->allows('issue', $foreignInvoice));
    }

    private function draftInvoice(int $workspaceId): Invoice
    {
        return Invoice::factory()
            ->forClient(Client::factory()->create(['workspace_id' => $workspaceId]))
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
