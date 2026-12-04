<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Expenses are financial records: every member can view them, while creating,
 * editing, and deleting stay owner/admin only, matching invoices.
 */
class ExpensePolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $this->canAccess($user, $expense);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->canAccess($user, $expense) && $this->canManage($user);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->canAccess($user, $expense) && $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $this->hasActiveMembership($user)
            && $this->context->role()?->canManageExpenses() === true;
    }

    private function canAccess(User $user, Expense $expense): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $expense->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
