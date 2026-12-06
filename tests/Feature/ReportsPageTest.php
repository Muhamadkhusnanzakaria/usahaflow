<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsPageTest extends TestCase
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

    public function test_reports_page_renders_period_figures_and_breakdowns(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Studio Laporan');

        $primaryClient = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'PT Sinar',
        ]);

        $secondaryClient = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'CV Maju',
        ]);

        Project::factory()->active()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $primaryClient->id,
            'name' => 'Proyek Berjalan',
        ]);

        Project::factory()->completed()->create([
            'workspace_id' => $workspace->id,
            'client_id' => $secondaryClient->id,
            'name' => 'Proyek Tuntas',
        ]);

        Invoice::factory()
            ->forClient($primaryClient)
            ->withItems([['description' => 'Jasa utama', 'quantity' => '1', 'unit_price' => '1000000.00']])
            ->paid('400000.00')
            ->create(['due_date' => now()->addDays(10)->toDateString()]);

        $overdueInvoice = Invoice::factory()
            ->forClient($secondaryClient)
            ->issued()
            ->withItems([['description' => 'Jasa tertunda', 'quantity' => '1', 'unit_price' => '500000.00']])
            ->create(['due_date' => now()->subDays(5)->toDateString()]);

        Invoice::factory()
            ->forClient($secondaryClient)
            ->withItems([['description' => 'Jasa lunas', 'quantity' => '1', 'unit_price' => '300000.00']])
            ->paid('300000.00')
            ->create(['due_date' => now()->addDays(7)->toDateString()]);

        Invoice::factory()
            ->forClient($primaryClient)
            ->withItems([['description' => 'Masih draf', 'quantity' => '1', 'unit_price' => '200000.00']])
            ->create();

        $otherUser = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherUser, name: 'Tenant Lain', makeCurrent: false);
        $otherClient = Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Klien Tenant Lain',
        ]);
        $otherInvoice = Invoice::factory()
            ->forClient($otherClient)
            ->withItems([['description' => 'Tenant lain', 'quantity' => '1', 'unit_price' => '900000.00']])
            ->paid('900000.00')
            ->create();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Tren pendapatan bulanan')
            ->assertSee('Klien teratas')
            ->assertSee('Status invoice')
            ->assertSee('Status proyek')
            ->assertSee('Invoice jatuh tempo')
            ->assertSee('PT Sinar')
            ->assertSee('CV Maju')
            ->assertSee($overdueInvoice->invoice_number)
            ->assertSee('Rp 700.000')
            ->assertSee('Rp 1.100.000')
            ->assertSee('Rp 500.000')
            ->assertDontSee('Klien Tenant Lain')
            ->assertDontSee($otherInvoice->invoice_number);

        $this->assertSame('700000.00', $response->viewData('revenueAmount'));
        $this->assertSame(2, $response->viewData('paymentsCount'));
        $this->assertSame('1100000.00', $response->viewData('outstandingAmount'));
        $this->assertSame(1, $response->viewData('overdueInvoicesCount'));
        $this->assertSame('500000.00', $response->viewData('overdueAmount'));
        $this->assertSame(2, $response->viewData('clientsCount'));
        $this->assertSame(1, $response->viewData('activeProjectsCount'));

        $topClients = $response->viewData('topClients');

        $this->assertSame('PT Sinar', $topClients[0]['client_name']);
        $this->assertSame('400000.00', $topClients[0]['revenue']);
        $this->assertSame('CV Maju', $topClients[1]['client_name']);
        $this->assertSame('300000.00', $topClients[1]['revenue']);

        $may = $response->viewData('revenueByMonth')->firstWhere('key', '2026-05');

        $this->assertSame('700000.00', $may['total']);
        $this->assertSame(2, $may['payments']);

        $invoiceBreakdown = $response->viewData('invoiceBreakdown');

        $this->assertSame(1, $invoiceBreakdown['draft']['count']);
        $this->assertSame(1, $invoiceBreakdown['issued']['count']);
        $this->assertSame(1, $invoiceBreakdown['partially_paid']['count']);
        $this->assertSame(1, $invoiceBreakdown['paid']['count']);
        $this->assertSame('600000.00', $invoiceBreakdown['partially_paid']['balance']);

        $projectBreakdown = $response->viewData('projectBreakdown');

        $this->assertSame(1, $projectBreakdown['active']['count']);
        $this->assertSame(1, $projectBreakdown['completed']['count']);
    }

    public function test_workspace_member_can_view_reports_read_only(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $member->forceFill(['current_workspace_id' => $workspace->id])->save();

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Dibagikan',
        ]);

        Invoice::factory()
            ->forClient($client)
            ->withItems([['quantity' => '1', 'unit_price' => '250000.00']])
            ->paid('250000.00')
            ->create();

        $response = $this->actingAs($member)->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Klien Dibagikan')
            ->assertSee('Rp 250.000');

        $this->assertSame('250000.00', $response->viewData('revenueAmount'));
        $this->assertSame(WorkspaceRole::Member, $response->viewData('role'));
    }

    public function test_report_export_links_are_visible_to_owners_and_preserve_the_period(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $response = $this->actingAs($owner)->get(route('reports.index', [
            'period' => ReportPeriod::Custom,
            'from' => '2026-04-01',
            'to' => '2026-04-30',
        ]));

        $response->assertOk()
            ->assertSee('Unduh CSV')
            ->assertSee('Unduh PDF')
            ->assertSee('reports/export/csv', false)
            ->assertSee('reports/export/pdf', false)
            ->assertSee('period=custom', false)
            ->assertSee('from=2026-04-01', false)
            ->assertSee('to=2026-04-30', false);
    }

    public function test_report_export_links_are_hidden_from_members(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee('Unduh CSV')
            ->assertDontSee('Unduh PDF')
            ->assertDontSee('reports/export/csv', false)
            ->assertDontSee('reports/export/pdf', false);
    }

    public function test_reports_page_respects_the_period_filter(): void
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

        $lastMonth = $this->actingAs($user)->get(route('reports.index', ['period' => ReportPeriod::LastMonth]));

        $lastMonth->assertOk();
        $this->assertSame('250000.00', $lastMonth->viewData('revenueAmount'));
        $this->assertSame(1, $lastMonth->viewData('paymentsCount'));

        $custom = $this->actingAs($user)->get(route('reports.index', [
            'period' => ReportPeriod::Custom,
            'from' => '2026-04-01',
            'to' => '2026-04-30',
        ]));

        $custom->assertOk();
        $this->assertSame(ReportPeriod::Custom, $custom->viewData('period')->key);
        $this->assertSame('250000.00', $custom->viewData('revenueAmount'));

        $invalid = $this->actingAs($user)->get(route('reports.index', [
            'period' => ReportPeriod::Custom,
            'from' => 'not-a-date',
            'to' => '2026-04-30',
        ]));

        $invalid->assertOk();
        $this->assertSame(ReportPeriod::ThisMonth, $invalid->viewData('period')->key);
        $this->assertSame('400000.00', $invalid->viewData('revenueAmount'));

        $all = $this->actingAs($user)->get(route('reports.index', ['period' => ReportPeriod::All]));

        $all->assertOk();
        $this->assertSame('650000.00', $all->viewData('revenueAmount'));
        $this->assertSame(2, $all->viewData('paymentsCount'));
    }
}
