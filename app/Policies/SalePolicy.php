<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Sales are operational records: every workspace member may record and view
 * them. Turning a sale into an invoice is a financial action restricted to
 * owner and admin, and each sale can be invoiced once.
 */
class SalePolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Sale $sale): bool
    {
        return $this->canAccess($user, $sale);
    }

    public function create(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function invoice(User $user, Sale $sale): bool
    {
        return $this->canAccess($user, $sale)
            && ! $sale->hasInvoice()
            && $this->context->role()?->canManageInvoices() === true;
    }

    /**
     * Returns are operational corrections like sales, so every workspace
     * member may record them. Returns stay append-only; there is no edit or
     * delete ability.
     */
    public function recordReturn(User $user, Sale $sale): bool
    {
        return $this->canAccess($user, $sale);
    }

    private function canAccess(User $user, Sale $sale): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $sale->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
