<?php

namespace App\Http\Controllers\Platform;

use App\Enums\PlatformInvoiceStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\PlatformInvoice;
use App\Models\SubscriptionRequest;
use App\Models\Workspace;
use App\Models\WorkspaceSubscription;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $accessGranting = WorkspaceSubscription::query()->accessGranting();

        return view('pages.platform.dashboard', [
            'workspacesCount' => Workspace::query()->count(),
            'subscribedCount' => (clone $accessGranting)->count(),
            'proCount' => (clone $accessGranting)
                ->whereHas('plan', fn ($query) => $query->where('code', config('billing.pro_plan_code', 'pro')))
                ->count(),
            'pendingRequestsCount' => SubscriptionRequest::query()
                ->where('status', SubscriptionRequestStatus::Pending)
                ->count(),
            'openInvoicesCount' => PlatformInvoice::query()
                ->whereIn('status', [PlatformInvoiceStatus::Draft, PlatformInvoiceStatus::Issued])
                ->count(),
            'revenueThisMonth' => PlatformInvoice::query()
                ->where('status', PlatformInvoiceStatus::Paid)
                ->where('paid_at', '>=', now()->startOfMonth())
                ->sum('amount'),
            'expiringSoon' => WorkspaceSubscription::query()
                ->accessGranting()
                ->whereNotNull('current_period_end')
                ->whereBetween('current_period_end', [now(), now()->addDays(14)])
                ->with(['workspace', 'plan'])
                ->orderBy('current_period_end')
                ->limit(8)
                ->get(),
            'recentRequests' => SubscriptionRequest::query()
                ->with(['workspace', 'requestedPlan', 'requester'])
                ->latest('id')
                ->limit(6)
                ->get(),
            'recentInvoices' => PlatformInvoice::query()
                ->with('workspace')
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }
}
