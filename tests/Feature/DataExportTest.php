<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_export_clients_as_csv(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Ekspor',
            'email' => 'ekspor@example.test',
        ]);

        $response = $this->actingAs($owner)->get(route('exports.clients'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('usahaflow-klien-'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Nama', $csv);
        $this->assertStringContainsString($client->name, $csv);
        $this->assertStringContainsString($client->email, $csv);
    }

    public function test_client_export_only_contains_the_active_workspace(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Klien Rahasia',
        ]);

        $csv = $this->actingAs($owner)->get(route('exports.clients'))->streamedContent();

        $this->assertStringNotContainsString('Klien Rahasia', $csv);
    }

    public function test_csv_cells_that_look_like_formulas_are_escaped(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => '=HYPERLINK("http://evil.test")',
        ]);

        $csv = $this->actingAs($owner)->get(route('exports.clients'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString("\n=HYPERLINK", $csv);
    }

    public function test_owner_can_export_invoices_with_status_and_balances(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->paid('100000.00')
            ->create();

        $deleted = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Dihapus', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();
        $deleted->delete();

        $response = $this->actingAs($owner)->get(route('exports.invoices'));

        $response->assertOk()
            ->assertDownload('usahaflow-invoice-'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString($invoice->invoice_number, $csv);
        $this->assertStringContainsString('Sebagian Dibayar', $csv);
        $this->assertStringContainsString('250000.00', $csv);
        $this->assertStringContainsString('150000.00', $csv);
        $this->assertStringNotContainsString($deleted->invoice_number, $csv);
    }

    public function test_owner_can_export_projects_with_progress(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Proyek',
        ]);

        $project = Project::factory()
            ->active()
            ->create([
                'workspace_id' => $workspace->id,
                'client_id' => $client->id,
                'name' => 'Proyek Ekspor',
            ]);

        Task::factory()->forProject($project)->done()->create();
        Task::factory()->forProject($project)->create();

        $response = $this->actingAs($owner)->get(route('exports.projects'));

        $response->assertOk()
            ->assertDownload('usahaflow-proyek-'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Proyek Ekspor', $csv);
        $this->assertStringContainsString('Klien Proyek', $csv);
        $this->assertStringContainsString(',50,', $csv);
    }

    public function test_members_cannot_export_workspace_data(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('exports.clients'))->assertForbidden();
        $this->actingAs($member)->get(route('exports.projects'))->assertForbidden();
        $this->actingAs($member)->get(route('exports.invoices'))->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('exports.clients'))->assertRedirect(route('login'));
    }

    public function test_each_export_is_recorded_in_the_audit_trail(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)->get(route('exports.clients'))->streamedContent();

        $audit = AuditLog::query()
            ->where('action', 'data.exported')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame($owner->id, $audit->user_id);
        $this->assertSame('clients', $audit->properties['type']);
        $this->assertSame(1, $audit->properties['count']);
    }
}
