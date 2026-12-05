<?php

namespace App\Support;

use App\Enums\ExpenseCategory;
use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for dashboard and report figures.
 *
 * Every value is derived from the active workspace through the models' global
 * scopes. Aggregates run in SQL so page cost does not grow with the number of
 * invoices, payments, or clients.
 */
final class WorkspaceMetrics
{
    public function totalClients(): int
    {
        return Client::query()->count();
    }

    public function totalProjects(): int
    {
        return Project::query()->count();
    }

    public function activeProjects(): int
    {
        return Project::query()->where('status', ProjectStatus::Active)->count();
    }

    public function overdueTasks(): int
    {
        return Task::query()
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereDate('due_date', '<', Carbon::today())
            ->count();
    }

    /**
     * Revenue is the sum of non-deleted payments dated inside the period.
     */
    public function revenue(ReportPeriod $period): string
    {
        $query = $period->applyTo(Payment::query(), 'paid_at');

        return Money::round((string) $query->sum('amount'));
    }

    public function paymentsCount(ReportPeriod $period): int
    {
        return $period->applyTo(Payment::query(), 'paid_at')->count();
    }

    /**
     * Remaining balance on issued and partially paid invoices, as of now.
     */
    public function outstandingTotal(): string
    {
        return $this->sumInvoiceBalance(
            Invoice::query()->whereIn('status', InvoiceStatus::payableStates()),
        );
    }

    public function unpaidInvoicesCount(): int
    {
        return Invoice::query()
            ->whereIn('status', InvoiceStatus::payableStates())
            ->count();
    }

    public function paidInvoicesCount(): int
    {
        return Invoice::query()->where('status', InvoiceStatus::Paid)->count();
    }

    /**
     * Invoices past their due date that still have a remaining balance.
     */
    public function overdueInvoicesCount(): int
    {
        return $this->overdueInvoiceQuery()->count();
    }

    public function overdueTotal(): string
    {
        return $this->sumInvoiceBalance($this->overdueInvoiceQuery());
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function overdueInvoices(int $limit = 5): Collection
    {
        return $this->overdueInvoiceQuery()
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Client>
     */
    public function recentClients(int $limit = 5): Collection
    {
        return Client::query()->latest('id')->limit($limit)->get();
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function recentInvoices(int $limit = 4): Collection
    {
        return Invoice::query()->latest('id')->limit($limit)->get();
    }

    /**
     * @return Collection<int, Project>
     */
    public function recentProjects(int $limit = 4): Collection
    {
        return Project::query()
            ->with('client')
            ->withCount([
                'tasks',
                'tasks as tasks_done_count' => fn ($query) => $query->where('status', TaskStatus::Done),
            ])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Open tasks due today or later, nearest deadline first.
     *
     * @return Collection<int, Task>
     */
    public function upcomingTasks(int $limit = 5): Collection
    {
        return Task::query()
            ->with('project')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', Carbon::today())
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Revenue grouped by month inside the selected period (up to 12 rows).
     *
     * @return Collection<int, array{key: string, label: string, total: string, payments: int}>
     */
    public function revenueByMonth(ReportPeriod $period, int $limit = 12): Collection
    {
        $end = ($period->to ?? Carbon::now())->copy()->startOfMonth();
        $start = ($period->from ?? $end->copy()->subMonthsNoOverflow($limit - 1))->copy()->startOfMonth();

        if ($start->diffInMonths($end) >= $limit) {
            $start = $end->copy()->subMonthsNoOverflow($limit - 1);
        }

        $query = Payment::query()
            ->whereDate('paid_at', '>=', ($period->from?->greaterThan($start) ? $period->from : $start)->toDateString())
            ->whereDate('paid_at', '<=', ($period->to ?? $end->copy()->endOfMonth())->toDateString())
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month_key, COUNT(*) as payments_count, COALESCE(SUM(amount), 0) as revenue")
            ->groupBy('month_key')
            ->orderBy('month_key');

        $rows = $query->get()->keyBy('month_key');

        $months = collect();
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->format('Y-m');
            $row = $rows->get($key);

            $months->push([
                'key' => $key,
                'label' => $cursor->translatedFormat('M Y'),
                'total' => Money::round((string) ($row->revenue ?? '0')),
                'payments' => (int) ($row->payments_count ?? 0),
            ]);

            $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * Clients ranked by revenue inside the period, using the invoice snapshot
     * name so historical reports stay stable after a client is renamed.
     *
     * @return Collection<int, array{client_name: string, revenue: string, payments: int}>
     */
    public function topClients(ReportPeriod $period, int $limit = 5): Collection
    {
        $query = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->selectRaw('invoices.client_name as client_name, COUNT(payments.id) as payments_count, COALESCE(SUM(payments.amount), 0) as revenue')
            ->groupBy('invoices.client_name')
            ->orderByDesc('revenue')
            ->limit($limit);

        $period->applyTo($query, 'payments.paid_at');

        return $query->get()->map(fn (Payment $row): array => [
            'client_name' => (string) $row->client_name,
            'revenue' => Money::round((string) $row->revenue),
            'payments' => (int) $row->payments_count,
        ]);
    }

    /**
     * Invoice counts and balances grouped by status.
     *
     * @return array<string, array{status: InvoiceStatus, count: int, total: string, paid: string, balance: string}>
     */
    public function invoiceBreakdown(): array
    {
        $rows = Invoice::query()
            ->selectRaw('status, COUNT(*) as invoice_count, COALESCE(SUM(total), 0) as total, COALESCE(SUM(paid_amount), 0) as paid, COALESCE(SUM(total - paid_amount), 0) as balance')
            ->groupBy('status')
            ->get()
            ->keyBy(fn (Invoice $row): string => $row->status instanceof InvoiceStatus
                ? $row->status->value
                : (string) $row->status);

        $breakdown = [];

        foreach (InvoiceStatus::cases() as $status) {
            $row = $rows->get($status->value);

            $breakdown[$status->value] = [
                'status' => $status,
                'count' => (int) ($row->invoice_count ?? 0),
                'total' => Money::round((string) ($row->total ?? '0')),
                'paid' => Money::round((string) ($row->paid ?? '0')),
                'balance' => Money::round((string) ($row->balance ?? '0')),
            ];
        }

        return $breakdown;
    }

    /**
     * Project counts grouped by status.
     *
     * @return array<string, array{status: ProjectStatus, count: int}>
     */
    public function projectBreakdown(): array
    {
        $counts = Project::query()
            ->selectRaw('status, COUNT(*) as project_count')
            ->groupBy('status')
            ->pluck('project_count', 'status');

        $breakdown = [];

        foreach (ProjectStatus::cases() as $status) {
            $breakdown[$status->value] = [
                'status' => $status,
                'count' => (int) ($counts[$status->value] ?? 0),
            ];
        }

        return $breakdown;
    }

    /**
     * Revenue recognised on a cash basis: a paid invoice counts once, on the
     * date of its final payment. Partially paid invoices are excluded so the
     * figure never mixes collected cash with outstanding balances.
     */
    public function paidInvoiceRevenue(ReportPeriod $period): string
    {
        $query = $this->settledPaidInvoiceQuery($period);

        return Money::round((string) $query->sum('invoices.total'));
    }

    public function expensesTotal(ReportPeriod $period): string
    {
        $query = $period->applyTo(Expense::query(), 'expense_date');

        return Money::round((string) $query->sum('amount'));
    }

    /**
     * Expense totals grouped by category for the selected period.
     *
     * @return array<string, array{category: ExpenseCategory, count: int, total: string}>
     */
    public function expensesByCategory(ReportPeriod $period): array
    {
        $rows = $period->applyTo(Expense::query(), 'expense_date')
            ->selectRaw('category, COUNT(*) as expense_count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('category')
            ->get()
            ->keyBy(fn (Expense $row): string => $row->category instanceof ExpenseCategory
                ? $row->category->value
                : (string) $row->category);

        $breakdown = [];

        foreach (ExpenseCategory::cases() as $category) {
            $row = $rows->get($category->value);

            $breakdown[$category->value] = [
                'category' => $category,
                'count' => (int) ($row->expense_count ?? 0),
                'total' => Money::round((string) ($row->total ?? '0')),
            ];
        }

        return $breakdown;
    }

    /**
     * Cost of goods sold for sales linked to the paid invoices recognised in
     * the period. Rows without a cost snapshot contribute zero and are counted
     * so the report can disclose the limitation.
     *
     * @return array{cogs: string, missing_cost_items: int}
     */
    public function costOfGoodsSold(ReportPeriod $period): array
    {
        $invoiceIds = $this->settledPaidInvoiceQuery($period)->select('invoices.id');

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereNotNull('sales.invoice_id')
            ->whereIn('sales.invoice_id', $invoiceIds)
            ->selectRaw('COALESCE(SUM(sale_items.quantity * COALESCE(sale_items.cost_price, 0)), 0) as cogs')
            ->selectRaw('COALESCE(SUM(CASE WHEN sale_items.cost_price IS NULL THEN 1 ELSE 0 END), 0) as missing')
            ->first();

        return [
            'cogs' => Money::round((string) ($rows->cogs ?? '0')),
            'missing_cost_items' => (int) ($rows->missing ?? 0),
        ];
    }

    /**
     * Returns valued against paid invoices inside the period. Returns on
     * unpaid or non-invoiced sales restored stock but never reduced recognised
     * cash, so they are excluded from the deduction and reported separately.
     *
     * @return array{value: string, cost: string, missing_cost_items: int, count: int, excluded_count: int, excluded_value: string}
     */
    public function returnsImpact(ReportPeriod $period): array
    {
        $paidReturns = $this->paidInvoiceReturnQuery($period)
            ->selectRaw('COUNT(*) as return_count, COALESCE(SUM(sale_returns.total), 0) as total')
            ->first();

        $cost = $this->paidInvoiceReturnQuery($period, includeItems: true)
            ->selectRaw('COALESCE(SUM(sale_return_items.quantity * COALESCE(sale_return_items.cost_price, 0)), 0) as cost')
            ->selectRaw('COALESCE(SUM(CASE WHEN sale_return_items.cost_price IS NULL THEN 1 ELSE 0 END), 0) as missing')
            ->first();

        $all = $period->applyTo(SaleReturn::query(), 'sale_returns.return_date')
            ->selectRaw('COUNT(*) as return_count, COALESCE(SUM(sale_returns.total), 0) as total')
            ->first();

        $paidValue = Money::round((string) ($paidReturns->total ?? '0'));
        $paidCount = (int) ($paidReturns->return_count ?? 0);
        $allValue = Money::round((string) ($all->total ?? '0'));
        $allCount = (int) ($all->return_count ?? 0);

        return [
            'value' => $paidValue,
            'cost' => Money::round((string) ($cost->cost ?? '0')),
            'missing_cost_items' => (int) ($cost->missing ?? 0),
            'count' => $paidCount,
            'excluded_count' => max(0, $allCount - $paidCount),
            'excluded_value' => Money::sub($allValue, $paidValue),
        ];
    }

    /**
     * Returns linked to sales whose invoice is fully paid and whose return
     * date falls inside the period. The query always starts from SaleReturn so
     * the workspace scope applies, then guards the joins with matching
     * workspace columns.
     *
     * @return Builder<SaleReturn>
     */
    private function paidInvoiceReturnQuery(ReportPeriod $period, bool $includeItems = false): Builder
    {
        $query = SaleReturn::query();

        if ($includeItems) {
            $query->join('sale_return_items', 'sale_return_items.sale_return_id', '=', 'sale_returns.id');
        }

        $query
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->join('invoices', 'invoices.id', '=', 'sales.invoice_id')
            ->where('invoices.status', InvoiceStatus::Paid->value)
            ->whereColumn('sales.workspace_id', 'sale_returns.workspace_id');

        return $period->applyTo($query, 'sale_returns.return_date');
    }

    /**
     * Cash-basis profit summary for one period. Net revenue subtracts returns
     * on paid invoices, and net COGS reverses the cost of the returned items,
     * so the figures stay comparable with the cash actually recognised.
     *
     * @return array{paid_revenue: string, returns: string, revenue: string, expenses: string, cogs: string, gross_profit: string, net_profit: string, gross_margin: string, missing_cost_items: int, missing_return_cost_items: int, returns_count: int, excluded_returns_count: int, excluded_returns_value: string}
     */
    public function profitSummary(ReportPeriod $period): array
    {
        $paidRevenue = $this->paidInvoiceRevenue($period);
        $returns = $this->returnsImpact($period);
        $expenses = $this->expensesTotal($period);
        $cost = $this->costOfGoodsSold($period);

        $revenue = Money::sub($paidRevenue, $returns['value']);
        $cogs = Money::sub($cost['cogs'], $returns['cost']);
        $gross = Money::sub($revenue, $cogs);
        $net = Money::sub($revenue, $expenses);
        $margin = Money::isZero($revenue)
            ? '0.00'
            : Money::mul(Money::divide($gross, $revenue, 6), '100');

        return [
            'paid_revenue' => $paidRevenue,
            'returns' => $returns['value'],
            'revenue' => $revenue,
            'expenses' => $expenses,
            'cogs' => $cogs,
            'gross_profit' => $gross,
            'net_profit' => $net,
            'gross_margin' => $margin,
            'missing_cost_items' => $cost['missing_cost_items'],
            'missing_return_cost_items' => $returns['missing_cost_items'],
            'returns_count' => $returns['count'],
            'excluded_returns_count' => $returns['excluded_count'],
            'excluded_returns_value' => $returns['excluded_value'],
        ];
    }

    /**
     * Paid invoices recognised in the period, keyed by their final payment date.
     *
     * @return Builder<Invoice>
     */
    private function settledPaidInvoiceQuery(ReportPeriod $period): Builder
    {
        $settlements = Payment::query()
            ->selectRaw('invoice_id, MAX(paid_at) as settled_at')
            ->groupBy('invoice_id');

        $query = Invoice::query()
            ->joinSub($settlements, 'settlements', fn ($join) => $join
                ->on('settlements.invoice_id', '=', 'invoices.id'))
            ->where('invoices.status', InvoiceStatus::Paid->value);

        return $period->applyTo($query, 'settlements.settled_at');
    }

    /**
     * @param  Builder<Invoice>  $query
     */
    private function sumInvoiceBalance(Builder $query): string
    {
        $value = $query
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as aggregate')
            ->value('aggregate');

        return Money::round((string) $value);
    }

    /**
     * @return Builder<Invoice>
     */
    private function overdueInvoiceQuery(): Builder
    {
        return Invoice::query()
            ->whereIn('status', InvoiceStatus::payableStates())
            ->whereDate('due_date', '<', Carbon::today());
    }
}
