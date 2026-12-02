<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Support\WorkspaceContext;

class ProjectPolicy
{
    public function __construct(private WorkspaceContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function view(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function create(User $user): bool
    {
        return $this->hasActiveMembership($user);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->canAccess($user, $project)
            && $this->context->role()?->canDeleteProjects() === true;
    }

    /**
     * Bulk imports create many projects in one action; owner/admin only.
     */
    public function import(User $user): bool
    {
        return $this->hasActiveMembership($user)
            && $this->context->role()?->canImportProjects() === true;
    }

    private function canAccess(User $user, Project $project): bool
    {
        $workspace = $this->context->current();

        return $workspace !== null
            && (int) $project->workspace_id === (int) $workspace->getKey()
            && $workspace->hasMember($user);
    }

    private function hasActiveMembership(User $user): bool
    {
        return $this->context->current()?->hasMember($user) ?? false;
    }
}
