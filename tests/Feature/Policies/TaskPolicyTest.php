<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TaskPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_tasks_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Task::class));
        $this->assertTrue($gate->allows('view', $task));
        $this->assertTrue($gate->allows('create', Task::class));
        $this->assertTrue($gate->allows('update', $task));
        $this->assertTrue($gate->allows('delete', $task));
    }

    public function test_admin_can_manage_tasks_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Task::class));
        $this->assertTrue($gate->allows('view', $task));
        $this->assertTrue($gate->allows('create', Task::class));
        $this->assertTrue($gate->allows('update', $task));
        $this->assertTrue($gate->allows('delete', $task));
    }

    public function test_member_can_manage_tasks_in_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Task::class));
        $this->assertTrue($gate->allows('view', $task));
        $this->assertTrue($gate->allows('create', Task::class));
        $this->assertTrue($gate->allows('update', $task));
        $this->assertTrue($gate->allows('delete', $task));
    }

    public function test_outsider_cannot_access_tasks_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Task::class));
        $this->assertFalse($gate->allows('view', $task));
        $this->assertFalse($gate->allows('create', Task::class));
        $this->assertFalse($gate->allows('update', $task));
        $this->assertFalse($gate->allows('delete', $task));
    }

    public function test_policy_denies_access_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Task::class));
        $this->assertFalse($gate->allows('view', $task));
        $this->assertFalse($gate->allows('create', Task::class));
        $this->assertFalse($gate->allows('update', $task));
        $this->assertFalse($gate->allows('delete', $task));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
