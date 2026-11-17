<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_created_in_the_active_workspace_and_ignores_foreign_workspace_id(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Workspace Utama');

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser, name: 'Workspace Lain');

        $this->actingAs($user)
            ->post(route('customers.store'), [
                'name' => 'Andi Pratama',
                'email' => 'andi@example.com',
                'phone' => '081234567890',
                'notes' => 'Pelanggan prioritas',
                'workspace_id' => $foreignWorkspace->id,
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status', 'Pelanggan Andi Pratama berhasil ditambahkan.');

        $customer = Customer::withoutGlobalScopes()
            ->where('email', 'andi@example.com')
            ->firstOrFail();

        $this->assertSame($workspace->id, $customer->workspace_id);
        $this->assertSame($user->id, $customer->created_by);
        $this->assertSame('Pelanggan prioritas', $customer->notes);

        $this->assertDatabaseMissing('customers', [
            'email' => 'andi@example.com',
            'workspace_id' => $foreignWorkspace->id,
        ]);
    }

    public function test_customer_list_only_contains_records_from_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Customer::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Pelanggan Sendiri',
        ]);

        Customer::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Pelanggan Asing',
        ]);

        $this->actingAs($user)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Pelanggan Sendiri')
            ->assertDontSee('Pelanggan Asing');
    }

    public function test_customer_can_be_updated_in_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $customer = Customer::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);

        $this->actingAs($user)
            ->patch(route('customers.update', $customer), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
                'phone' => '0899999999',
                'notes' => 'Diperbarui',
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status', 'Data pelanggan Nama Baru berhasil diperbarui.');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'workspace_id' => $workspace->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
        ]);
    }

    public function test_owner_can_delete_customer_in_active_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status', 'Pelanggan '.$customer->name.' berhasil dihapus.');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_member_can_create_and_view_customers(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->get(route('customers.index'))
            ->assertOk();

        $this->actingAs($member)
            ->post(route('customers.store'), [
                'name' => 'Pelanggan dari Anggota',
            ])
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', [
            'workspace_id' => $workspace->id,
            'name' => 'Pelanggan dari Anggota',
            'created_by' => $member->id,
        ]);
    }

    public function test_member_cannot_delete_customers(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $customer = Customer::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)
            ->delete(route('customers.destroy', $customer))
            ->assertForbidden();

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_customer_name_is_required(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->from(route('customers.create'))
            ->post(route('customers.store'), [])
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['name' => 'nama wajib diisi.']);
    }

    public function test_customer_email_must_be_unique_within_the_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Customer::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'sama@example.com',
        ]);

        $this->actingAs($user)
            ->from(route('customers.create'))
            ->post(route('customers.store'), [
                'name' => 'Pelanggan Baru',
                'email' => 'sama@example.com',
            ])
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['email' => 'email sudah digunakan.']);
    }

    public function test_same_customer_email_is_allowed_in_a_different_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        Customer::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'email' => 'sama@example.com',
        ]);

        $this->actingAs($user)
            ->post(route('customers.store'), [
                'name' => 'Pelanggan Baru',
                'email' => 'sama@example.com',
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            Customer::withoutGlobalScopes()->where('email', 'sama@example.com')->count(),
        );
        $this->assertDatabaseHas('customers', [
            'workspace_id' => $workspace->id,
            'email' => 'sama@example.com',
        ]);
    }
}
