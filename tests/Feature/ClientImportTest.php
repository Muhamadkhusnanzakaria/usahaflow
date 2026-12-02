<?php

namespace Tests\Feature;

use App\Enums\ClientType;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ClientImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_import_clients_from_csv(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'email', 'phone', 'company_name', 'client_type', 'city'],
            [
                ['Klien Impor', 'impor@example.test', '08123456789', 'PT Impor', 'company', 'Bandung'],
                ['Klien Kedua', 'kedua@example.test', '', '', '', 'Surabaya'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'name' => 'Klien Impor',
            'email' => 'impor@example.test',
            'client_type' => ClientType::Company->value,
            'created_by' => $owner->id,
        ]);

        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'name' => 'Klien Kedua',
            'email' => 'kedua@example.test',
            'client_type' => ClientType::Individual->value,
        ]);

        $audit = AuditLog::query()
            ->where('action', 'clients.imported')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame(2, $audit->properties['count']);
    }

    public function test_import_accepts_indonesian_headers_and_semicolon_delimiters(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['nama', 'email', 'telepon', 'perusahaan', 'tipe'],
            [['Klien Indonesia', 'indo@example.test', '0812', 'PT Indonesia', 'Company']],
            ';',
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'name' => 'Klien Indonesia',
            'company_name' => 'PT Indonesia',
            'client_type' => ClientType::Company->value,
        ]);
    }

    public function test_one_invalid_row_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'email'],
            [
                ['Klien Valid', 'valid@example.test'],
                ['', 'tanpa-nama@example.test'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Client::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_duplicate_email_inside_the_file_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['name', 'email'],
            [
                ['Klien Satu', 'sama@example.test'],
                ['Klien Dua', 'sama@example.test'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Client::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_existing_workspace_email_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'sudah-ada@example.test',
        ]);

        $csv = $this->csv(
            ['name', 'email'],
            [['Klien Baru', 'sudah-ada@example.test']],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(1, Client::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_the_same_email_can_be_imported_into_a_different_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherWorkspace = $this->createWorkspaceFor(User::factory()->create());
        Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'email' => 'lintas@example.test',
        ]);

        $csv = $this->csv(
            ['name', 'email'],
            [['Klien Lintas', 'lintas@example.test']],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'email' => 'lintas@example.test',
        ]);
    }

    public function test_import_respects_the_free_plan_client_limit(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        Client::factory()->count(4)->create(['workspace_id' => $workspace->id]);

        $csv = $this->csv(
            ['name', 'email'],
            [
                ['Klien Lima', 'lima@example.test'],
                ['Klien Enam', 'enam@example.test'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(4, Client::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_members_cannot_open_or_submit_the_import_form(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('clients.import.create'))->assertForbidden();
        $this->actingAs($member)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', "name\nKlien\n"),
            ])
            ->assertForbidden();
    }

    public function test_template_download_contains_the_expected_headers(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $response = $this->actingAs($owner)->get(route('clients.import.template'));

        $response->assertOk()->assertDownload('usahaflow-template-klien.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('name,email,phone,company_name,client_type,address,city,country,notes', $csv);
        $this->assertStringContainsString('contoh@example.test', $csv);
    }

    public function test_empty_csv_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(['name', 'email'], []);

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Client::query()->where('workspace_id', $workspace->id)->count());
    }

    public function test_csv_without_a_name_header_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(['email', 'phone'], [['tanpa-nama@example.test', '0812']]);

        $this->actingAs($owner)
            ->post(route('clients.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('clients.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Client::query()->where('workspace_id', $workspace->id)->count());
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
