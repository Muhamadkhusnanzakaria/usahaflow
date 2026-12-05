<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SaleReturnPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_a_return(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $saleReturn = $this->returnFor($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $saleReturn));
    }

    public function test_admin_can_view_a_return(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $saleReturn = $this->returnFor($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Admin);

        $this->assertTrue(Gate::forUser($admin)->allows('view', $saleReturn));
    }

    public function test_member_can_view_a_return(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $saleReturn = $this->returnFor($workspace->id);

        $this->context()->set($workspace, WorkspaceRole::Member);

        $this->assertTrue(Gate::forUser($member)->allows('view', $saleReturn));
    }

    public function test_outsider_cannot_view_a_return_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $saleReturn = $this->returnFor($workspace->id);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);

        $this->assertFalse(Gate::forUser($outsider)->allows('view', $saleReturn));
    }

    public function test_return_from_another_workspace_is_denied(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignReturn = $this->returnFor($foreignWorkspace->id);

        $this->context()->set($workspace, WorkspaceRole::Owner);

        $this->assertFalse(Gate::forUser($owner)->allows('view', $foreignReturn));
    }

    public function test_policy_denies_access_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $saleReturn = $this->returnFor($workspace->id);

        $this->context()->forget();

        $this->assertFalse(Gate::forUser($owner)->allows('view', $saleReturn));
    }

    private function returnFor(int $workspaceId): SaleReturn
    {
        $sale = Sale::factory()->create(['workspace_id' => $workspaceId]);

        return SaleReturn::factory()->forSale($sale)->create();
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
