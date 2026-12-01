<?php

namespace App\Actions;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Workspace;
use App\Models\WorkspaceSubscription;

final class StartWorkspaceSubscription
{
    /**
     * Give a workspace its first subscription. With billing.trial_days set to
     * a positive number, new workspaces start on a Pro trial; otherwise they
     * start on the free plan.
     */
    public function handle(Workspace $workspace): WorkspaceSubscription
    {
        $existing = $workspace->subscription()->with('plan')->first();

        if ($existing instanceof WorkspaceSubscription) {
            return $existing;
        }

        $trialDays = max(0, (int) config('billing.trial_days', 0));
        $proPlan = $this->planOrNull(config('billing.pro_plan_code', 'pro'));

        if ($trialDays > 0 && $proPlan instanceof Plan) {
            return $workspace->subscription()->create([
                'plan_id' => $proPlan->getKey(),
                'status' => SubscriptionStatus::Trialing,
                'billing_cycle' => BillingCycle::Monthly,
                'trial_ends_at' => now()->addDays($trialDays),
                'current_period_start' => now(),
                'current_period_end' => null,
            ]);
        }

        $freePlan = $this->planOrNull(config('billing.free_plan_code', 'free'))
            ?? Plan::query()->orderBy('sort_order')->firstOrFail();

        return $workspace->subscription()->create([
            'plan_id' => $freePlan->getKey(),
            'status' => SubscriptionStatus::Active,
            'billing_cycle' => BillingCycle::Monthly,
            'trial_ends_at' => null,
            'current_period_start' => now(),
            'current_period_end' => null,
        ]);
    }

    private function planOrNull(string $code): ?Plan
    {
        return Plan::query()->where('code', $code)->first();
    }
}
