<?php

namespace Tests;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createWorkspaceFor(
        User $user,
        WorkspaceRole $role = WorkspaceRole::Owner,
        ?string $name = null,
        bool $makeCurrent = true,
    ): Workspace {
        $owner = $role === WorkspaceRole::Owner ? $user : User::factory()->create();

        $workspace = Workspace::factory()->create([
            'name' => $name ?? fake()->unique()->company(),
            'owner_id' => $owner->getKey(),
        ]);

        $workspace->members()->attach($owner->getKey(), [
            'role' => WorkspaceRole::Owner->value,
        ]);

        if ($role !== WorkspaceRole::Owner) {
            $workspace->members()->attach($user->getKey(), [
                'role' => $role->value,
            ]);
        }

        if ($makeCurrent) {
            $user->forceFill(['current_workspace_id' => $workspace->getKey()])->save();
        }

        return $workspace;
    }

    protected function attachToWorkspace(User $user, Workspace $workspace, WorkspaceRole $role): void
    {
        $workspace->members()->syncWithoutDetaching([
            $user->getKey() => ['role' => $role->value],
        ]);
    }
}
