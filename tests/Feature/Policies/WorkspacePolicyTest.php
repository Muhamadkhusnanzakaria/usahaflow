<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class WorkspacePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_switch_update_and_delete_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $workspace));
        $this->assertTrue($gate->allows('switch', $workspace));
        $this->assertTrue($gate->allows('update', $workspace));
        $this->assertTrue($gate->allows('delete', $workspace));
        $this->assertTrue($gate->allows('transferOwnership', $workspace));
    }

    public function test_admin_can_view_switch_and_update_but_not_delete_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('view', $workspace));
        $this->assertTrue($gate->allows('switch', $workspace));
        $this->assertTrue($gate->allows('update', $workspace));
        $this->assertFalse($gate->allows('delete', $workspace));
        $this->assertFalse($gate->allows('transferOwnership', $workspace));
    }

    public function test_member_can_view_and_switch_but_not_manage_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('view', $workspace));
        $this->assertTrue($gate->allows('switch', $workspace));
        $this->assertFalse($gate->allows('update', $workspace));
        $this->assertFalse($gate->allows('delete', $workspace));
        $this->assertFalse($gate->allows('transferOwnership', $workspace));
    }

    public function test_outsider_cannot_access_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $outsider = User::factory()->create();

        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('view', $workspace));
        $this->assertFalse($gate->allows('switch', $workspace));
        $this->assertFalse($gate->allows('update', $workspace));
        $this->assertFalse($gate->allows('delete', $workspace));
        $this->assertFalse($gate->allows('transferOwnership', $workspace));
    }
}
