<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Customer;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CustomerPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_customers_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Customer::class));
        $this->assertTrue($gate->allows('view', $customer));
        $this->assertTrue($gate->allows('create', Customer::class));
        $this->assertTrue($gate->allows('update', $customer));
        $this->assertTrue($gate->allows('delete', $customer));
    }

    public function test_admin_can_manage_customers_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Customer::class));
        $this->assertTrue($gate->allows('view', $customer));
        $this->assertTrue($gate->allows('create', Customer::class));
        $this->assertTrue($gate->allows('update', $customer));
        $this->assertTrue($gate->allows('delete', $customer));
    }

    public function test_member_can_view_create_and_update_but_not_delete_customers(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Customer::class));
        $this->assertTrue($gate->allows('view', $customer));
        $this->assertTrue($gate->allows('create', Customer::class));
        $this->assertTrue($gate->allows('update', $customer));
        $this->assertFalse($gate->allows('delete', $customer));
    }

    public function test_outsider_cannot_access_customers_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Customer::class));
        $this->assertFalse($gate->allows('view', $customer));
        $this->assertFalse($gate->allows('create', Customer::class));
        $this->assertFalse($gate->allows('update', $customer));
        $this->assertFalse($gate->allows('delete', $customer));
    }

    public function test_customer_from_another_workspace_is_denied_by_policy(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);
        $foreignCustomer = Customer::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignCustomer));
        $this->assertFalse($gate->allows('update', $foreignCustomer));
        $this->assertFalse($gate->allows('delete', $foreignCustomer));
    }

    public function test_no_permission_is_granted_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Customer::class));
        $this->assertFalse($gate->allows('view', $customer));
        $this->assertFalse($gate->allows('create', Customer::class));
        $this->assertFalse($gate->allows('update', $customer));
        $this->assertFalse($gate->allows('delete', $customer));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
