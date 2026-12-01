<?php

namespace App\Http\Controllers\Platform;

use App\Actions\AssignWorkspacePlan;
use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWorkspaceSubscriptionRequest;
use App\Models\Plan;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\WorkspaceEntitlements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));
        $planCode = trim((string) $request->input('plan'));

        $workspaces = Workspace::query()
            ->with(['owner', 'subscription.plan'])
            ->withCount([
                'clients' => fn ($query) => $query->withoutGlobalScope(WorkspaceScope::class),
                'projects' => fn ($query) => $query->withoutGlobalScope(WorkspaceScope::class),
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->when($planCode !== '', fn ($query) => $query->whereHas(
                'subscription.plan',
                fn ($plan) => $plan->where('code', $planCode),
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('pages.platform.workspaces.index', [
            'workspaces' => $workspaces,
            'search' => $search,
            'planCode' => $planCode,
            'plans' => Plan::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function show(Workspace $workspace): View
    {
        $workspace->load([
            'owner',
            'subscription.plan',
            'platformInvoices' => fn ($query) => $query->latest('id')->limit(15),
            'subscriptionRequests' => fn ($query) => $query->with(['requestedPlan', 'requester'])->latest('id')->limit(15),
        ]);

        return view('pages.platform.workspaces.show', [
            'workspace' => $workspace,
            'entitlements' => WorkspaceEntitlements::for($workspace),
            'plans' => Plan::query()->orderBy('sort_order')->get(),
            'subscription' => $workspace->subscription,
        ]);
    }

    public function updateSubscription(
        UpdateWorkspaceSubscriptionRequest $request,
        Workspace $workspace,
        AssignWorkspacePlan $assignPlan,
    ): RedirectResponse {
        $plan = Plan::query()->findOrFail($request->integer('plan_id'));
        $cycle = BillingCycle::from($request->string('billing_cycle')->toString());
        $status = SubscriptionStatus::from($request->string('status')->toString());
        $periodEnd = $request->date('period_end') ?? $workspace->subscription?->current_period_end;

        if ($plan->isFree()) {
            $periodEnd = null;
        }

        $subscription = $assignPlan->handle($workspace, $plan, $cycle, $periodEnd, $status);

        AuditTrail::record('subscription.updated', $subscription, [
            'plan' => $plan->code,
            'billing_cycle' => $cycle->value,
            'status' => $status->value,
        ]);

        return redirect()
            ->route('platform.workspaces.show', $workspace)
            ->with('status', 'Langganan '.$workspace->name.' diperbarui ke paket '.$plan->name.'.');
    }
}
