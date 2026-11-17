<?php

namespace Tests\Feature;

use App\Enums\ClientStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_archive_client_without_losing_data(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Arsip',
            'email' => 'arsip@example.com',
            'notes' => 'Riwayat penting',
        ]);

        $this->actingAs($user)
            ->post(route('clients.archive', $client))
            ->assertRedirect(route('clients.index', ['status' => ClientStatus::Archived->value]))
            ->assertSessionHas('status', 'Klien Klien Arsip berhasil diarsipkan.');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'status' => ClientStatus::Archived->value,
            'email' => 'arsip@example.com',
            'notes' => 'Riwayat penting',
        ]);

        $this->assertNull($client->fresh()->deleted_at);
    }

    public function test_archived_client_leaves_active_list_and_appears_in_archive_tab(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Arsip',
        ]);

        $client->forceFill(['status' => ClientStatus::Archived])->save();

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertDontSee('Klien Arsip');

        $this->actingAs($user)
            ->get(route('clients.index', ['status' => ClientStatus::Archived->value]))
            ->assertOk()
            ->assertSee('Klien Arsip');
    }

    public function test_restore_returns_archived_client_to_active_status(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->archived()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Pulih',
        ]);

        $this->actingAs($user)
            ->post(route('clients.restore', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('status', 'Klien Klien Pulih berhasil dipulihkan.');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'status' => ClientStatus::Active->value,
        ]);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Klien Pulih');
    }

    public function test_member_can_archive_and_restore_clients(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Anggota',
        ]);

        $this->actingAs($member)
            ->post(route('clients.archive', $client))
            ->assertSessionHasNoErrors();

        $this->assertSame(ClientStatus::Archived, $client->fresh()->status);

        $this->actingAs($member)
            ->post(route('clients.restore', $client))
            ->assertSessionHasNoErrors();

        $this->assertSame(ClientStatus::Active, $client->fresh()->status);
    }

    public function test_archived_client_can_still_be_searched_in_archive_tab(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Client::factory()->archived()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kantor Pos',
        ]);

        Client::factory()->archived()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Warung Lela',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['status' => ClientStatus::Archived->value, 'q' => 'kantor']))
            ->assertOk()
            ->assertSee('Kantor Pos')
            ->assertDontSee('Warung Lela');
    }
}
