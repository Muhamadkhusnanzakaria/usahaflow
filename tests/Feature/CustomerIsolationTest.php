<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Customer;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_edit_returns_not_found(): void
    {
        [$user, , $foreignCustomer] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('customers.edit', $foreignCustomer))
            ->assertNotFound();
    }

    public function test_cross_workspace_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignCustomer] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('customers.update', $foreignCustomer), [
                'name' => 'Nama Diambil Alih',
                'email' => 'diambil@example.com',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('customers', [
            'id' => $foreignCustomer->id,
            'name' => $foreignCustomer->name,
            'email' => $foreignCustomer->email,
        ]);
    }

    public function test_cross_workspace_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignCustomer] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('customers.destroy', $foreignCustomer))
            ->assertNotFound();

        $this->assertDatabaseHas('customers', ['id' => $foreignCustomer->id]);
    }

    public function test_cross_workspace_customer_is_absent_from_list_and_dashboard(): void
    {
        [$user, $ownCustomer, $foreignCustomer] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($ownCustomer->name)
            ->assertDontSee($foreignCustomer->name);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($ownCustomer->name)
            ->assertDontSee($foreignCustomer->name);
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownCustomer, $foreignCustomer] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(2, Customer::withoutGlobalScopes()->count());

        $context->set($ownCustomer->workspace, WorkspaceRole::Owner);

        $this->assertSame(1, Customer::query()->count());
        $this->assertTrue(Customer::query()->whereKey($ownCustomer->id)->exists());
        $this->assertFalse(Customer::query()->whereKey($foreignCustomer->id)->exists());
    }

    /**
     * @return array{0: User, 1: Customer, 2: Customer}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $ownCustomer = Customer::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Pelanggan Sendiri',
        ]);

        $foreignCustomer = Customer::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Pelanggan Asing',
        ]);

        return [$user, $ownCustomer, $foreignCustomer];
    }
}
