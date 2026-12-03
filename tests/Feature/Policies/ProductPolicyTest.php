<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Product;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ProductPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_products_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Product::class));
        $this->assertTrue($gate->allows('view', $product));
        $this->assertTrue($gate->allows('create', Product::class));
        $this->assertTrue($gate->allows('update', $product));
        $this->assertTrue($gate->allows('delete', $product));
        $this->assertTrue($gate->allows('adjustStock', $product));
    }

    public function test_admin_can_manage_products_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Product::class));
        $this->assertTrue($gate->allows('view', $product));
        $this->assertTrue($gate->allows('create', Product::class));
        $this->assertTrue($gate->allows('update', $product));
        $this->assertTrue($gate->allows('delete', $product));
        $this->assertTrue($gate->allows('adjustStock', $product));
    }

    public function test_member_can_view_create_update_and_adjust_stock_but_not_delete(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Product::class));
        $this->assertTrue($gate->allows('view', $product));
        $this->assertTrue($gate->allows('create', Product::class));
        $this->assertTrue($gate->allows('update', $product));
        $this->assertTrue($gate->allows('adjustStock', $product));
        $this->assertFalse($gate->allows('delete', $product));
    }

    public function test_outsider_cannot_access_products_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Product::class));
        $this->assertFalse($gate->allows('view', $product));
        $this->assertFalse($gate->allows('create', Product::class));
        $this->assertFalse($gate->allows('update', $product));
        $this->assertFalse($gate->allows('delete', $product));
        $this->assertFalse($gate->allows('adjustStock', $product));
    }

    public function test_product_from_another_workspace_is_denied(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignProduct = Product::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignProduct));
        $this->assertFalse($gate->allows('update', $foreignProduct));
        $this->assertFalse($gate->allows('delete', $foreignProduct));
        $this->assertFalse($gate->allows('adjustStock', $foreignProduct));
    }

    public function test_policy_denies_access_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Product::class));
        $this->assertFalse($gate->allows('view', $product));
        $this->assertFalse($gate->allows('create', Product::class));
        $this->assertFalse($gate->allows('update', $product));
        $this->assertFalse($gate->allows('delete', $product));
        $this->assertFalse($gate->allows('adjustStock', $product));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
