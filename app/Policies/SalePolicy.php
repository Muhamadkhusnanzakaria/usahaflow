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
            && ! $sale->isVoided()
            && $this->context->role()?->canManageInvoices() === true;
    }

    /**
     * Voiding reverses tracked stock, so it is a financial correction limited
     * to owner and admin. Only sales without an invoice or a recorded return
     * may be voided; those documents are corrected through returns instead.
     */
    public function void(User $user, Sale $sale): bool
    {
        return $this->canAccess($user, $sale)
            && ! $sale->hasInvoice()
            && ! $sale->isVoided()
            && ! $sale->returns()->exists()
            && $this->context->role()?->canVoidSales() === true;
    }

    /**
     * Returns are operational corrections like sales, so every workspace
     * member may record them. Returns stay append-only; there is no edit or
     * delete ability. A voided sale is closed and cannot receive new returns.
     */
    public function recordReturn(User $user, Sale $sale): bool
    {
        return $this->canAccess($user, $sale)
            && ! $sale->isVoided();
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
