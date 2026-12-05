<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProfitReportTest extends TestCase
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

    public function test_profit_uses_paid_invoice_revenue_and_period_expenses(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '1000000.00');

        // Not fully paid, so it must not count as recognised revenue.
        Invoice::factory()
            ->forClient($client)
            ->withItems([['quantity' => '1', 'unit_price' => '500000.00']])
            ->paid('200000.00')
            ->create();

        // Issued but unpaid.
        Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['quantity' => '1', 'unit_price' => '750000.00']])
            ->create();

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'category' => ExpenseCategory::Operational,
            'amount' => '300000.00',
            'expense_date' => now()->toDateString(),
        ]);

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'category' => ExpenseCategory::Marketing,
            'amount' => '100000.00',
            'expense_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();

        $profit = $response->viewData('profit');

        $this->assertSame('1000000.00', $profit['revenue']);
        $this->assertSame('300000.00', $profit['expenses']);
        $this->assertSame('0.00', $profit['cogs']);
        $this->assertSame('1000000.00', $profit['gross_profit']);
        $this->assertSame('700000.00', $profit['net_profit']);
        $this->assertSame('100.00', $profit['gross_margin']);
        $this->assertSame(0, $profit['missing_cost_items']);
    }

    public function test_gross_margin_uses_the_cost_price_snapshot_at_sale_time(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = $this->paidInvoice($client, '1000000.00');

        $product = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
            'price' => '500000.00',
            'cost_price' => '300000.00',
        ]);

        Sale::factory()
            ->withItems([[
                'product_id' => $product->id,
                'description' => $product->name,
                'unit' => $product->unit,
                'quantity' => '2',
                'unit_price' => '500000.00',
                'cost_price' => '300000.00',
            ]])
            ->create([
                'workspace_id' => $workspace->id,
                'client_id' => $client->id,
                'invoice_id' => $invoice->id,
            ]);

        $first = $this->actingAs($user)->get(route('reports.index'))->viewData('profit');

        $this->assertSame('1000000.00', $first['revenue']);
        $this->assertSame('600000.00', $first['cogs']);
        $this->assertSame('400000.00', $first['gross_profit']);
        $this->assertSame('40.00', $first['gross_margin']);

        // Editing the catalog cost must not rewrite the historical margin.
        $product->update(['cost_price' => '900000.00']);

        $second = $this->actingAs($user)->get(route('reports.index'))->viewData('profit');

        $this->assertSame('600000.00', $second['cogs']);
        $this->assertSame('40.00', $second['gross_margin']);
    }

    public function test_missing_cost_snapshot_is_disclosed(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = $this->paidInvoice($client, '500000.00');

        Sale::factory()
            ->withItems([[
                'description' => 'Jasa tanpa modal',
                'quantity' => '1',
                'unit_price' => '500000.00',
            ]])
            ->create([
                'workspace_id' => $workspace->id,
                'client_id' => $client->id,
                'invoice_id' => $invoice->id,
            ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $profit = $response->viewData('profit');

        $this->assertSame('0.00', $profit['cogs']);
        $this->assertSame(1, $profit['missing_cost_items']);
        $response->assertSee('belum memiliki');
    }

    public function test_expenses_without_revenue_produce_a_negative_net_profit(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'amount' => '250000.00',
            'expense_date' => now()->toDateString(),
        ]);

        $profit = $this->actingAs($user)
            ->get(route('reports.index'))
            ->viewData('profit');

        $this->assertSame('0.00', $profit['revenue']);
        $this->assertSame('250000.00', $profit['expenses']);
        $this->assertSame('-250000.00', $profit['net_profit']);
        $this->assertSame('0.00', $profit['gross_margin']);
    }

    public function test_expense_breakdown_groups_categories_for_the_period(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Expense::factory()->forCategory(ExpenseCategory::Rent)->create([
            'workspace_id' => $workspace->id,
            'amount' => '400000.00',
            'expense_date' => now()->toDateString(),
        ]);

        Expense::factory()->forCategory(ExpenseCategory::Rent)->create([
            'workspace_id' => $workspace->id,
            'amount' => '100000.00',
            'expense_date' => now()->toDateString(),
        ]);

        Expense::factory()->forCategory(ExpenseCategory::Marketing)->create([
            'workspace_id' => $workspace->id,
            'amount' => '50000.00',
            'expense_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        ]);

        $breakdown = $this->actingAs($user)
            ->get(route('reports.index'))
            ->viewData('expensesByCategory');

        $this->assertSame(2, $breakdown[ExpenseCategory::Rent->value]['count']);
        $this->assertSame('500000.00', $breakdown[ExpenseCategory::Rent->value]['total']);
        $this->assertSame(0, $breakdown[ExpenseCategory::Marketing->value]['count']);
        $this->assertSame('0.00', $breakdown[ExpenseCategory::Marketing->value]['total']);
    }

    public function test_other_workspaces_are_excluded_from_profit(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '400000.00');

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'amount' => '100000.00',
            'expense_date' => now()->toDateString(),
        ]);

        $otherUser = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherUser, name: 'Tenant Lain', makeCurrent: false);
        $otherClient = Client::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $this->paidInvoice($otherClient, '9000000.00');

        Expense::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'amount' => '8000000.00',
            'expense_date' => now()->toDateString(),
        ]);

        $profit = $this->actingAs($user)
            ->get(route('reports.index'))
            ->viewData('profit');

        $this->assertSame('400000.00', $profit['revenue']);
        $this->assertSame('100000.00', $profit['expenses']);
        $this->assertSame('300000.00', $profit['net_profit']);
    }

    public function test_dashboard_shows_cash_basis_profit(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->paidInvoice($client, '750000.00');

        Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'amount' => '250000.00',
            'expense_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Pendapatan bersih')
            ->assertSee('Retur')
            ->assertSee('Laba bersih')
            ->assertSee('Rp 750.000')
            ->assertSee('Rp 500.000');

        $profit = $response->viewData('profit');

        $this->assertSame('750000.00', $profit['revenue']);
        $this->assertSame('250000.00', $profit['expenses']);
        $this->assertSame('500000.00', $profit['net_profit']);
    }

    public function test_a_paid_invoice_settled_in_another_period_is_excluded(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['quantity' => '1', 'unit_price' => '600000.00']])
            ->create();

        $invoice->payments()->create([
            'workspace_id' => $workspace->id,
            'amount' => '600000.00',
            'paid_at' => '2026-04-10',
            'method' => PaymentMethod::BankTransfer,
        ]);
        $invoice->recalculatePaymentState();

        $thisMonth = $this->actingAs($user)->get(route('reports.index'))->viewData('profit');
        $lastMonth = $this->actingAs($user)
            ->get(route('reports.index', ['period' => 'last_month']))
            ->viewData('profit');

        $this->assertSame('0.00', $thisMonth['revenue']);
        $this->assertSame('600000.00', $lastMonth['revenue']);
    }

    public function test_returns_on_paid_invoices_reduce_revenue_and_cogs(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = $this->paidInvoice($client, '1000000.00');
        $sale = $this->saleLinkedToInvoice($client, $invoice, '500000.00', '300000.00');

        $this->recordReturn($user, $sale, '1');

        $profit = $this->actingAs($user)
            ->get(route('reports.index'))
            ->viewData('profit');

        $this->assertSame('1000000.00', $profit['paid_revenue']);
        $this->assertSame('500000.00', $profit['returns']);
        $this->assertSame('500000.00', $profit['revenue']);
        $this->assertSame('300000.00', $profit['cogs']);
        $this->assertSame('200000.00', $profit['gross_profit']);
        $this->assertSame('500000.00', $profit['net_profit']);
        $this->assertSame('40.00', $profit['gross_margin']);
        $this->assertSame(1, $profit['returns_count']);
        $this->assertSame(0, $profit['excluded_returns_count']);
    }

    public function test_returns_on_unpaid_invoices_are_disclosed_but_do_not_reduce_revenue(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['quantity' => '1', 'unit_price' => '1000000.00']])
            ->create();

        $sale = $this->saleLinkedToInvoice($client, $invoice, '500000.00', '300000.00');

        $this->recordReturn($user, $sale, '1');

        $response = $this->actingAs($user)->get(route('reports.index'));
        $profit = $response->viewData('profit');

        $this->assertSame('0.00', $profit['revenue']);
        $this->assertSame('0.00', $profit['returns']);
        $this->assertSame(1, $profit['excluded_returns_count']);
        $this->assertSame('500000.00', $profit['excluded_returns_value']);

        $response->assertSee('tidak mengurangi');
    }

    public function test_returns_outside_the_period_do_not_change_current_profit(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = $this->paidInvoice($client, '1000000.00');
        $sale = $this->saleLinkedToInvoice($client, $invoice, '500000.00', '300000.00');

        $this->recordReturn($user, $sale, '1', '2026-04-15');

        $thisMonth = $this->actingAs($user)
            ->get(route('reports.index'))
            ->viewData('profit');
        $lastMonth = $this->actingAs($user)
            ->get(route('reports.index', ['period' => 'last_month']))
            ->viewData('profit');

        $this->assertSame('0.00', $thisMonth['returns']);
        $this->assertSame('1000000.00', $thisMonth['revenue']);
        $this->assertSame('500000.00', $lastMonth['returns']);
    }

    public function test_missing_return_cost_snapshot_is_disclosed(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = $this->paidInvoice($client, '1000000.00');
        $sale = $this->saleLinkedToInvoice($client, $invoice, '500000.00', null);

        $this->recordReturn($user, $sale, '1');

        $response = $this->actingAs($user)->get(route('reports.index'));
        $profit = $response->viewData('profit');

        $this->assertSame(1, $profit['missing_return_cost_items']);
        $response->assertSee('item retur belum memiliki');
    }

    private function paidInvoice(Client $client, string $amount): Invoice
    {
        return Invoice::factory()
            ->forClient($client)
            ->withItems([['quantity' => '1', 'unit_price' => $amount]])
            ->paid($amount)
            ->create();
    }

    private function saleLinkedToInvoice(
        Client $client,
        Invoice $invoice,
        string $unitPrice,
        ?string $costPrice,
    ): Sale {
        $product = Product::factory()->service()->create([
            'workspace_id' => $client->workspace_id,
            'price' => $unitPrice,
            'cost_price' => $costPrice,
        ]);

        return Sale::factory()
            ->withItems([[
                'product_id' => $product->id,
                'description' => $product->name,
                'unit' => $product->unit,
                'quantity' => '2',
                'unit_price' => $unitPrice,
                'cost_price' => $costPrice,
            ]])
            ->create([
                'workspace_id' => $client->workspace_id,
                'client_id' => $client->id,
                'invoice_id' => $invoice->id,
            ]);
    }

    private function recordReturn(User $user, Sale $sale, string $quantity, ?string $date = null): void
    {
        $item = $sale->items()->firstOrFail();

        $this->actingAs($user)
            ->post(route('sales.returns.store', $sale), [
                'return_date' => $date ?? now()->toDateString(),
                'reason' => 'Barang rusak',
                'notes' => null,
                'items' => [
                    ['sale_item_id' => (string) $item->id, 'quantity' => $quantity],
                ],
            ])
            ->assertSessionHasNoErrors();
    }
}
