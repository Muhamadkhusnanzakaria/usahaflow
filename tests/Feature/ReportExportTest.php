<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportExportTest extends TestCase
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

    public function test_owner_can_download_the_profit_report_as_csv(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner, name: 'Studio Ekspor');
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '1000000.00');

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'category' => ExpenseCategory::Operational,
            'amount' => '300000.00',
            'expense_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($owner)->get(route('reports.export.csv'));

        $response->assertOk()
            ->assertDownload('usahaflow-laporan-this_month-2026-05-18.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Studio Ekspor', $csv);
        $this->assertStringContainsString('Bulan ini', $csv);
        $this->assertStringContainsString('Pendapatan invoice lunas",1000000.00', $csv);
        $this->assertStringContainsString('Pengeluaran,300000.00', $csv);
        $this->assertStringContainsString('"Laba bersih",700000.00', $csv);
        $this->assertStringContainsString('"Operasional (1 transaksi)",300000.00', $csv);
        $this->assertStringContainsString('"Item penjualan tanpa snapshot modal",0', $csv);
    }

    public function test_owner_can_download_the_profit_report_as_pdf(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '1000000.00');

        $response = $this->actingAs($owner)->get(route('reports.export.pdf'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('usahaflow-laporan-this_month-2026-05-18.pdf');
    }

    public function test_custom_period_is_applied_and_used_in_the_filename(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '1000000.00');

        $response = $this->actingAs($owner)->get(route('reports.export.csv', [
            'period' => 'custom',
            'from' => '2026-04-01',
            'to' => '2026-04-30',
        ]));

        $response->assertOk()
            ->assertDownload('usahaflow-laporan-20260401-20260430-2026-05-18.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Rentang khusus', $csv);
        $this->assertStringContainsString('"Pendapatan invoice lunas",0.00', $csv);
        $this->assertStringNotContainsString('1000000.00', $csv);
    }

    public function test_export_only_contains_the_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $this->paidInvoice($client, '1000000.00');

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner, name: 'Tenant Lain', makeCurrent: false);
        $otherClient = Client::factory()->create(['workspace_id' => $otherWorkspace->id]);
        $this->paidInvoice($otherClient, '9000000.00');

        $csv = $this->actingAs($owner)
            ->get(route('reports.export.csv'))
            ->streamedContent();

        $this->assertStringContainsString('1000000.00', $csv);
        $this->assertStringNotContainsString('9000000.00', $csv);
        $this->assertStringNotContainsString('Tenant Lain', $csv);
    }

    public function test_members_cannot_download_report_exports(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('reports.export.csv'))->assertForbidden();
        $this->actingAs($member)->get(route('reports.export.pdf'))->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('reports.export.csv'))->assertRedirect(route('login'));
        $this->get(route('reports.export.pdf'))->assertRedirect(route('login'));
    }

    public function test_each_report_export_is_recorded_in_the_audit_trail(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)->get(route('reports.export.csv'))->streamedContent();
        $this->actingAs($owner)->get(route('reports.export.pdf'));

        $entries = AuditLog::query()
            ->where('action', 'report.exported')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $entries);

        $this->assertSame($workspace->id, $entries[0]->workspace_id);
        $this->assertSame($owner->id, $entries[0]->user_id);
        $this->assertSame('csv', $entries[0]->properties['type']);
        $this->assertSame('this_month', $entries[0]->properties['period']);
        $this->assertSame('2026-05-01', $entries[0]->properties['from']);
        $this->assertSame('2026-05-31', $entries[0]->properties['to']);

        $this->assertSame('pdf', $entries[1]->properties['type']);
    }

    private function paidInvoice(Client $client, string $amount): Invoice
    {
        return Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => $amount]])
            ->paid($amount)
            ->create();
    }
}
