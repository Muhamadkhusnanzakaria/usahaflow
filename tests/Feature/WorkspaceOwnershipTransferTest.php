<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceOwnershipTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_transfer_ownership_to_another_member(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $newOwner = User::factory()->create();
        $this->attachToWorkspace($newOwner, $workspace, WorkspaceRole::Member);

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $newOwner->id,
                'current_password' => 'password',
            ])
            ->assertRedirect(route('settings.show'))
            ->assertSessionHasNoErrors();

        $workspace->refresh();

        $this->assertSame($newOwner->id, $workspace->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->membershipFor($newOwner));
        $this->assertSame(WorkspaceRole::Admin, $workspace->membershipFor($owner));

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'workspace.ownership_transferred',
            'subject_id' => $workspace->id,
        ]);
    }

    public function test_transfer_requires_the_current_password_and_changes_nothing_when_wrong(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $newOwner = User::factory()->create();
        $this->attachToWorkspace($newOwner, $workspace, WorkspaceRole::Admin);

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $newOwner->id,
                'current_password' => 'kata-sandi-salah',
            ])
            ->assertSessionHasErrors('current_password');

        $workspace->refresh();

        $this->assertSame($owner->id, $workspace->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->membershipFor($owner));
        $this->assertSame(WorkspaceRole::Admin, $workspace->membershipFor($newOwner));
    }

    public function test_admin_cannot_transfer_ownership(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $target = User::factory()->create();
        $this->attachToWorkspace($target, $workspace, WorkspaceRole::Member);

        $this->actingAs($admin)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $target->id,
                'current_password' => 'password',
            ])
            ->assertForbidden();

        $this->assertSame($owner->id, $workspace->fresh()->owner_id);
    }

    public function test_transfer_target_must_be_a_workspace_member(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $outsider = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $outsider->id,
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors('member_id');

        $this->assertSame($owner->id, $workspace->fresh()->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->fresh()->membershipFor($owner));
    }

    public function test_owner_cannot_transfer_ownership_to_themselves(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherMember = User::factory()->create();
        $this->attachToWorkspace($otherMember, $workspace, WorkspaceRole::Member);

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $owner->id,
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors('member_id');

        $workspace->refresh();

        $this->assertSame($owner->id, $workspace->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->membershipFor($owner));
    }

    public function test_new_owner_can_transfer_ownership_back(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $newOwner = User::factory()->create();
        $this->attachToWorkspace($newOwner, $workspace, WorkspaceRole::Member);

        $this->actingAs($owner)->post(route('settings.ownership.transfer'), [
            'member_id' => $newOwner->id,
            'current_password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $newOwner->id,
                'current_password' => 'password',
            ])
            ->assertForbidden();

        $this->actingAs($newOwner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $owner->id,
                'current_password' => 'password',
            ])
            ->assertRedirect(route('settings.show'))
            ->assertSessionHasNoErrors();

        $workspace->refresh();

        $this->assertSame($owner->id, $workspace->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->membershipFor($owner));
        $this->assertSame(WorkspaceRole::Admin, $workspace->membershipFor($newOwner));
    }

    public function test_transfer_form_is_visible_only_to_the_owner_with_other_members(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $this->actingAs($owner)
            ->get(route('settings.show'))
            ->assertOk()
            ->assertSee('Transfer kepemilikan')
            ->assertSee($admin->email);

        $this->actingAs($admin)
            ->get(route('settings.show'))
            ->assertOk()
            ->assertDontSee('Transfer kepemilikan');
    }

    public function test_solo_owner_does_not_see_the_transfer_form(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->get(route('settings.show'))
            ->assertOk()
            ->assertDontSee('Transfer kepemilikan');
    }

    public function test_transfer_is_scoped_to_the_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignMember = User::factory()->create();
        $this->attachToWorkspace($foreignMember, $foreignWorkspace, WorkspaceRole::Member);

        $this->actingAs($owner)
            ->post(route('settings.ownership.transfer'), [
                'member_id' => $foreignMember->id,
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors('member_id');

        $this->assertSame($owner->id, $workspace->fresh()->owner_id);
        $this->assertSame($otherOwner->id, $foreignWorkspace->fresh()->owner_id);
    }
}
