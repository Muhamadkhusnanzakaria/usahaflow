<?php

namespace App\Support;

use App\Enums\WorkspaceRole;
use App\Models\Workspace;

final class WorkspaceContext
{
    private ?Workspace $workspace = null;

    private ?WorkspaceRole $role = null;

    private ?WorkspaceEntitlements $entitlements = null;

    public function set(?Workspace $workspace, ?WorkspaceRole $role = null): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
        $this->entitlements = null;
    }

    public function forget(): void
    {
        $this->set(null);
    }

    public function current(): ?Workspace
    {
        return $this->workspace;
    }

    public function id(): ?int
    {
        return $this->workspace?->getKey();
    }

    public function role(): ?WorkspaceRole
    {
        return $this->role;
    }

    public function isActive(): bool
    {
        return $this->workspace !== null;
    }

    public function entitlements(): ?WorkspaceEntitlements
    {
        if ($this->workspace === null) {
            return null;
        }

        return $this->entitlements ??= WorkspaceEntitlements::for($this->workspace);
    }
}
