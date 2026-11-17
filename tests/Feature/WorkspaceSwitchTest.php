<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_to_a_workspace_they_belong_to(): void
    {
        $user = User::factory()->create();
        $first = $this->createWorkspaceFor($user, name: 'Workspace Pertama');
        $second = $this->createWorkspaceFor($user, name: 'Workspace Kedua', makeCurrent: false);

        $response = $this->actingAs($user)
            ->from('/')
            ->post(route('workspaces.switch', $second));

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Workspace aktif diubah ke Workspace Kedua.')
            ->assertSessionHas('workspace_id', $second->id);

        $this->assertSame($second->id, $user->refresh()->current_workspace_id);
        $this->assertNotSame($first->id, $user->current_workspace_id);
    }

    public function test_user_cannot_switch_to_a_workspace_they_do_not_belong_to(): void
    {
        $user = User::factory()->create();
        $ownWorkspace = $this->createWorkspaceFor($user, name: 'Workspace Sendiri');

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser, name: 'Workspace Orang Lain');

        $this->actingAs($user)
            ->from('/')
            ->post(route('workspaces.switch', $foreignWorkspace))
            ->assertNotFound();

        $this->assertSame($ownWorkspace->id, $user->refresh()->current_workspace_id);
        $this->assertNotSame($foreignWorkspace->id, session('workspace_id'));
    }

    public function test_guest_cannot_switch_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->post(route('workspaces.switch', $workspace))
            ->assertRedirect(route('login'));
    }
}
