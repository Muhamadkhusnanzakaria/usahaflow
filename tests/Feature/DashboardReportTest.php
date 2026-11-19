<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ReportPeriod;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardReportTest extends TestCase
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

    public function test_dashboard_renders_actual_workspace_metrics(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Studio Data');

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Aktual',
        ]);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Kedua',
        ]);

        $activeProject = Project::factory()->active()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'name' => 'Proyek Aktif',
        ]);

        Project::factory()->completed()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $client->id,
            'name' => 'Proyek Selesai',
        ]);

        Task::factory()->forProject($activeProject)->create([
            'title' => 'Tugas hari ini',
            'status' => TaskStatus::Todo,
            'due_date' => now()->toDateString(),
        ]);

        Task::factory()->forProject($activeProject)->create([
            'title' => 'Tugas mendatang',
            'status' => TaskStatus::InProgress,
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        Task::factory()->forProject($activeProject)->create([
            'title' => 'Tugas lewat tenggat',
            'status' => TaskStatus::Todo,
            'due_date' => now()->subDay()->toDateString(),
        ]);

        Task::factory()->forProject($activeProject)->done()->create([
            'title' => 'Tugas selesai',
            'due_date' => now()->addDay()->toDateString(),
        ]);

        $partialInvoice = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa desain', 'quantity' => '1', 'unit_price' => '1000000.00']])
            ->paid('400000.00')
            ->create(['due_date' => now()->addDays(10)->toDateString()]);

        $discardedPayment = $partialInvoice->payments()->create([
            'workspace_id' => $workspace->id,
            'amount' => '100000.00',
            'paid_at' => now()->toDateString(),
            'method' => PaymentMethod::BankTransfer,
        ]);
        $partialInvoice->recalculatePaymentState();
        $discardedPayment->delete();
        $partialInvoice->recalculatePaymentState();

        Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa audit', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create(['due_date' => now()->subDays(4)->toDateString()]);

        Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Draf', 'quantity' => '1', 'unit_price' => '200000.00']])
            ->create();

        $otherUser = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherUser, name: 'Tenant Lain', makeCurrent: false);
        $otherClient = Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Klien Tenant Lain',
        ]);

        Project::factory()->active()->create([
            'workspace_id' => $otherWorkspace->id,
            'client_id' => $otherClient->id,
            'name' => 'Proyek Tenant Lain',
        ]);

        Invoice::factory()
            ->forClient($otherClient)
            ->withItems([['description' => 'Tenant lain', 'quantity' => '1', 'unit_price' => '900000.00']])
            ->paid('900000.00')
            ->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Total klien')
            ->assertSee('Proyek aktif')
            ->assertSee('Klien Aktual')
            ->assertSee('Proyek Aktif')
            ->assertSee('Tugas hari ini')
            ->assertSee('Tugas mendatang')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 1.100.000')
            ->assertSee('Rp 500.000')
            ->assertDontSee('Klien Tenant Lain')
            ->assertDontSee('Proyek Tenant Lain');

        $this->assertSame(2, $response->viewData('clientsCount'));
        $this->assertSame(2, $response->viewData('projectsCount'));
        $this->assertSame(1, $response->viewData('activeProjectsCount'));
        $this->assertSame(1, $response->viewData('overdueTasksCount'));
        $this->assertSame('400000.00', $response->viewData('revenueAmount'));
        $this->assertSame(1, $response->viewData('paymentsCount'));
        $this->assertSame('1100000.00', $response->viewData('outstandingAmount'));
        $this->assertSame(2, $response->viewData('unpaidInvoicesCount'));
        $this->assertSame(1, $response->viewData('overdueInvoicesCount'));
        $this->assertSame('500000.00', $response->viewData('overdueAmount'));

        $upcomingTitles = $response->viewData('upcomingTasks')->pluck('title')->all();

        $this->assertSame(['Tugas hari ini', 'Tugas mendatang'], $upcomingTitles);
    }

    public function test_dashboard_period_filter_changes_only_revenue_figures(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        Invoice::factory()
            ->forClient($client)
            ->withItems([['quantity' => '1', 'unit_price' => '1000000.00']])
            ->paid('400000.00')
            ->create();

        $lastMonthInvoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['quantity' => '1', 'unit_price' => '300000.00']])
            ->create();

        $lastMonthInvoice->payments()->create([
            'workspace_id' => $workspace->id,
            'amount' => '250000.00',
            'paid_at' => '2026-04-12',
            'method' => PaymentMethod::BankTransfer,
        ]);
        $lastMonthInvoice->recalculatePaymentState();

        $current = $this->actingAs($user)->get(route('dashboard'));
        $this->assertSame(ReportPeriod::ThisMonth, $current->viewData('period')->key);
        $this->assertSame('400000.00', $current->viewData('revenueAmount'));
        $this->assertSame(1, $current->viewData('paymentsCount'));

        $lastMonth = $this->actingAs($user)->get(route('dashboard', ['period' => ReportPeriod::LastMonth]));
        $this->assertSame(ReportPeriod::LastMonth, $lastMonth->viewData('period')->key);
        $this->assertSame('250000.00', $lastMonth->viewData('revenueAmount'));
        $this->assertSame(1, $lastMonth->viewData('paymentsCount'));

        $custom = $this->actingAs($user)->get(route('dashboard', [
            'period' => ReportPeriod::Custom,
            'from' => '2026-04-01',
            'to' => '2026-04-30',
        ]));
        $this->assertSame(ReportPeriod::Custom, $custom->viewData('period')->key);
        $this->assertSame('250000.00', $custom->viewData('revenueAmount'));

        $invalid = $this->actingAs($user)->get(route('dashboard', [
            'period' => ReportPeriod::Custom,
            'from' => '2026-05-31',
            'to' => '2026-05-01',
        ]));
        $this->assertSame(ReportPeriod::ThisMonth, $invalid->viewData('period')->key);
        $this->assertSame('400000.00', $invalid->viewData('revenueAmount'));

        $all = $this->actingAs($user)->get(route('dashboard', ['period' => ReportPeriod::All]));
        $this->assertSame(ReportPeriod::All, $all->viewData('period')->key);
        $this->assertSame('650000.00', $all->viewData('revenueAmount'));
        $this->assertSame(2, $all->viewData('paymentsCount'));
    }

    public function test_recent_projects_are_eager_loaded_without_n_plus_one_queries(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        for ($index = 1; $index <= 6; $index++) {
            $project = Project::factory()->active()->create([
                'workspace_id' => $workspace->id,
                'client_id' => $client->id,
                'name' => 'Proyek '.$index,
            ]);

            Task::factory()->forProject($project)->create();
            Task::factory()->forProject($project)->done()->create();
        }

        app(WorkspaceContext::class)->set($workspace, WorkspaceRole::Owner);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $projects = app(WorkspaceMetrics::class)->recentProjects(4);

        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $this->assertCount(4, $projects);
        $this->assertSame(ProjectStatus::Active, $projects->first()->status);
        $this->assertSame(2, $projects->first()->tasks_count);
        $this->assertSame(1, $projects->first()->tasks_done_count);
        $this->assertLessThanOrEqual(3, $queryCount);
    }
}
