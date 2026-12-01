<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Phase7HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-18 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_web_responses_carry_security_headers(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_project_and_task_delete_confirmations_encode_user_controlled_text(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $payload = "'); alert('xss'); //";

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Proyek '.$payload,
            'created_by' => $user->id,
            'status' => ProjectStatus::Active,
        ]);

        $task = Task::factory()->forProject($project)->create([
            'title' => 'Tugas '.$payload,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('projects.show', $project));

        $response->assertOk();
        $response->assertDontSee("alert('xss')", false);
        $response->assertSee('confirm(', false);
        $response->assertSee('\u0027', false);
    }

    public function test_invoice_due_today_or_without_due_date_is_not_labelled_overdue(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        Invoice::factory()->forClient($client)->issued()->withItems([
            ['description' => 'Tanpa tenggat', 'quantity' => '1', 'unit_price' => '100000.00'],
        ])->create(['due_date' => null]);

        Invoice::factory()->forClient($client)->issued()->withItems([
            ['description' => 'Jatuh tempo hari ini', 'quantity' => '1', 'unit_price' => '100000.00'],
        ])->create(['due_date' => '2026-05-18']);

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertDontSee('telah jatuh tempo');
    }

    public function test_invoice_past_its_due_date_is_labelled_overdue(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        Invoice::factory()->forClient($client)->issued()->withItems([
            ['description' => 'Lewat tenggat', 'quantity' => '1', 'unit_price' => '100000.00'],
        ])->create(['due_date' => '2026-05-17']);

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('telah jatuh tempo');
    }

    public function test_a_draft_invoice_can_be_updated_with_an_existing_past_due_date(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()->forClient($client)->withItems([
            ['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00'],
        ])->create([
            'status' => InvoiceStatus::Draft,
            'due_date' => '2026-05-10',
        ]);

        $this->actingAs($user)
            ->patch(route('invoices.update', $invoice), [
                'client_id' => $client->id,
                'tax_rate' => '0',
                'due_date' => '2026-05-10',
                'notes' => 'Draf lama yang tetap boleh disunting.',
                'items' => [
                    ['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00'],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame('2026-05-10', $invoice->fresh()->due_date->toDateString());
    }

    public function test_task_routes_survive_a_soft_deleted_project(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $user->id,
            'status' => ProjectStatus::Active,
        ]);

        $task = Task::factory()->forProject($project)->create(['created_by' => $user->id]);

        $project->delete();

        $this->actingAs($user)->get(route('tasks.edit', $task))->assertNotFound();

        $this->actingAs($user)
            ->patch(route('tasks.update', $task), [
                'title' => 'Judul baru',
                'status' => TaskStatus::InProgress->value,
                'priority' => TaskPriority::High->value,
            ])
            ->assertRedirect(route('projects.index'));

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('projects.index'));
    }

    public function test_privacy_policy_is_publicly_accessible(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Data yang kami kumpulkan');
    }

    public function test_terms_and_refund_policies_are_publicly_accessible(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('Paket dan pembayaran');

        $this->get(route('refund'))
            ->assertOk()
            ->assertSee('Kebijakan Pengembalian')
            ->assertSee('Pembayaran ganda');
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('register.store'), [])
                ->assertSessionHasErrors();
        }

        $this->post(route('register.store'), [])->assertStatus(429);
    }

    public function test_platform_diagnostics_are_hidden_from_members(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kesehatan platform');

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Kesehatan platform');
    }

    public function test_task_create_and_edit_forms_render_the_due_date_field(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $user->id,
            'status' => ProjectStatus::Active,
            'deadline' => '2026-06-30',
        ]);

        $task = Task::factory()->forProject($project)->create(['created_by' => $user->id]);

        $this->actingAs($user)
            ->get(route('projects.tasks.create', $project))
            ->assertOk()
            ->assertSee('name="due_date"', false)
            ->assertSee('Tidak boleh melewati tenggat proyek', false);

        $this->actingAs($user)
            ->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('name="due_date"', false)
            ->assertSee('Tidak boleh melewati tenggat proyek', false);
    }

    public function test_task_form_without_a_project_deadline_explains_the_field_is_optional(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $user->id,
            'status' => ProjectStatus::Active,
            'deadline' => null,
        ]);

        $this->actingAs($user)
            ->get(route('projects.tasks.create', $project))
            ->assertOk()
            ->assertSee('Opsional — proyek ini belum memiliki tenggat.', false);
    }

    public function test_guest_pages_do_not_expose_framework_versions(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Laravel '.app()->version())
            ->assertDontSee('PHP '.PHP_VERSION);
    }

    public function test_invoice_issue_validation_errors_are_shown_on_the_invoice_page(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()->forClient($client)->withItems([
            ['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00'],
        ])->create([
            'status' => InvoiceStatus::Draft,
            'due_date' => '2026-05-10',
        ]);

        $this->actingAs($user)
            ->from(route('invoices.show', $invoice))
            ->followingRedirects()
            ->post(route('invoices.issue', $invoice))
            ->assertOk()
            ->assertSee('Invoice belum dapat diproses.')
            ->assertSee('tanggal jatuh tempo tidak boleh mendahului tanggal penerbitan.');
    }

    public function test_a_project_keeps_its_client_label_after_the_client_is_soft_deleted(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Historis',
        ]);

        $project = Project::factory()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'created_by' => $user->id,
            'status' => ProjectStatus::Active,
        ]);

        $client->delete();

        $this->actingAs($user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Klien Historis');

        $this->actingAs($user)
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee('Klien Historis (klien dihapus)');
    }
}
