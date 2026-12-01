<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceRole;
use App\Http\Requests\UpdateWorkspaceMemberRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceMemberController extends Controller
{
    public function update(
        UpdateWorkspaceMemberRequest $request,
        User $member,
        WorkspaceContext $context,
    ): RedirectResponse {
        $workspace = $this->workspace($context);

        abort_unless($workspace->hasMember($member) && ! $workspace->isOwnedBy($member), 403);

        $role = WorkspaceRole::from($request->string('role')->toString());

        $workspace->members()->updateExistingPivot($member->getKey(), [
            'role' => $role->value,
        ]);

        AuditTrail::record('workspace.member_role_updated', $member, [
            'workspace_id' => $workspace->getKey(),
            'role' => $role->value,
        ]);

        return redirect()
            ->route('settings.show')
            ->with('status', 'Peran '.$member->name.' diubah menjadi '.$role->label().'.');
    }

    public function destroy(Request $request, User $member, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $this->workspace($context);

        abort_unless($context->role() === WorkspaceRole::Owner, 403);
        abort_if($workspace->isOwnedBy($member) || (int) $member->getKey() === (int) $request->user()->getKey(), 403);
        abort_unless($workspace->hasMember($member), 404);

        $workspace->members()->detach($member->getKey());

        if ((int) $member->current_workspace_id === (int) $workspace->getKey()) {
            $member->forceFill(['current_workspace_id' => null])->save();
        }

        AuditTrail::record('workspace.member_removed', $member, [
            'workspace_id' => $workspace->getKey(),
            'email' => $member->email,
        ]);

        return redirect()
            ->route('settings.show')
            ->with('status', $member->name.' dikeluarkan dari workspace.');
    }

    private function workspace(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        return $workspace;
    }
}
