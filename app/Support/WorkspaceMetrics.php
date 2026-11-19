<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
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
