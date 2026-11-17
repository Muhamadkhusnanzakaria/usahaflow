<?php

namespace Tests\Feature;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_is_created_in_the_active_workspace_and_ignores_foreign_workspace_id(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Workspace Utama');

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser, name: 'Workspace Lain');

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Andi Pratama',
                'client_type' => ClientType::Company->value,
                'company_name' => 'PT Andi Kreatif',
                'email' => 'andi@example.com',
                'phone' => '081234567890',
                'address' => 'Jl. Melati No. 12',
                'city' => 'Bandung',
                'country' => 'Indonesia',
                'notes' => 'Klien prioritas',
                'workspace_id' => $foreignWorkspace->id,
            ])
            ->assertSessionHasNoErrors();

        $client = Client::withoutGlobalScopes()
            ->where('email', 'andi@example.com')
            ->firstOrFail();

        $this->assertSame($workspace->id, $client->workspace_id);
        $this->assertSame($user->id, $client->created_by);
        $this->assertSame(ClientType::Company, $client->client_type);
        $this->assertSame('PT Andi Kreatif', $client->company_name);
        $this->assertSame('Jl. Melati No. 12', $client->address);
        $this->assertSame('Klien prioritas', $client->notes);
        $this->assertSame(ClientStatus::Active, $client->status);
        $this->assertNull($client->deleted_at);

        $this->assertDatabaseMissing('clients', [
            'email' => 'andi@example.com',
            'workspace_id' => $foreignWorkspace->id,
        ]);

        $this->actingAs($user)
            ->get(route('clients.show', $client))
            ->assertOk();
    }

    public function test_client_list_only_contains_records_from_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Sendiri',
        ]);

        Client::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Klien Asing',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Klien Sendiri')
            ->assertDontSee('Klien Asing');
    }

    public function test_client_can_be_updated_in_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);

        $this->actingAs($user)
            ->patch(route('clients.update', $client), [
                'name' => 'Nama Baru',
                'client_type' => ClientType::Individual->value,
                'email' => 'baru@example.com',
                'phone' => '0899999999',
                'city' => 'Surabaya',
                'notes' => 'Diperbarui',
            ])
            ->assertRedirect(route('clients.show', $client))
            ->assertSessionHas('status', 'Data klien Nama Baru berhasil diperbarui.');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'workspace_id' => $workspace->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'city' => 'Surabaya',
        ]);
    }

    public function test_owner_can_delete_client_in_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('status', 'Klien '.$client->name.' berhasil dihapus.');

        $this->assertSoftDeleted('clients', ['id' => $client->id]);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Belum ada klien');
    }

    public function test_member_can_create_and_view_clients(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->get(route('clients.index'))
            ->assertOk();

        $this->actingAs($member)
            ->post(route('clients.store'), [
                'name' => 'Klien dari Anggota',
                'client_type' => ClientType::Individual->value,
            ])
            ->assertSessionHasNoErrors();

        $created = Client::withoutGlobalScopes()
            ->where('name', 'Klien dari Anggota')
            ->firstOrFail();

        $this->actingAs($member)
            ->get(route('clients.show', $created))
            ->assertOk()
            ->assertSee('Klien dari Anggota');

        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'name' => 'Klien dari Anggota',
            'client_type' => ClientType::Individual->value,
            'created_by' => $member->id,
            'status' => ClientStatus::Active->value,
        ]);
    }

    public function test_member_cannot_delete_clients(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)
            ->delete(route('clients.destroy', $client))
            ->assertForbidden();

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_client_name_is_required(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->from(route('clients.create'))
            ->post(route('clients.store'), [])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['name' => 'nama wajib diisi.']);
    }

    public function test_client_type_must_be_individual_or_company(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien Tak Sah',
                'client_type' => 'freelancer',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['client_type']);

        $this->assertDatabaseMissing('clients', ['name' => 'Klien Tak Sah']);
    }

    public function test_client_email_must_be_valid(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien Email Rusak',
                'email' => 'bukan-email',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('clients', ['name' => 'Klien Email Rusak']);
    }

    public function test_client_email_must_be_unique_within_the_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'sama@example.com',
        ]);

        $this->actingAs($user)
            ->from(route('clients.create'))
            ->post(route('clients.store'), [
                'name' => 'Klien Baru',
                'client_type' => ClientType::Individual->value,
                'email' => 'sama@example.com',
            ])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['email' => 'email sudah digunakan.']);
    }

    public function test_same_client_email_is_allowed_in_a_different_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Client::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'email' => 'sama@example.com',
        ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien Baru',
                'client_type' => ClientType::Individual->value,
                'email' => 'sama@example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            Client::withoutGlobalScopes()->where('email', 'sama@example.com')->count(),
        );
        $this->assertDatabaseHas('clients', [
            'workspace_id' => $workspace->id,
            'email' => 'sama@example.com',
        ]);
    }

    public function test_search_matches_name_email_and_company(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Budi Hartono',
            'email' => 'budi@example.com',
        ]);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Rina Kusuma',
            'email' => 'rina@example.com',
        ]);

        Client::factory()->company()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Maya Sari',
            'company_name' => 'PT Senja Digital',
        ]);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Toko Berkah',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['q' => 'budi']))
            ->assertOk()
            ->assertSee('Budi Hartono')
            ->assertDontSee('Rina Kusuma')
            ->assertDontSee('Maya Sari');

        $this->actingAs($user)
            ->get(route('clients.index', ['q' => 'rina@example.com']))
            ->assertOk()
            ->assertSee('Rina Kusuma')
            ->assertDontSee('Budi Hartono');

        $this->actingAs($user)
            ->get(route('clients.index', ['q' => 'Senja Digital']))
            ->assertOk()
            ->assertSee('Maya Sari')
            ->assertDontSee('Toko Berkah');
    }

    public function test_type_filter_only_shows_matching_clients(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Individu',
        ]);

        Client::factory()->company()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Klien Korporat',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['type' => ClientType::Company->value]))
            ->assertOk()
            ->assertSee('Klien Korporat')
            ->assertDontSee('Klien Individu');

        $this->actingAs($user)
            ->get(route('clients.index', ['type' => ClientType::Individual->value]))
            ->assertOk()
            ->assertSee('Klien Individu')
            ->assertDontSee('Klien Korporat');
    }

    public function test_client_detail_page_shows_information(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $client = Client::factory()->company()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Andi Pratama',
            'company_name' => 'PT Andi Kreatif',
            'email' => 'andi@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Melati No. 12',
            'city' => 'Bandung',
            'country' => 'Indonesia',
            'notes' => 'Suka laporan bulanan.',
        ]);

        $this->actingAs($user)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('PT Andi Kreatif')
            ->assertSee('andi@example.com')
            ->assertSee('081234567890')
            ->assertSee('Jl. Melati No. 12')
            ->assertSee('Suka laporan bulanan.')
            ->assertSee('Perusahaan');
    }
}
