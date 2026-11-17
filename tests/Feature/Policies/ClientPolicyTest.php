<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ClientPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_clients_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Client::class));
        $this->assertTrue($gate->allows('view', $client));
        $this->assertTrue($gate->allows('create', Client::class));
        $this->assertTrue($gate->allows('update', $client));
        $this->assertTrue($gate->allows('delete', $client));
        $this->assertTrue($gate->allows('archive', $client));
        $this->assertTrue($gate->allows('restore', $client));
    }

    public function test_admin_can_manage_clients_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Client::class));
        $this->assertTrue($gate->allows('view', $client));
        $this->assertTrue($gate->allows('create', Client::class));
        $this->assertTrue($gate->allows('update', $client));
        $this->assertTrue($gate->allows('delete', $client));
        $this->assertTrue($gate->allows('archive', $client));
        $this->assertTrue($gate->allows('restore', $client));
    }

    public function test_member_can_view_create_update_archive_but_not_delete_clients(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Client::class));
        $this->assertTrue($gate->allows('view', $client));
        $this->assertTrue($gate->allows('create', Client::class));
        $this->assertTrue($gate->allows('update', $client));
        $this->assertTrue($gate->allows('archive', $client));
        $this->assertTrue($gate->allows('restore', $client));
        $this->assertFalse($gate->allows('delete', $client));
    }

    public function test_outsider_cannot_access_clients_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Client::class));
        $this->assertFalse($gate->allows('view', $client));
        $this->assertFalse($gate->allows('create', Client::class));
        $this->assertFalse($gate->allows('update', $client));
        $this->assertFalse($gate->allows('delete', $client));
        $this->assertFalse($gate->allows('archive', $client));
        $this->assertFalse($gate->allows('restore', $client));
    }

    public function test_client_from_another_workspace_is_denied_by_policy(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);
        $foreignClient = Client::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignClient));
        $this->assertFalse($gate->allows('update', $foreignClient));
        $this->assertFalse($gate->allows('delete', $foreignClient));
        $this->assertFalse($gate->allows('archive', $foreignClient));
        $this->assertFalse($gate->allows('restore', $foreignClient));
    }

    public function test_no_permission_is_granted_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Client::class));
        $this->assertFalse($gate->allows('view', $client));
        $this->assertFalse($gate->allows('create', Client::class));
        $this->assertFalse($gate->allows('update', $client));
        $this->assertFalse($gate->allows('delete', $client));
        $this->assertFalse($gate->allows('archive', $client));
        $this->assertFalse($gate->allows('restore', $client));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
