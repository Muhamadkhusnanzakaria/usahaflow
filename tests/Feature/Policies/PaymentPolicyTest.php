<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PaymentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_admin_can_create_and_delete_payments(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $payment = $this->payment($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $ownerGate = Gate::forUser($owner);

        $this->assertTrue($ownerGate->allows('viewAny', Payment::class));
        $this->assertTrue($ownerGate->allows('view', $payment));
        $this->assertTrue($ownerGate->allows('create', Payment::class));
        $this->assertTrue($ownerGate->allows('delete', $payment));

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('create', Payment::class));
        $this->assertTrue($adminGate->allows('delete', $payment));
    }

    public function test_members_can_view_payments_but_not_mutate_them(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $payment = $this->payment($workspace->id);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Payment::class));
        $this->assertTrue($gate->allows('view', $payment));
        $this->assertFalse($gate->allows('create', Payment::class));
        $this->assertFalse($gate->allows('delete', $payment));
    }

    public function test_payment_of_another_workspace_is_not_accessible(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $foreignOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($foreignOwner);
        $foreignPayment = $this->payment($foreignWorkspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignPayment));
        $this->assertFalse($gate->allows('delete', $foreignPayment));
    }

    private function payment(int $workspaceId): Payment
    {
        $client = Client::factory()->create(['workspace_id' => $workspaceId]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create();

        return Payment::factory()->forInvoice($invoice)->create(['amount' => '100000.00']);
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
