<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkspaceInvitationRequest;
use App\Mail\WorkspaceInvitationMail;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class WorkspaceInvitationController extends Controller
{
    /**
     * Invite a teammate by email. A pending invitation consumes one seat until
     * it is accepted or revoked.
     */
    public function store(StoreWorkspaceInvitationRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $this->workspace($context);

        Gate::authorize('update', $workspace);

        $invitation = $workspace->invitations()->create([
            'email' => mb_strtolower(trim($request->string('email')->toString())),
            'role' => $request->string('role')->toString(),
            'token' => Str::random(64),
            'invited_by' => $request->user()->getKey(),
            'expires_at' => now()->addDays(7),
        ]);

        AuditTrail::record('workspace.invitation_sent', $invitation, [
            'email' => $invitation->email,
            'role' => $invitation->role?->value,
        ]);

        try {
            Mail::to($invitation->email)->send(new WorkspaceInvitationMail($invitation));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('settings.show')
                ->with('status', 'Undangan dibuat, tetapi email gagal dikirim. Salin tautan undangan dari daftar di bawah.');
        }

        return redirect()
            ->route('settings.show')
            ->with('status', 'Undangan dikirim ke '.$invitation->email.'.');
    }

    public function destroy(WorkspaceInvitation $invitation, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $this->workspace($context);

        Gate::authorize('update', $workspace);

        abort_unless((int) $invitation->workspace_id === (int) $workspace->getKey(), 404);

        if ($invitation->accepted_at === null && $invitation->revoked_at === null) {
            $invitation->revoke();
        }

        AuditTrail::record('workspace.invitation_revoked', $invitation, [
            'email' => $invitation->email,
        ]);

        return redirect()
            ->route('settings.show')
            ->with('status', 'Undangan untuk '.$invitation->email.' dibatalkan.');
    }

    private function workspace(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        return $workspace;
    }
}
