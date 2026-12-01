<?php

namespace App\Actions;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProvisionUserWorkspace
{
    public function __construct(private StartWorkspaceSubscription $startSubscription) {}

    /**
     * Create a workspace owned by the user and make it their active workspace.
     */
    public function handle(User $user, string $name): Workspace
    {
        return DB::transaction(function () use ($user, $name): Workspace {
            $workspace = Workspace::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'owner_id' => $user->getKey(),
            ]);

            $workspace->members()->attach($user->getKey(), [
                'role' => WorkspaceRole::Owner->value,
            ]);

            $this->startSubscription->handle($workspace);

            $user->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

            return $workspace;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? Str::limit($base, 120, '') : 'workspace';
        $slug = $base;
        $suffix = 2;

        while (Workspace::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
