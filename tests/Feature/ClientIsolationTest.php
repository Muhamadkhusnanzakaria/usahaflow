<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_detail_returns_not_found(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('clients.show', $foreignClient))
            ->assertNotFound();
    }

    public function test_cross_workspace_edit_returns_not_found(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('clients.edit', $foreignClient))
            ->assertNotFound();
    }

    public function test_cross_workspace_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('clients.update', $foreignClient), [
                'name' => 'Nama Diambil Alih',
                'client_type' => 'individual',
                'email' => 'diambil@example.com',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('clients', [
            'id' => $foreignClient->id,
            'name' => $foreignClient->name,
            'email' => $foreignClient->email,
        ]);
    }

    public function test_cross_workspace_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('clients.destroy', $foreignClient))
            ->assertNotFound();

        $this->assertDatabaseHas('clients', ['id' => $foreignClient->id, 'deleted_at' => null]);
    }

    public function test_cross_workspace_archive_returns_not_found_and_keeps_status_active(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->post(route('clients.archive', $foreignClient))
            ->assertNotFound();

        $this->assertDatabaseHas('clients', [
            'id' => $foreignClient->id,
            'status' => 'active',
        ]);
    }

    public function test_cross_workspace_restore_returns_not_found_and_keeps_status_archived(): void
    {
        [$user, , $foreignClient] = $this->twoWorkspaceScenario();

        Client::withoutGlobalScopes()->whereKey($foreignClient->getKey())
            ->update(['status' => 'archived']);

        $this->actingAs($user)
            ->post(route('clients.restore', $foreignClient))
            ->assertNotFound();

        $this->assertDatabaseHas('clients', [
            'id' => $foreignClient->id,
            'status' => 'archived',
        ]);
    }

    public function test_cross_workspace_client_is_absent_from_list_and_dashboard(): void
    {
        [$user, $ownClient, $foreignClient] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee($ownClient->name)
            ->assertDontSee($foreignClient->name);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($ownClient->name)
            ->assertDontSee($foreignClient->name);
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownClient, $foreignClient] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Client::query()->count());
        $this->assertSame(2, Client::withoutGlobalScopes()->count());

        $context->set($ownClient->workspace, WorkspaceRole::Owner);

        $this->assertSame(1, Client::query()->count());
        $this->assertTrue(Client::query()->whereKey($ownClient->id)->exists());
        $this->assertFalse(Client::query()->whereKey($foreignClient->id)->exists());
    }

    /**
     * @return array{0: User, 1: Client, 2: Client}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $ownClient = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Sendiri',
        ]);

        $foreignClient = Client::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Klien Asing',
        ]);

        return [$user, $ownClient, $foreignClient];
    }
}
