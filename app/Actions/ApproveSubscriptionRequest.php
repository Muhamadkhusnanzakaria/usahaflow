<?php

namespace App\Actions;

use App\Enums\SubscriptionRequestStatus;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;

final class ApproveSubscriptionRequest
{
    public function __construct(private AssignWorkspacePlan $assignPlan) {}

    /**
     * Approve a manual upgrade request and activate the requested plan. This is
     * used after the platform admin confirms the payment out of band.
     */
    public function handle(SubscriptionRequest $request, User $admin, ?string $note = null): SubscriptionRequest
    {
        return DB::transaction(function () use ($request, $admin, $note): SubscriptionRequest {
            $request->loadMissing(['requestedPlan', 'workspace']);

            $this->assignPlan->handle(
                $request->workspace,
                $request->requestedPlan,
                $request->billing_cycle,
            );

            $request->forceFill([
                'status' => SubscriptionRequestStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            AuditTrail::record('subscription_request.approved', $request, [
                'plan' => $request->requestedPlan?->code,
                'billing_cycle' => $request->billing_cycle?->value,
            ]);

            return $request->refresh();
        });
    }
}
