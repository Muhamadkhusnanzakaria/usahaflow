<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProjectImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_import_projects_from_csv(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $csv = $this->csv(
            ['name', 'client_email', 'status', 'start_date', 'deadline', 'description'],
            [
                ['Proyek Impor', 'klien@example.test', 'active', '2026-12-01', '2026-12-31', 'Deskripsi proyek'],
                ['Proyek Tanpa Klien', '', 'planning', '', '', ''],
            ],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('projects', [
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'name' => 'Proyek Impor',
            'status' => ProjectStatus::Active->value,
            'start_date' => '2026-12-01',
            'deadline' => '2026-12-31',
            'created_by' => $owner->id,
        ]);

        $this->assertDatabaseHas('projects', [
            'workspace_id' => $workspace->id,
            'client_id' => null,
            'name' => 'Proyek Tanpa Klien',
            'status' => ProjectStatus::Planning->value,
        ]);

        $audit = AuditLog::query()
            ->where('action', 'projects.imported')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame(2, $audit->properties['count']);
    }

    public function test_import_accepts_indonesian_headers_status_labels_and_dates(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'PT Klien Indonesia',
        ]);

        $csv = $this->csv(
            ['nama', 'klien', 'status', 'tanggal_mulai', 'tenggat', 'deskripsi'],
            [['Proyek Indonesia', 'PT Klien Indonesia', 'Berjalan', '01/12/2026', '31/12/2026', 'Contoh']],
            ';',
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertRedirect(route('projects.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', [
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'name' => 'Proyek Indonesia',
            'status' => ProjectStatus::Active->value,
            'start_date' => '2026-12-01',
            'deadline' => '2026-12-31',
        ]);
    }

    public function test_unknown_client_email_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'client_email'],
            [['Proyek Valid', 'tidak-ada@example.test']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_client_from_another_workspace_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherWorkspace = $this->createWorkspaceFor(User::factory()->create());
        Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'email' => 'rahasia@example.test',
        ]);

        $csv = $this->csv(
            ['name', 'client_email'],
            [['Proyek Lintas', 'rahasia@example.test']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_ambiguous_client_name_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        Client::factory()->count(2)->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Sama',
        ]);

        $csv = $this->csv(
            ['name', 'client'],
            [['Proyek Ambigu', 'Nama Sama']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_invalid_date_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'start_date'],
            [['Proyek Tanggal', '2026-13-40']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_deadline_before_start_date_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'start_date', 'deadline'],
            [['Proyek Terbalik', '2026-12-31', '2026-12-01']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_one_invalid_row_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'status'],
            [
                ['Proyek Valid', 'active'],
                ['', 'active'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_import_respects_the_free_plan_project_limit(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        Project::factory()->count(4)->create(['workspace_id' => $workspace->id]);

        $csv = $this->csv(
            ['name'],
            [['Proyek Lima'], ['Proyek Enam']],
        );

        $this->actingAs($owner)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(4, Project::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_members_cannot_open_or_submit_the_import_form(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('projects.import.create'))->assertForbidden();
        $this->actingAs($member)
            ->post(route('projects.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('projects.csv', "name\nProyek\n"),
            ])
            ->assertForbidden();
    }

    public function test_template_download_contains_the_expected_headers(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $response = $this->actingAs($owner)->get(route('projects.import.template'));

        $response->assertOk()->assertDownload('usahaflow-template-proyek.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('name,client_email,status,start_date,deadline,description', $csv);
        $this->assertStringContainsString('contoh@example.test', $csv);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function csv(array $headers, array $rows, string $delimiter = ','): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $headers, $delimiter, '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, $delimiter, '"', '');
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }
}
