<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_task_edit_returns_not_found(): void
    {
        [$user, , , $foreignTask] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('tasks.edit', $foreignTask))
            ->assertNotFound();
    }

    public function test_cross_workspace_task_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , , $foreignTask] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('tasks.update', $foreignTask), [
                'title' => 'Judul Diambil Alih',
                'status' => TaskStatus::Done->value,
                'priority' => 'medium',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $foreignTask->id,
            'title' => $foreignTask->title,
            'status' => $foreignTask->status->value,
        ]);
    }

    public function test_cross_workspace_task_status_update_returns_not_found(): void
    {
        [$user, , , $foreignTask] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('tasks.status', $foreignTask), ['status' => TaskStatus::Done->value])
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $foreignTask->id,
            'status' => $foreignTask->status->value,
        ]);
    }

    public function test_cross_workspace_task_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , , $foreignTask] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $foreignTask))
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $foreignTask->id, 'deleted_at' => null]);
    }

    public function test_cannot_create_task_in_a_foreign_project(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $foreignProject), [
                'title' => 'Tugas Penyusup',
                'status' => TaskStatus::Todo->value,
                'priority' => 'medium',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('tasks', ['title' => 'Tugas Penyusup']);
    }

    public function test_cannot_open_task_create_form_for_a_foreign_project(): void
    {
        [$user, , $foreignProject] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('projects.tasks.create', $foreignProject))
            ->assertNotFound();
    }

    public function test_foreign_tasks_are_absent_from_project_detail(): void
    {
        [$user, $ownProject, $foreignProject] = $this->twoWorkspaceScenario();

        Task::factory()->forProject($ownProject)->create([
            'title' => 'Tugas Sendiri',
        ]);

        $this->actingAs($user)
            ->get(route('projects.show', $ownProject))
            ->assertOk()
            ->assertSee('Tugas Sendiri')
            ->assertDontSee('Tugas Asing');

        $this->assertSame(1, $ownProject->tasks()->count());
        $this->assertSame(1, Task::withoutGlobalScopes()->where('project_id', $foreignProject->id)->count());
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [$user, $ownProject] = $this->twoWorkspaceScenario();

        $ownTask = Task::factory()->forProject($ownProject)->create([
            'title' => 'Tugas Sendiri',
        ]);

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(2, Task::withoutGlobalScopes()->count());

        $context->set($user->currentWorkspace()->withoutGlobalScopes()->first(), null);

        $this->assertSame(1, Task::query()->count());
        $this->assertTrue(Task::query()->whereKey($ownTask->id)->exists());
    }

    /**
     * @return array{0: User, 1: Project, 2: Project, 3: Task}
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
            'status' => ProjectStatus::Active,
        ]);

        $foreignProject = Project::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Proyek Asing',
            'status' => ProjectStatus::Active,
        ]);

        $foreignTask = Task::factory()->forProject($foreignProject)->create([
            'title' => 'Tugas Asing',
        ]);

        return [$user, $ownProject, $foreignProject, $foreignTask];
    }
}
