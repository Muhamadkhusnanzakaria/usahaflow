<?php

namespace App\Http\Controllers;

use App\Support\ReportPeriod;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Show tenant-scoped financial and operational reports for a period.
     */
    public function index(Request $request, WorkspaceContext $context, WorkspaceMetrics $metrics): View
    {
        $workspace = $context->current();

        abort_unless($workspace !== null, 403);

        $period = ReportPeriod::fromRequest($request);

        return view('pages.reports.index', [
            'workspace' => $workspace,
            'role' => $context->role(),
            'period' => $period,
            'clientsCount' => $metrics->totalClients(),
            'projectsCount' => $metrics->totalProjects(),
            'activeProjectsCount' => $metrics->activeProjects(),
            'revenueAmount' => $metrics->revenue($period),
            'paymentsCount' => $metrics->paymentsCount($period),
            'outstandingAmount' => $metrics->outstandingTotal(),
            'unpaidInvoicesCount' => $metrics->unpaidInvoicesCount(),
            'overdueInvoicesCount' => $metrics->overdueInvoicesCount(),
            'overdueAmount' => $metrics->overdueTotal(),
            'revenueByMonth' => $metrics->revenueByMonth($period),
            'topClients' => $metrics->topClients($period),
            'invoiceBreakdown' => $metrics->invoiceBreakdown(),
            'projectBreakdown' => $metrics->projectBreakdown(),
            'overdueInvoices' => $metrics->overdueInvoices(6),
            'profit' => $metrics->profitSummary($period),
            'expensesByCategory' => $metrics->expensesByCategory($period),
        ]);
    }
}
