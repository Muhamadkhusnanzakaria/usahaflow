<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_is_created_in_the_active_workspace_and_ignores_foreign_workspace_id(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Workspace Utama');

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser, name: 'Workspace Lain');

        $client = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'PT Andi Kreatif']);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Redesign Website',
                'description' => 'Proyek katalog digital',
                'status' => ProjectStatus::Active->value,
                'client_id' => $client->id,
                'start_date' => '2026-11-01',
                'deadline' => '2026-12-31',
                'workspace_id' => $foreignWorkspace->id,
            ])
            ->assertSessionHasNoErrors();

        $project = Project::withoutGlobalScopes()
            ->where('name', 'Redesign Website')
            ->firstOrFail();

        $this->assertSame($workspace->id, $project->workspace_id);
        $this->assertSame($client->id, $project->client_id);
        $this->assertSame($user->id, $project->created_by);
        $this->assertSame(ProjectStatus::Active, $project->status);
        $this->assertSame('2026-11-01', $project->start_date->toDateString());
        $this->assertSame('2026-12-31', $project->deadline->toDateString());
        $this->assertNull($project->deleted_at);

        $this->assertDatabaseMissing('projects', [
            'name' => 'Redesign Website',
            'workspace_id' => $foreignWorkspace->id,
        ]);
    }

    public function test_project_can_be_created_without_a_client(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Proyek Internal',
                'status' => ProjectStatus::Planning->value,
            ])
            ->assertSessionHasNoErrors();

        $project = Project::withoutGlobalScopes()->where('name', 'Proyek Internal')->firstOrFail();

        $this->assertNull($project->client_id);
    }

    public function test_store_redirects_to_project_detail_with_flash_message(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Proyek Flash',
                'status' => ProjectStatus::Planning->value,
            ])
            ->assertRedirect(route('projects.show', Project::withoutGlobalScopes()->where('name', 'Proyek Flash')->firstOrFail()))
            ->assertSessionHas('status', 'Proyek Proyek Flash berhasil ditambahkan.');
    }

    public function test_project_name_is_required(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors(['name']);
    }

    public function test_project_status_must_be_a_valid_enum_value(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Proyek Tak Sah',
                'status' => 'archived',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseMissing('projects', ['name' => 'Proyek Tak Sah']);
    }

    public function test_client_id_must_reference_a_client_from_the_same_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $foreignClient = Client::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Klien Asing',
        ]);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'name' => 'Proyek Klien Asing',
                'status' => ProjectStatus::Planning->value,
                'client_id' => $foreignClient->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['client_id']);

        $this->assertDatabaseMissing('projects', ['name' => 'Proyek Klien Asing', 'workspace_id' => $workspace->id]);
    }

    public function test_project_deadline_must_not_precede_start_date(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [
                'name' => 'Proyek Tanggal Terbalik',
                'status' => ProjectStatus::Planning->value,
                'start_date' => '2026-12-01',
                'deadline' => '2026-11-01',
            ])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors(['deadline' => 'tanggal selesai tidak boleh mendahului tanggal mulai.']);

        $this->assertDatabaseMissing('projects', ['name' => 'Proyek Tanggal Terbalik']);
    }

    public function test_project_can_be_updated(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Lama',
            'status' => ProjectStatus::Planning,
        ]);

        $this->actingAs($user)
            ->patch(route('projects.update', $project), [
                'name' => 'Nama Baru',
                'description' => 'Deskripsi baru',
                'status' => ProjectStatus::Active->value,
                'client_id' => $client->id,
                'start_date' => '2026-11-01',
                'deadline' => '2026-11-30',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Data proyek Nama Baru berhasil diperbarui.');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'workspace_id' => $workspace->id,
            'name' => 'Nama Baru',
            'status' => ProjectStatus::Active->value,
            'client_id' => $client->id,
        ]);
    }

    public function test_owner_can_delete_project_and_it_is_soft_deleted(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Dihapus',
        ]);

        $this->actingAs($user)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Proyek Proyek Dihapus berhasil dihapus.');

        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Belum ada proyek');
    }

    public function test_member_cannot_delete_project(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);
    }

    public function test_project_list_only_contains_records_from_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Sendiri',
        ]);

        Project::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Proyek Asing',
        ]);

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Proyek Sendiri')
            ->assertDontSee('Proyek Asing');
    }

    public function test_search_matches_name_and_description(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Redesign Katalog',
            'description' => 'Perbaikan tampilan',
        ]);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Aplikasi Kasir',
            'description' => null,
        ]);

        $this->actingAs($user)
            ->get(route('projects.index', ['q' => 'katalog']))
            ->assertOk()
            ->assertSee('Redesign Katalog')
            ->assertDontSee('Aplikasi Kasir');

        $this->actingAs($user)
            ->get(route('projects.index', ['q' => 'Perbaikan tampilan']))
            ->assertOk()
            ->assertSee('Redesign Katalog')
            ->assertDontSee('Aplikasi Kasir');
    }

    public function test_status_filter_only_shows_matching_projects(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Berjalan',
            'status' => ProjectStatus::Active,
        ]);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Selesai',
            'status' => ProjectStatus::Completed,
        ]);

        $this->actingAs($user)
            ->get(route('projects.index', ['status' => ProjectStatus::Active->value]))
            ->assertOk()
            ->assertSee('Proyek Berjalan')
            ->assertDontSee('Proyek Selesai');

        $this->actingAs($user)
            ->get(route('projects.index', ['status' => ProjectStatus::Completed->value]))
            ->assertOk()
            ->assertSee('Proyek Selesai')
            ->assertDontSee('Proyek Berjalan');
    }

    public function test_client_filter_only_shows_projects_of_the_selected_client(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $clientA = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Klien A']);
        $clientB = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Klien B']);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Klien A',
            'client_id' => $clientA->id,
        ]);

        Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek Klien B',
            'client_id' => $clientB->id,
        ]);

        $this->actingAs($user)
            ->get(route('projects.index', ['client_id' => $clientA->id]))
            ->assertOk()
            ->assertSee('Proyek Klien A')
            ->assertDontSee('Proyek Klien B');
    }

    public function test_project_detail_shows_information_and_tasks(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create(['workspace_id' => $workspace->id, 'name' => 'PT Senja Digital']);
        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Redesign Website',
            'description' => 'Proyek katalog digital',
            'client_id' => $client->id,
            'start_date' => '2026-11-01',
            'deadline' => '2026-12-31',
            'status' => ProjectStatus::Active,
        ]);

        Task::factory()->forProject($project)->create(['title' => 'Buat wireframe']);

        $this->actingAs($user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Redesign Website')
            ->assertSee('Proyek katalog digital')
            ->assertSee('PT Senja Digital')
            ->assertSee('Buat wireframe');
    }

    public function test_progress_is_zero_when_project_has_no_tasks(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        $this->assertSame(0, $project->progressPercent());
    }

    public function test_progress_is_computed_from_done_tasks_only(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->done()->create();
        Task::factory()->forProject($project)->create();
        Task::factory()->forProject($project)->create();
        Task::factory()->forProject($project)->create();

        $this->assertSame(25, $project->progressPercent());
    }

    public function test_tasks_in_review_do_not_count_toward_progress(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->done()->create();
        Task::factory()->forProject($project)->create(['status' => TaskStatus::Review->value]);

        $this->assertSame(50, $project->progressPercent());
    }

    public function test_soft_deleted_tasks_no_longer_count_toward_progress(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create(['workspace_id' => $workspace->id]);

        Task::factory()->forProject($project)->done()->create();

        $this->assertSame(100, $project->progressPercent());

        Task::withoutGlobalScopes()->where('project_id', $project->id)->first()->delete();

        $this->assertSame(0, $project->fresh()->progressPercent());
    }

    public function test_progress_is_not_a_stored_column(): void
    {
        $this->assertFalse(\Schema::hasColumn('projects', 'progress'));
        $this->assertFalse(\Schema::hasColumn('projects', 'progress_percent'));
    }
}
