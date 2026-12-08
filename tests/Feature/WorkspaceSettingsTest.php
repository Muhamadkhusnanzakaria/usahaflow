<?php

namespace Tests\Feature;

use App\Actions\AssignWorkspacePlan;
use App\Enums\BillingCycle;
use App\Enums\WorkspaceRole;
use App\Mail\WorkspaceInvitationMail;
use App\Models\Plan;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WorkspaceSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_workspace_identity_and_billing_email(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->get(route('settings.show'))
            ->assertOk()
            ->assertSee('Workspace &amp; anggota', false);

        $this->actingAs($owner)
            ->patch(route('settings.update'), [
                'name' => 'Studio Baru',
                'billing_email' => 'keuangan@studio.test',
            ])
            ->assertRedirect(route('settings.show'))
            ->assertSessionHasNoErrors();

        $workspace->refresh();

        $this->assertSame('Studio Baru', $workspace->name);
        $this->assertSame('keuangan@studio.test', $workspace->billing_email);
    }

    public function test_member_cannot_open_workspace_settings(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('settings.show'))->assertForbidden();
    }

    public function test_sidebar_hides_workspace_settings_link_from_members(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);
        $member->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('settings.show'));

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('settings.show'));
    }

    public function test_owner_can_change_a_member_role_and_remove_them(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($owner)
            ->patch(route('settings.members.update', $member), ['role' => WorkspaceRole::Admin->value])
            ->assertRedirect(route('settings.show'));

        $this->assertSame(WorkspaceRole::Admin, $workspace->membershipFor($member));

        $this->actingAs($owner)
            ->delete(route('settings.members.destroy', $member))
            ->assertRedirect(route('settings.show'));

        $this->assertFalse($workspace->fresh()->hasMember($member));
        $this->assertNull($member->fresh()->current_workspace_id);
    }

    public function test_admin_cannot_change_roles_or_remove_members(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($admin)
            ->patch(route('settings.members.update', $member), ['role' => WorkspaceRole::Admin->value])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('settings.members.destroy', $member))
            ->assertForbidden();
    }

    public function test_free_plan_cannot_invite_extra_members(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('settings.invitations.store'), [
                'email' => 'rekan@example.test',
                'role' => WorkspaceRole::Member->value,
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, $workspace->invitations()->count());
        Mail::assertNothingSent();
    }

    public function test_pro_plan_owner_can_invite_a_teammate(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        $this->actingAs($owner)
            ->post(route('settings.invitations.store'), [
                'email' => 'Rekan@Example.Test',
                'role' => WorkspaceRole::Admin->value,
            ])
            ->assertRedirect(route('settings.show'))
            ->assertSessionHasNoErrors();

        $invitation = $workspace->invitations()->firstOrFail();

        $this->assertSame('rekan@example.test', $invitation->email);
        $this->assertSame(WorkspaceRole::Admin, $invitation->role);
        $this->assertSame(64, strlen($invitation->token));
        $this->assertTrue($invitation->isPending());

        Mail::assertSent(WorkspaceInvitationMail::class, function (WorkspaceInvitationMail $mail) use ($invitation): bool {
            return $mail->invitation->is($invitation)
                && $mail->hasTo('rekan@example.test');
        });
    }

    public function test_duplicate_pending_invitation_is_rejected(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        WorkspaceInvitation::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'rekan@example.test',
            'invited_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->post(route('settings.invitations.store'), [
                'email' => 'rekan@example.test',
                'role' => WorkspaceRole::Member->value,
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, $workspace->invitations()->count());
    }

    public function test_guest_can_open_an_invitation_link(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $invitation = WorkspaceInvitation::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'baru@example.test',
            'invited_by' => $owner->id,
        ]);

        $this->get(route('invitations.show', ['token' => $invitation->token]))
            ->assertOk()
            ->assertSee($workspace->name)
            ->assertSee('baru@example.test')
            ->assertSee('Masuk untuk menerima');
    }

    public function test_invited_user_can_accept_and_join_the_workspace(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create(['email' => 'baru@example.test']);
        $workspace = $this->createWorkspaceFor($owner);
        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        $invitation = WorkspaceInvitation::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'baru@example.test',
            'role' => WorkspaceRole::Admin,
            'invited_by' => $owner->id,
        ]);

        $this->actingAs($invitee)
            ->post(route('invitations.accept', ['token' => $invitation->token]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertTrue($workspace->fresh()->hasMember($invitee));
        $this->assertSame(WorkspaceRole::Admin, $workspace->fresh()->membershipFor($invitee));
        $this->assertSame($workspace->id, $invitee->fresh()->current_workspace_id);

        $invitation->refresh();
        $this->assertNotNull($invitation->accepted_at);
        $this->assertSame($invitee->id, $invitation->accepted_by);
    }

    public function test_invitation_email_must_match_the_signed_in_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create(['email' => 'lain@example.test']);
        $workspace = $this->createWorkspaceFor($owner);
        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        $invitation = WorkspaceInvitation::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'baru@example.test',
            'invited_by' => $owner->id,
        ]);

        $this->actingAs($other)
            ->post(route('invitations.accept', ['token' => $invitation->token]))
            ->assertForbidden();

        $this->assertFalse($workspace->fresh()->hasMember($other));
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create(['email' => 'baru@example.test']);
        $workspace = $this->createWorkspaceFor($owner);

        $invitation = WorkspaceInvitation::factory()->expired()->create([
            'workspace_id' => $workspace->id,
            'email' => 'baru@example.test',
            'invited_by' => $owner->id,
        ]);

        $this->actingAs($invitee)
            ->post(route('invitations.accept', ['token' => $invitation->token]))
            ->assertRedirect(route('invitations.show', ['token' => $invitation->token]))
            ->assertSessionHasErrors('invitation');

        $this->assertFalse($workspace->fresh()->hasMember($invitee));
    }

    public function test_owner_can_revoke_a_pending_invitation(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        $invitation = WorkspaceInvitation::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'baru@example.test',
            'invited_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('settings.invitations.destroy', $invitation))
            ->assertRedirect(route('settings.show'));

        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertFalse($invitation->fresh()->isPending());
    }

    private function plan(string $code): Plan
    {
        return Plan::query()->where('code', $code)->firstOrFail();
    }
}
