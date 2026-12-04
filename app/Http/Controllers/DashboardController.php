<?php

namespace App\Http\Controllers;

use App\Support\ReportPeriod;
use App\Support\SystemStatus;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceMetrics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the active workspace dashboard with live, tenant-scoped figures.
     */
    public function __invoke(
        WorkspaceContext $context,
        SystemStatus $systemStatus,
        WorkspaceMetrics $metrics,
    ): View {
        $workspace = $context->current();

        abort_unless($workspace !== null, 403);

        $status = $systemStatus->overview();
        $period = ReportPeriod::fromRequest(request());
        $members = $workspace->members()->orderBy('users.name')->get();

        return view('pages.dashboard', [
            'workspace' => $workspace,
            'role' => $context->role(),
            'period' => $period,
            'members' => $members,
            'membersCount' => $members->count(),
            'clientsCount' => $metrics->totalClients(),
            'recentClients' => $metrics->recentClients(),
            'projectsCount' => $metrics->totalProjects(),
            'activeProjectsCount' => $metrics->activeProjects(),
            'overdueTasksCount' => $metrics->overdueTasks(),
            'recentProjects' => $metrics->recentProjects(),
            'upcomingTasks' => $metrics->upcomingTasks(),
            'revenueAmount' => $metrics->revenue($period),
            'paymentsCount' => $metrics->paymentsCount($period),
            'outstandingAmount' => $metrics->outstandingTotal(),
            'unpaidInvoicesCount' => $metrics->unpaidInvoicesCount(),
            'paidInvoicesCount' => $metrics->paidInvoicesCount(),
            'overdueInvoicesCount' => $metrics->overdueInvoicesCount(),
            'overdueAmount' => $metrics->overdueTotal(),
            'recentInvoices' => $metrics->recentInvoices(),
            'profit' => $metrics->profitSummary($period),
            'status' => $status,
            'checklist' => $systemStatus->checklist($status),
        ]);
    }
}
