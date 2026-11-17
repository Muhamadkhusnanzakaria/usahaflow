<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Support\WorkspaceContext;

class CustomerPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->canAccess($user, $customer);
    }

    public function create(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->canAccess($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->canAccess($user, $customer)
            && $this->context->role()?->canDeleteCustomers() === true;
    }

    private function canAccess(User $user, Customer $customer): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $customer->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
