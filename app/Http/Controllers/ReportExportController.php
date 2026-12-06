<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\CsvExporter;
use App\Support\ReportPeriod;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceMetrics;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Owner/admin downloads for the cash-basis profit and expense report. Exports
 * follow the active period filter, stay inside the active workspace, and are
 * recorded in the audit trail.
 */
class ReportExportController extends Controller
{
    public function csv(
        Request $request,
        WorkspaceContext $context,
        WorkspaceMetrics $metrics,
    ): StreamedResponse {
        $workspace = $this->authorizeExport($context);
        $period = ReportPeriod::fromRequest($request);
        $profit = $metrics->profitSummary($period);
        $expenses = $metrics->expensesByCategory($period);

        $this->audit($workspace, 'csv', $period);

        return CsvExporter::stream(
            $this->filename('csv', $period),
            ['Bagian', 'Label', 'Nilai'],
            $this->rows($workspace, $period, $profit, $expenses),
        );
    }

    public function pdf(
        Request $request,
        WorkspaceContext $context,
        WorkspaceMetrics $metrics,
    ): Response {
        $workspace = $this->authorizeExport($context);
        $period = ReportPeriod::fromRequest($request);
        $profit = $metrics->profitSummary($period);
        $expenses = $metrics->expensesByCategory($period);

        $this->audit($workspace, 'pdf', $period);

        return Pdf::loadView('pdf.report', [
            'workspace' => $workspace,
            'period' => $period,
            'profit' => $profit,
            'expenses' => $expenses,
            'generatedAt' => now(),
        ])
            ->setPaper('a4')
            ->download($this->filename('pdf', $period));
    }

    /**
     * Flat, spreadsheet-friendly rows: one section/label/value triple per line.
     *
     * @param  array<string, string|int>  $profit
     * @param  array<string, array{category: ExpenseCategory, count: int, total: string}>  $expenses
     * @return list<array{0: string, 1: string, 2: string|int}>
     */
    private function rows(Workspace $workspace, ReportPeriod $period, array $profit, array $expenses): array
    {
        $rows = [
            ['Laporan', 'Workspace', $workspace->name],
            ['Laporan', 'Periode', $period->label()],
            ['Laporan', 'Rentang', $period->rangeLabel()],
            ['Laporan', 'Dibuat', now()->toDateTimeString()],
            ['Ringkasan', 'Pendapatan invoice lunas', $profit['paid_revenue']],
            ['Ringkasan', 'Retur pada invoice lunas', $profit['returns']],
            ['Ringkasan', 'Jumlah retur pada invoice lunas', (string) $profit['returns_count']],
            ['Ringkasan', 'Pendapatan bersih', $profit['revenue']],
            ['Ringkasan', 'HPP neto', $profit['cogs']],
            ['Ringkasan', 'Laba kotor', $profit['gross_profit']],
            ['Ringkasan', 'Margin kotor (%)', $profit['gross_margin']],
            ['Ringkasan', 'Pengeluaran', $profit['expenses']],
            ['Ringkasan', 'Laba bersih', $profit['net_profit']],
        ];

        foreach ($expenses as $row) {
            if ($row['count'] === 0) {
                continue;
            }

            $rows[] = [
                'Pengeluaran',
                $row['category']->label().' ('.$row['count'].' transaksi)',
                $row['total'],
            ];
        }

        $rows[] = ['Disclosure', 'Item penjualan tanpa snapshot modal', (string) $profit['missing_cost_items']];
        $rows[] = ['Disclosure', 'Item retur tanpa snapshot modal', (string) $profit['missing_return_cost_items']];
        $rows[] = ['Disclosure', 'Retur pada invoice belum lunas (jumlah)', (string) $profit['excluded_returns_count']];
        $rows[] = ['Disclosure', 'Retur pada invoice belum lunas (nilai)', $profit['excluded_returns_value']];

        return $rows;
    }

    private function authorizeExport(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);
        abort_unless($context->role()?->canExportReports(), 403);

        return $workspace;
    }

    private function audit(Workspace $workspace, string $type, ReportPeriod $period): void
    {
        AuditTrail::record('report.exported', $workspace, [
            'type' => $type,
            'period' => $period->key,
            'from' => $period->from?->toDateString(),
            'to' => $period->to?->toDateString(),
        ]);
    }

    private function filename(string $extension, ReportPeriod $period): string
    {
        $suffix = $period->key;

        if ($period->isCustom() && $period->from !== null && $period->to !== null) {
            $suffix = $period->from->format('Ymd').'-'.$period->to->format('Ymd');
        }

        return sprintf('usahaflow-laporan-%s-%s.%s', $suffix, now()->format('Y-m-d'), $extension);
    }
}
