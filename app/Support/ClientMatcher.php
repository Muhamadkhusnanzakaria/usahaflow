<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;

/**
 * Resolve an optional client reference from imported rows. Email wins over a
 * name, matching is always constrained to the active workspace, and a name must
 * match exactly one client so an import never guesses.
 */
final class ClientMatcher
{
    /**
     * @return Client|false|null null when no reference was supplied, false when
     *                           a reference was supplied but did not match
     */
    public static function resolve(Workspace $workspace, ?string $email, ?string $name): Client|false|null
    {
        if ($email !== null && trim($email) !== '') {
            return Client::query()
                ->withoutGlobalScope(WorkspaceScope::class)
                ->where('workspace_id', $workspace->getKey())
                ->where('email', mb_strtolower(trim($email)))
                ->first() ?? false;
        }

        if ($name === null || trim($name) === '') {
            return null;
        }

        $matches = Client::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->where('workspace_id', $workspace->getKey())
            ->where('name', trim($name))
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : false;
    }
}
