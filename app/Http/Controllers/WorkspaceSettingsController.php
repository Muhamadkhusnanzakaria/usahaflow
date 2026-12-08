<?php

namespace App\Http\Controllers;

use App\Actions\TransferWorkspaceOwnershipAction;
use App\Enums\WorkspaceRole;
use App\Http\Requests\UpdateWorkspaceSettingsRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

    public function transferOwnership(
        Request $request,
        WorkspaceContext $context,
        TransferWorkspaceOwnershipAction $transfer,
    ): RedirectResponse {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('transferOwnership', $workspace);

        $data = $request->validate([
            'member_id' => [
                'required',
                'integer',
                Rule::exists('workspace_user', 'user_id')->where('workspace_id', $workspace->getKey()),
            ],
            'current_password' => ['required', 'current_password'],
        ], [
            'member_id.required' => 'Pilih anggota yang akan menjadi pemilik baru.',
            'member_id.exists' => 'Pemilik baru harus anggota workspace ini.',
        ]);

        $newOwner = User::query()->findOrFail((int) $data['member_id']);

        if ((int) $newOwner->getKey() === (int) $request->user()->getKey()) {
            return back()->withErrors([
                'member_id' => 'Pilih anggota lain sebagai pemilik baru.',
            ]);
        }

        $transfer->execute($workspace, $request->user(), $newOwner);

        return redirect()
            ->route('settings.show')
            ->with('status', 'Kepemilikan workspace berhasil ditransfer ke '.$newOwner->name.'. Anda sekarang admin.');
    }
}
