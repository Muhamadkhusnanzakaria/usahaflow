<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_uses_session_workspace_when_user_is_a_member(): void
    {
        $user = User::factory()->create();
        $first = $this->createWorkspaceFor($user, name: 'Workspace Pertama');
        $second = $this->createWorkspaceFor($user, name: 'Workspace Kedua', makeCurrent: false);

        $response = $this->actingAs($user)
            ->withSession(['workspace_id' => $second->id])
            ->get('/');

        $response->assertOk();
        $this->assertSame($second->id, $response->viewData('currentWorkspace')->id);
        $response->assertSessionHas('workspace_id', $second->id);
        $this->assertSame($second->id, $user->refresh()->current_workspace_id);

        $this->assertNotSame($first->id, $response->viewData('currentWorkspace')->id);
    }

    public function test_middleware_ignores_session_workspace_that_belongs_to_another_user(): void
    {
        $user = User::factory()->create();
        $ownWorkspace = $this->createWorkspaceFor($user, name: 'Workspace Sendiri');

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser, name: 'Workspace Orang Lain');

        $response = $this->actingAs($user)
            ->withSession(['workspace_id' => $foreignWorkspace->id])
            ->get('/');

        $response->assertOk();
        $this->assertSame($ownWorkspace->id, $response->viewData('currentWorkspace')->id);
        $response->assertSessionHas('workspace_id', $ownWorkspace->id);
        $this->assertSame($ownWorkspace->id, $user->refresh()->current_workspace_id);
    }

    public function test_middleware_uses_persisted_current_workspace_when_session_is_empty(): void
    {
        $user = User::factory()->create();
        $first = $this->createWorkspaceFor($user, name: 'Workspace Lama');
        $second = $this->createWorkspaceFor($user, name: 'Workspace Aktif', makeCurrent: false);

        $user->forceFill(['current_workspace_id' => $second->id])->save();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $this->assertSame($second->id, $response->viewData('currentWorkspace')->id);
        $this->assertNotSame($first->id, $response->viewData('currentWorkspace')->id);
    }

    public function test_middleware_provisions_a_workspace_when_user_has_none(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();

        $workspace = $user->refresh()->currentWorkspace;

        $this->assertInstanceOf(Workspace::class, $workspace);
        $this->assertSame('Ruang Kerja Budi Santoso', $workspace->name);
        $this->assertSame($user->id, $workspace->owner_id);
        $this->assertSame(WorkspaceRole::Owner, $workspace->membershipFor($user));
        $this->assertSame($workspace->id, $response->viewData('currentWorkspace')->id);
    }

    public function test_guest_is_redirected_to_login_instead_of_resolving_workspace(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
