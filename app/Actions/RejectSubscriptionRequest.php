<?php

namespace App\Actions;

use App\Enums\SubscriptionRequestStatus;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Support\AuditTrail;

final class RejectSubscriptionRequest
{
    public function handle(SubscriptionRequest $request, User $admin, ?string $note = null): SubscriptionRequest
    {
        $request->forceFill([
            'status' => SubscriptionRequestStatus::Rejected,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
            'review_note' => $note,
        ])->save();

        AuditTrail::record('subscription_request.rejected', $request, [
            'plan' => $request->requestedPlan?->code,
        ]);

        return $request->refresh();
    }
}
