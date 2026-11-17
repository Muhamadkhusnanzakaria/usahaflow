<?php

namespace App\Http\Controllers;

use App\Models\Customer;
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
            'customersCount' => Customer::query()->count(),
            'recentCustomers' => Customer::query()->latest('id')->limit(5)->get(),
            'status' => $status,
            'checklist' => $systemStatus->checklist($status),
        ]);
    }
}
