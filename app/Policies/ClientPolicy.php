<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;
use App\Support\WorkspaceContext;

class ClientPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client);
    }

    public function create(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client);
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client)
            && $this->context->role()?->canDeleteClients() === true;
    }

    public function archive(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client);
    }

    public function restore(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client);
    }

    /**
     * A portal link exposes the client's invoice history, so only owner and
     * admin may create or rotate it.
     */
    public function sharePortal(User $user, Client $client): bool
    {
        return $this->canAccess($user, $client)
            && $this->context->role()?->canShareClientPortal() === true;
    }

    /**
     * Bulk imports create many clients in one action; owner/admin only.
     */
    public function import(User $user): bool
    {
        return $this->hasActiveMembership($user)
            && $this->context->role()?->canImportClients() === true;
    }

    private function canAccess(User $user, Client $client): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $client->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
