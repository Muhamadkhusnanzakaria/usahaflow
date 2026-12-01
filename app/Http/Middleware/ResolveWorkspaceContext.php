<?php

namespace App\Http\Middleware;

use App\Actions\ProvisionUserWorkspace;
use App\Actions\StartWorkspaceSubscription;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspaceContext
{
    public function __construct(
        private WorkspaceContext $context,
        private ProvisionUserWorkspace $provisioner,
        private StartWorkspaceSubscription $subscriptions,
    ) {}

    /**
     * Resolve the active workspace for the authenticated user.
     *
     * The session is preferred, then the persisted current workspace, then the
     * oldest membership. A stale session value is ignored when the user is no
     * longer a member, which prevents a leaked workspace id from crossing users.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $this->context->forget();

            return $next($request);
        }

        $workspace = $this->resolveWorkspace($user, $request->session()->get('workspace_id'))
            ?? $this->resolveWorkspace($user, $user->current_workspace_id)
            ?? $user->workspaces()
                ->orderBy('workspace_user.created_at')
                ->orderBy('workspaces.id')
                ->first();

        if (! $workspace) {
            $workspace = $this->provisioner->handle($user, 'Ruang Kerja '.$user->name);
        }

        $role = $workspace->membershipFor($user);
        $this->context->set($workspace, $role);

        $subscription = $this->subscriptions->handle($workspace);
        $entitlements = $this->context->entitlements();

        $request->session()->put('workspace_id', $workspace->getKey());

        if ((int) $user->current_workspace_id !== (int) $workspace->getKey()) {
            $user->forceFill(['current_workspace_id' => $workspace->getKey()])->save();
        }

        View::share([
            'currentWorkspace' => $workspace,
            'currentWorkspaceRole' => $role,
            'userWorkspaces' => $user->workspaces()->orderBy('name')->get(),
            'currentSubscription' => $subscription,
            'currentPlan' => $entitlements?->plan(),
            'workspaceEntitlements' => $entitlements,
        ]);

        return $next($request);
    }

    private function resolveWorkspace(User $user, mixed $workspaceId): ?Workspace
    {
        if (! is_numeric($workspaceId)) {
            return null;
        }

        return $user->workspaces()->whereKey((int) $workspaceId)->first();
    }
}
