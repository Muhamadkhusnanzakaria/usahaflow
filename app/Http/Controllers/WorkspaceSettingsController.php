<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceRole;
use App\Http\Requests\UpdateWorkspaceSettingsRequest;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkspaceSettingsController extends Controller
{
    public function show(WorkspaceContext $context): View
    {
        $workspace = $context->current();
        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('update', $workspace);

        $invitations = $workspace->invitations()
            ->with('inviter')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('pages.settings.show', [
            'workspace' => $workspace,
            'role' => $context->role(),
            'entitlements' => $context->entitlements(),
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'invitations' => $invitations,
            'pendingInvitationsCount' => $workspace->invitations()->pending()->count(),
            'isOwner' => $context->role() === WorkspaceRole::Owner,
        ]);
    }

    public function update(UpdateWorkspaceSettingsRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $context->current();
        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('update', $workspace);

        $workspace->update($request->validated());

        AuditTrail::record('workspace.updated', $workspace, [
            'fields' => array_keys($request->validated()),
        ]);

        return redirect()
            ->route('settings.show')
            ->with('status', 'Pengaturan workspace berhasil disimpan.');
    }
}
