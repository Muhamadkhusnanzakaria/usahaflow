<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SalePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_sales_and_generate_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Sale::class));
        $this->assertTrue($gate->allows('view', $sale));
        $this->assertTrue($gate->allows('create', Sale::class));
        $this->assertTrue($gate->allows('invoice', $sale));
        $this->assertTrue($gate->allows('void', $sale));
        $this->assertTrue($gate->allows('recordReturn', $sale));
    }

    public function test_admin_can_manage_sales_and_generate_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Sale::class));
        $this->assertTrue($gate->allows('view', $sale));
        $this->assertTrue($gate->allows('create', Sale::class));
        $this->assertTrue($gate->allows('invoice', $sale));
        $this->assertTrue($gate->allows('void', $sale));
        $this->assertTrue($gate->allows('recordReturn', $sale));
    }

    public function test_member_can_view_and_create_sales_but_not_generate_invoices(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Sale::class));
        $this->assertTrue($gate->allows('view', $sale));
        $this->assertTrue($gate->allows('create', Sale::class));
        $this->assertFalse($gate->allows('invoice', $sale));
        $this->assertFalse($gate->allows('void', $sale));
        $this->assertTrue($gate->allows('recordReturn', $sale));
    }

    public function test_outsider_cannot_access_sales_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Sale::class));
        $this->assertFalse($gate->allows('view', $sale));
        $this->assertFalse($gate->allows('create', Sale::class));
        $this->assertFalse($gate->allows('invoice', $sale));
        $this->assertFalse($gate->allows('void', $sale));
        $this->assertFalse($gate->allows('recordReturn', $sale));
    }

    public function test_sale_from_another_workspace_is_denied(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignSale = Sale::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignSale));
        $this->assertFalse($gate->allows('invoice', $foreignSale));
        $this->assertFalse($gate->allows('void', $foreignSale));
        $this->assertFalse($gate->allows('recordReturn', $foreignSale));
    }

    public function test_policy_denies_access_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Sale::class));
        $this->assertFalse($gate->allows('view', $sale));
        $this->assertFalse($gate->allows('create', Sale::class));
        $this->assertFalse($gate->allows('invoice', $sale));
        $this->assertFalse($gate->allows('void', $sale));
        $this->assertFalse($gate->allows('recordReturn', $sale));
    }

    public function test_a_sale_that_already_has_an_invoice_cannot_be_invoiced_again(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = Invoice::factory()->forClient($client)->create();
        $sale = Sale::factory()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'invoice_id' => $invoice->id,
        ]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $sale));
        $this->assertFalse($gate->allows('invoice', $sale));
        $this->assertFalse($gate->allows('void', $sale));
    }

    public function test_a_sale_with_a_recorded_return_cannot_be_voided(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $sale = Sale::factory()->create(['workspace_id' => $workspace->id]);
        SaleReturn::factory()->forSale($sale)->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $sale));
        $this->assertFalse($gate->allows('void', $sale));
        $this->assertTrue($gate->allows('recordReturn', $sale));
    }

    public function test_a_voided_sale_cannot_be_invoiced_voided_or_returned_again(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $sale = Sale::factory()->create([
            'workspace_id' => $workspace->id,
            'voided_at' => now(),
            'voided_by' => $owner->id,
            'void_reason' => 'Salah input',
        ]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $sale));
        $this->assertFalse($gate->allows('invoice', $sale));
        $this->assertFalse($gate->allows('void', $sale));
        $this->assertFalse($gate->allows('recordReturn', $sale));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
