<?php

namespace App\Mail;

use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public WorkspaceInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan bergabung ke '.$this->invitation->workspace->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.workspace-invitation',
            with: [
                'workspaceName' => $this->invitation->workspace->name,
                'inviterName' => $this->invitation->inviter?->name ?? 'Admin workspace',
                'roleLabel' => $this->invitation->role->label(),
                'expiresAt' => $this->invitation->expires_at->translatedFormat('d F Y H:i'),
                'acceptUrl' => $this->invitation->inviteUrl(),
            ],
        );
    }
}
