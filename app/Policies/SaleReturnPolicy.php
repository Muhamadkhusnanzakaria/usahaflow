<?php

namespace App\Policies;

use App\Models\SaleReturn;
use App\Models\User;
use App\Support\WorkspaceContext;

/**
 * Sale returns are append-only correction documents. Recording is authorized
 * through SalePolicy@recordReturn, while viewing follows workspace membership.
 */
class SaleReturnPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function view(User $user, SaleReturn $saleReturn): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $saleReturn->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }
}
