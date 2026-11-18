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

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_is_created_in_the_project_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Utama',
        ]);

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Buat wireframe',
                'description' => 'Halaman utama dan katalog',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::High->value,
                'due_date' => '2026-11-30',
            ])
            ->assertSessionHasNoErrors();

        $task = Task::withoutGlobalScopes()
            ->where('title', 'Buat wireframe')
            ->firstOrFail();

        $this->assertSame($workspace->id, $task->workspace_id);
        $this->assertSame($project->id, $task->project_id);
        $this->assertSame($user->id, $task->created_by);
        $this->assertSame(TaskStatus::Todo, $task->status);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame('2026-11-30', $task->due_date->toDateString());
        $this->assertNull($task->assignee_id);
        $this->assertNull($task->deleted_at);
    }

    public function test_task_can_be_assigned_to_a_workspace_member(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Siapkan materi onboarding',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Medium->value,
                'assignee_id' => $member->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Siapkan materi onboarding',
            'workspace_id' => $workspace->id,
            'project_id' => $project->id,
            'assignee_id' => $member->id,
        ]);
    }

    public function test_task_assignee_must_be_a_workspace_member(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $outsider = User::factory()->create();

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->from(route('projects.tasks.create', $project))
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas Penugasan Salah',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Medium->value,
                'assignee_id' => $outsider->id,
            ])
            ->assertRedirect(route('projects.tasks.create', $project))
            ->assertSessionHasErrors(['assignee_id' => 'penanggung jawab harus anggota workspace ini.']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Tugas Penugasan Salah']);
    }

    public function test_task_title_is_required(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->from(route('projects.tasks.create', $project))
            ->post(route('projects.tasks.store', $project), [])
            ->assertRedirect(route('projects.tasks.create', $project))
            ->assertSessionHasErrors(['title']);
    }

    public function test_task_status_and_priority_must_be_valid_enum_values(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas Enum Salah',
                'status' => 'archived',
                'priority' => 'critical',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['status', 'priority']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Tugas Enum Salah']);
    }

    public function test_task_due_date_must_not_exceed_project_deadline(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'deadline' => '2026-11-30',
        ]);

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas Lewat Tenggat',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Medium->value,
                'due_date' => '2026-12-15',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['due_date']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Tugas Lewat Tenggat']);
    }

    public function test_task_due_date_may_equal_project_deadline(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'deadline' => '2026-11-30',
        ]);

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas Tepat Tenggat',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Medium->value,
                'due_date' => '2026-11-30',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Tugas Tepat Tenggat',
            'due_date' => '2026-11-30',
        ]);
    }

    public function test_task_due_date_is_free_when_project_has_no_deadline(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'deadline' => null,
        ]);

        $this->actingAs($user)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas Bebas Tenggat',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Medium->value,
                'due_date' => '2027-06-01',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Tugas Bebas Tenggat',
            'due_date' => '2027-06-01',
        ]);
    }

    public function test_task_can_be_updated(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create([
            'title' => 'Judul Lama',
            'status' => TaskStatus::Todo,
        ]);

        $this->actingAs($user)
            ->patch(route('tasks.update', $task), [
                'title' => 'Judul Baru',
                'description' => 'Deskripsi baru',
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::Urgent->value,
                'due_date' => '2026-11-25',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Tugas Judul Baru berhasil diperbarui.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'workspace_id' => $workspace->id,
            'title' => 'Judul Baru',
            'status' => TaskStatus::InProgress->value,
            'priority' => TaskPriority::Urgent->value,
        ]);
    }

    public function test_task_status_can_be_updated_quickly(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create([
            'title' => 'Tugas Cepat',
            'status' => TaskStatus::Todo,
        ]);

        $this->actingAs($user)
            ->patch(route('tasks.status', $task), [
                'status' => TaskStatus::Done->value,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Status tugas Tugas Cepat berhasil diperbarui.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => TaskStatus::Done->value,
        ]);
    }

    public function test_task_status_must_be_valid(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create();

        $this->actingAs($user)
            ->patch(route('tasks.status', $task), ['status' => 'archived'])
            ->assertRedirect()
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => $task->status->value]);
    }

    public function test_task_can_be_deleted_and_is_soft_deleted(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create(['title' => 'Tugas Dihapus']);

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Tugas Tugas Dihapus berhasil dihapus.');

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);

        $this->actingAs($user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Belum ada tugas');
    }

    public function test_member_can_manage_tasks_but_not_delete_projects(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Tugas dari Anggota',
                'status' => TaskStatus::Todo->value,
                'priority' => TaskPriority::Low->value,
            ])
            ->assertSessionHasNoErrors();

        $task = Task::withoutGlobalScopes()->where('title', 'Tugas dari Anggota')->firstOrFail();

        $this->actingAs($member)
            ->patch(route('tasks.status', $task), ['status' => TaskStatus::InProgress->value])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => TaskStatus::InProgress->value]);

        $this->actingAs($member)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('projects.show', $project));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_task_filters_by_status_priority_and_assignee(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Todo',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Low,
            'assignee_id' => $member->id,
        ]);

        Task::factory()->forProject($project)->create([
            'title' => 'Tugas Selesai',
            'status' => TaskStatus::Done,
            'priority' => TaskPriority::Urgent,
            'assignee_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('projects.show', ['project' => $project, 'task_status' => TaskStatus::Todo->value]))
            ->assertOk()
            ->assertSee('Tugas Todo')
            ->assertDontSee('Tugas Selesai');

        $this->actingAs($owner)
            ->get(route('projects.show', ['project' => $project, 'priority' => TaskPriority::Urgent->value]))
            ->assertOk()
            ->assertSee('Tugas Selesai')
            ->assertDontSee('Tugas Todo');

        $this->actingAs($owner)
            ->get(route('projects.show', ['project' => $project, 'assignee_id' => $member->id]))
            ->assertOk()
            ->assertSee('Tugas Todo')
            ->assertDontSee('Tugas Selesai');

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Tugas Todo')
            ->assertSee('Tugas Selesai');
    }

    public function test_task_edit_form_is_rendered(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);
        $task = Task::factory()->forProject($project)->create(['title' => 'Tugas Editable']);

        $this->actingAs($user)
            ->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('Tugas Editable')
            ->assertSee('Edit tugas');
    }

    public function test_task_create_form_is_rendered(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->get(route('projects.tasks.create', $project))
            ->assertOk()
            ->assertSee('Tambah tugas');
    }
}
