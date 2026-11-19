<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Support\Money;
use App\Support\SystemStatus;
use App\Support\WorkspaceContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the active workspace dashboard.
     */
    public function __invoke(WorkspaceContext $context, SystemStatus $systemStatus): View
    {
        $workspace = $context->current();

        abort_unless($workspace !== null, 403);

        $status = $systemStatus->overview();

        return view('pages.dashboard', [
            'workspace' => $workspace,
            'role' => $context->role(),
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'membersCount' => $workspace->members()->count(),
            'clientsCount' => Client::query()->count(),
            'recentClients' => Client::query()->latest('id')->limit(5)->get(),
            'projectsCount' => Project::query()->count(),
            'activeProjectsCount' => Project::query()->where('status', ProjectStatus::Active)->count(),
            'overdueTasksCount' => Task::query()
                ->where('status', '!=', TaskStatus::Done->value)
                ->whereDate('due_date', '<', now())
                ->count(),
            'recentProjects' => Project::query()
                ->with('client')
                ->withCount(['tasks', 'tasks as tasks_done_count' => fn ($query) => $query->where('status', TaskStatus::Done)])
                ->latest('id')
                ->limit(4)
                ->get(),
            'outstandingAmount' => Invoice::query()
                ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid])
                ->get()
                ->reduce(
                    fn (string $carry, Invoice $invoice) => Money::add($carry, $invoice->balanceDue()),
                    '0.00',
                ),
            'unpaidInvoicesCount' => Invoice::query()
                ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid])
                ->count(),
            'paidInvoicesCount' => Invoice::query()->where('status', InvoiceStatus::Paid)->count(),
            'recentInvoices' => Invoice::query()->latest('id')->limit(4)->get(),
            'status' => $status,
            'checklist' => $systemStatus->checklist($status),
        ]);
    }
}
