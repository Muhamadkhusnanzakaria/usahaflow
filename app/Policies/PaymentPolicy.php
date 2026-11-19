<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Recording or removing a manual payment mutates financial data, so it is
 * limited to owner and admin; every member can view payments.
 */
class PaymentPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->canAccess($user, $payment);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $this->canAccess($user, $payment) && $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $this->context->role()?->canManageInvoices() === true;
    }

    private function canAccess(User $user, Payment $payment): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $payment->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
