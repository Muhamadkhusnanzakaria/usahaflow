<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_detail_returns_not_found(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('projects.show', $foreignProject))
            ->assertNotFound();
    }

    public function test_cross_workspace_edit_returns_not_found(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('projects.edit', $foreignProject))
            ->assertNotFound();
    }

    public function test_cross_workspace_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('projects.update', $foreignProject), [
                'name' => 'Nama Diambil Alih',
                'status' => ProjectStatus::Active->value,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('projects', [
            'id' => $foreignProject->id,
            'name' => $foreignProject->name,
            'status' => $foreignProject->status->value,
        ]);
    }

    public function test_cross_workspace_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('projects.destroy', $foreignProject))
            ->assertNotFound();

        $this->assertDatabaseHas('projects', ['id' => $foreignProject->id, 'deleted_at' => null]);
    }

    public function test_cross_workspace_project_is_absent_from_list_and_dashboard(): void
    {
        [$user, $ownProject, $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($ownProject->name)
            ->assertDontSee($foreignProject->name);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($ownProject->name)
            ->assertDontSee($foreignProject->name);
    }

    public function test_dashboard_project_counters_only_count_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Sendiri',
            'status' => ProjectStatus::Active,
        ]);

        Project::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Proyek Asing',
            'status' => ProjectStatus::Active,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Proyek Sendiri')
            ->assertDontSee('Proyek Asing');
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownProject, $foreignProject] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Project::query()->count());
        $this->assertSame(2, Project::withoutGlobalScopes()->count());

        $context->set($ownProject->workspace()->withoutGlobalScopes()->first(), null);

        $this->assertSame(1, Project::query()->count());
        $this->assertTrue(Project::query()->whereKey($ownProject->id)->exists());
        $this->assertFalse(Project::query()->whereKey($foreignProject->id)->exists());
    }

    /**
     * @return array{0: User, 1: Project, 2: Project}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $ownProject = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Sendiri',
        ]);

        $foreignProject = Project::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Proyek Asing',
        ]);

        return [$user, $ownProject, $foreignProject];
    }
}
