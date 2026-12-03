<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Financial documents are viewable by every workspace member, but only owner
 * and admin may create, edit, issue, or delete them.
 */
class InvoicePolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->canAccess($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * Bulk imports create many draft invoices in one action; owner/admin only.
     */
    public function import(User $user): bool
    {
        return $this->hasActiveMembership($user)
            && $this->context->role()?->canImportInvoices() === true;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->canAccess($user, $invoice)
            && $this->canManage($user)
            && $invoice->isDraft();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->canAccess($user, $invoice)
            && $this->canManage($user)
            && $invoice->isDraft();
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $this->canAccess($user, $invoice)
            && $this->canManage($user)
            && $invoice->isDraft();
    }

    /**
     * Issued invoices may be emailed or reshared by owner/admin. Members can
     * view and download, but do not broadcast documents on behalf of the
     * workspace.
     */
    public function send(User $user, Invoice $invoice): bool
    {
        return $this->canAccess($user, $invoice)
            && $this->canManage($user)
            && ! $invoice->isDraft();
    }

    private function canManage(User $user): bool
    {
        return $this->context->role()?->canManageInvoices() === true;
    }

    private function canAccess(User $user, Invoice $invoice): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $invoice->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
