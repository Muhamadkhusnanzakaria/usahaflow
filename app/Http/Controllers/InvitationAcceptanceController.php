<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Support\AuditTrail;
use App\Support\WorkspaceEntitlements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvitationAcceptanceController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invitation = $this->findInvitation($token);
        $user = $request->user();

        return view('pages.invitations.show', [
            'invitation' => $invitation,
            'state' => $this->state($invitation),
            'user' => $user,
            'emailMatches' => $user instanceof User && $invitation->matchesEmail($user->email),
            'loginUrl' => route('login', [
                'redirect' => route('invitations.show', ['token' => $invitation->token], absolute: false),
            ]),
            'inviteUrl' => $invitation->inviteUrl(),
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->findInvitation($token);
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if (! $invitation->isPending()) {
            return redirect()
                ->route('invitations.show', $invitation->token)
                ->withErrors(['invitation' => 'Undangan ini sudah tidak berlaku.']);
        }

        abort_unless($invitation->matchesEmail($user->email), 403);

        $workspace = $invitation->workspace;
        $alreadyMember = $workspace->hasMember($user);
        $entitlements = WorkspaceEntitlements::for($workspace);
        $memberLimit = $entitlements->limit('members');

        if (! $alreadyMember && $memberLimit !== null && $workspace->members()->count() >= $memberLimit) {
            return redirect()
                ->route('invitations.show', $invitation->token)
                ->withErrors([
                    'invitation' => 'Workspace sudah mencapai batas anggota pada paket '.$entitlements->plan()->name.
                        '. Minta pemilik workspace melakukan upgrade sebelum menerima undangan.',
                ]);
        }

        DB::transaction(function () use ($invitation, $user, $workspace, $alreadyMember): void {
            if (! $alreadyMember) {
                $role = $invitation->role instanceof WorkspaceRole
                    ? $invitation->role
                    : WorkspaceRole::Member;

                $workspace->members()->attach($user->getKey(), [
                    'role' => $role->value,
                ]);
            }

            $invitation->accept($user);

            $user->forceFill(['current_workspace_id' => $workspace->getKey()])->save();
        });

        $request->session()->put('workspace_id', $workspace->getKey());

        AuditTrail::record('workspace.invitation_accepted', $invitation, [
            'workspace_id' => $workspace->getKey(),
            'email' => $invitation->email,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Anda bergabung ke workspace '.$workspace->name.'.');
    }

    private function findInvitation(string $token): WorkspaceInvitation
    {
        return WorkspaceInvitation::query()
            ->with(['workspace', 'inviter'])
            ->where('token', $token)
            ->firstOrFail();
    }

    /**
     * @return 'pending'|'accepted'|'revoked'|'expired'
     */
    private function state(WorkspaceInvitation $invitation): string
    {
        if ($invitation->accepted_at !== null) {
            return 'accepted';
        }

        if ($invitation->revoked_at !== null) {
            return 'revoked';
        }

        if ($invitation->expires_at->isPast()) {
            return 'expired';
        }

        return 'pending';
    }
}
