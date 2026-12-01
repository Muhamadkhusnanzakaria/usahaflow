<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionRequestStatus;
use App\Http\Requests\StoreSubscriptionRequestRequest;
use App\Models\Plan;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Show the active workspace plan, usage, manual invoices, and request form.
     */
    public function show(WorkspaceContext $context): View
    {
        $workspace = $context->current();
        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('view', $workspace);

        $entitlements = $context->entitlements();
        $requests = $workspace->subscriptionRequests()
            ->with(['requestedPlan', 'requester'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('pages.billing.show', [
            'workspace' => $workspace,
            'role' => $context->role(),
            'entitlements' => $entitlements,
            'subscription' => $entitlements?->subscription(),
            'plan' => $entitlements?->plan(),
            'plans' => Plan::query()->active()->orderBy('sort_order')->get(),
            'usageRows' => $entitlements?->usageRows() ?? [],
            'invoices' => $workspace->platformInvoices()->latest('id')->limit(12)->get(),
            'requests' => $requests,
            'pendingRequest' => $requests->firstWhere('status', SubscriptionRequestStatus::Pending),
            'canManage' => $context->role()?->canManageWorkspace() ?? false,
        ]);
    }

    /**
     * Send a manual plan-change request to the platform team.
     */
    public function requestUpgrade(StoreSubscriptionRequestRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $context->current();
        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('update', $workspace);

        $plan = Plan::query()->findOrFail($request->integer('requested_plan_id'));

        $subscriptionRequest = $workspace->subscriptionRequests()->create([
            'user_id' => $request->user()->getKey(),
            'requested_plan_id' => $plan->getKey(),
            'billing_cycle' => $request->string('billing_cycle')->toString(),
            'note' => $request->validated('note'),
            'status' => SubscriptionRequestStatus::Pending,
        ]);

        AuditTrail::record('subscription_request.created', $subscriptionRequest, [
            'plan' => $plan->code,
            'billing_cycle' => $subscriptionRequest->billing_cycle?->value,
        ]);

        return redirect()
            ->route('billing.show')
            ->with('status', 'Permintaan paket '.$plan->name.' terkirim. Admin akan menghubungi Anda untuk pembayaran manual.');
    }
}
