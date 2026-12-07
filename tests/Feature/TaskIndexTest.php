<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_task_list_shows_tasks_from_all_projects_in_the_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $alpha = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Alpha',
        ]);
        $beta = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Beta',
        ]);

        Task::factory()->forProject($alpha)->create([
            'title' => 'Tugas Alpha',
            'priority' => TaskPriority::High,
        ]);
        Task::factory()->forProject($beta)->create([
            'title' => 'Tugas Beta',
            'priority' => TaskPriority::Low,
        ]);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignProject = Project::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        Task::factory()->forProject($foreignProject)->create(['title' => 'Tugas Asing']);

        $this->actingAs($owner)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Tugas Alpha')
            ->assertSee('Tugas Beta')
            ->assertSee('Proyek Alpha')
            ->assertSee('Proyek Beta')
            ->assertDontSee('Tugas Asing');
    }

    public function test_tasks_from_soft_deleted_projects_are_not_listed(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create(['title' => 'Tugas Proyek Terhapus']);

        $project->delete();

        $this->actingAs($owner)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Tugas Proyek Terhapus');
    }

    public function test_global_task_list_can_search_titles_and_descriptions(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create(['title' => 'Buat proposal desain']);
        Task::factory()->forProject($project)->create([
            'title' => 'Rapat klien',
            'description' => 'Bahas revisi proposal',
        ]);
        Task::factory()->forProject($project)->create(['title' => 'Update stok']);

        $this->actingAs($owner)
            ->get(route('tasks.index', ['q' => 'proposal']))
            ->assertOk()
            ->assertSee('Buat proposal desain')
            ->assertSee('Rapat klien')
            ->assertDontSee('Update stok');
    }

    public function test_global_task_list_filters_by_status_priority_assignee_and_project(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $alpha = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Alpha',
        ]);
        $beta = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Beta',
        ]);

        Task::factory()->forProject($alpha)->assignedTo($member)->urgent()->create([
            'title' => 'Tugas Prioritas',
            'status' => TaskStatus::InProgress,
        ]);
        Task::factory()->forProject($alpha)->create([
            'title' => 'Tugas Todo',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Low,
        ]);
        Task::factory()->forProject($beta)->create([
            'title' => 'Tugas Beta',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Low,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::Urgent->value,
            ]))
            ->assertOk()
            ->assertSee('Tugas Prioritas')
            ->assertDontSee('Tugas Todo');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['assignee_id' => $member->id]))
            ->assertOk()
            ->assertSee('Tugas Prioritas')
            ->assertDontSee('Tugas Todo');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project_id' => $beta->id]))
            ->assertOk()
            ->assertSee('Tugas Beta')
            ->assertDontSee('Tugas Prioritas');
    }

    public function test_global_task_list_filters_by_due_state_and_ignores_done_tasks_for_overdue(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Lewat',
            'due_date' => today()->subDays(2)->toDateString(),
        ]);
        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Hari Ini',
            'due_date' => today()->toDateString(),
        ]);
        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Akan Datang',
            'due_date' => today()->addDays(3)->toDateString(),
        ]);
        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Tanpa Tenggat',
            'due_date' => null,
        ]);
        Task::factory()->forProject($project)->done()->create([
            'title' => 'Tugas Selesai Lewat',
            'due_date' => today()->subDays(5)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', ['due' => 'overdue']))
            ->assertOk()
            ->assertSee('Tugas Lewat')
            ->assertDontSee('Tugas Hari Ini')
            ->assertDontSee('Tugas Akan Datang')
            ->assertDontSee('Tugas Tanpa Tenggat')
            ->assertDontSee('Tugas Selesai Lewat');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['due' => 'today']))
            ->assertOk()
            ->assertSee('Tugas Hari Ini')
            ->assertDontSee('Tugas Lewat');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['due' => 'upcoming']))
            ->assertOk()
            ->assertSee('Tugas Akan Datang')
            ->assertDontSee('Tugas Hari Ini');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['due' => 'none']))
            ->assertOk()
            ->assertSee('Tugas Tanpa Tenggat')
            ->assertDontSee('Tugas Akan Datang');
    }

    public function test_global_task_counts_cover_the_active_workspace_only(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create([
            'title' => 'Aktif',
            'due_date' => today()->subDay()->toDateString(),
        ]);
        Task::factory()->forProject($project)->create([
            'title' => 'Hari Ini',
            'due_date' => today()->toDateString(),
        ]);
        Task::factory()->forProject($project)->done()->create(['title' => 'Selesai']);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignProject = Project::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        Task::factory()->forProject($foreignProject)->create([
            'title' => 'Tugas Asing',
            'due_date' => today()->subDays(4)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertViewHas('counts', fn (array $counts): bool => $counts === [
                'open' => 2,
                'overdue' => 1,
                'today' => 1,
                'done' => 1,
            ]);
    }

    public function test_member_can_view_the_global_task_list(): void
    {
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($member, WorkspaceRole::Member);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create(['title' => 'Tugas Anggota']);

        $this->actingAs($member)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Tugas Anggota');
    }

    public function test_outsider_does_not_see_tasks_from_another_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create(['title' => 'Tugas Internal']);

        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Tugas Internal');
    }
}
