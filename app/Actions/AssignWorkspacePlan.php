<?php

namespace App\Actions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Workspace;
use App\Models\WorkspaceSubscription;
use DateTimeInterface;

final class AssignWorkspacePlan
{
    /**
     * Activate a plan for a workspace. Used by provisioning and by platform
     * admins after a manual payment is received.
     */
    public function handle(
        Workspace $workspace,
        Plan $plan,
        BillingCycle $cycle = BillingCycle::Monthly,
        ?DateTimeInterface $periodEnd = null,
        ?SubscriptionStatus $status = null,
    ): WorkspaceSubscription {
        $status ??= SubscriptionStatus::Active;
        $periodEnd ??= $plan->isFree() ? null : $cycle->addTo(now());

        return WorkspaceSubscription::query()->updateOrCreate(
            ['workspace_id' => $workspace->getKey()],
            [
                'plan_id' => $plan->getKey(),
                'status' => $status,
                'billing_cycle' => $cycle,
                'trial_ends_at' => $status === SubscriptionStatus::Trialing ? $periodEnd : null,
                'current_period_start' => now(),
                'current_period_end' => $status === SubscriptionStatus::Trialing ? null : $periodEnd,
                'canceled_at' => $status === SubscriptionStatus::Canceled ? now() : null,
            ],
        );
    }
}
