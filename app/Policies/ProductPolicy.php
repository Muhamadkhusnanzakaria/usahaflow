<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Products are master data: every member can view and maintain them, while
 * deletion stays owner/admin only.
 */
class ProductPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->canAccess($user, $product);
    }

    public function create(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->canAccess($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->canAccess($user, $product)
            && $this->context->role()?->canDeleteProducts() === true;
    }

    /**
     * Stock adjustments are operational work, so every member may record them.
     */
    public function adjustStock(User $user, Product $product): bool
    {
        return $this->canAccess($user, $product);
    }

    private function canAccess(User $user, Product $product): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $product->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
