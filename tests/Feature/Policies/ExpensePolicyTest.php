<?php

namespace Tests\Feature\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Expense;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ExpensePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_expenses(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('viewAny', Expense::class));
        $this->assertTrue($gate->allows('view', $expense));
        $this->assertTrue($gate->allows('create', Expense::class));
        $this->assertTrue($gate->allows('update', $expense));
        $this->assertTrue($gate->allows('delete', $expense));
    }

    public function test_admin_can_manage_expenses(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $admin = User::factory()->create();
        $this->attachToWorkspace($admin, $workspace, WorkspaceRole::Admin);

        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Admin);
        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', Expense::class));
        $this->assertTrue($gate->allows('view', $expense));
        $this->assertTrue($gate->allows('create', Expense::class));
        $this->assertTrue($gate->allows('update', $expense));
        $this->assertTrue($gate->allows('delete', $expense));
    }

    public function test_member_can_view_but_cannot_mutate_expenses(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create();
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Member);
        $gate = Gate::forUser($member);

        $this->assertTrue($gate->allows('viewAny', Expense::class));
        $this->assertTrue($gate->allows('view', $expense));
        $this->assertFalse($gate->allows('create', Expense::class));
        $this->assertFalse($gate->allows('update', $expense));
        $this->assertFalse($gate->allows('delete', $expense));
    }

    public function test_outsider_cannot_access_expenses_even_with_active_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $outsider = User::factory()->create();

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', Expense::class));
        $this->assertFalse($gate->allows('view', $expense));
        $this->assertFalse($gate->allows('create', Expense::class));
        $this->assertFalse($gate->allows('update', $expense));
        $this->assertFalse($gate->allows('delete', $expense));
    }

    public function test_expense_from_another_workspace_is_denied(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignExpense = Expense::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->context()->set($workspace, WorkspaceRole::Owner);
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('view', $foreignExpense));
        $this->assertFalse($gate->allows('update', $foreignExpense));
        $this->assertFalse($gate->allows('delete', $foreignExpense));
    }

    public function test_policy_denies_access_without_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $this->context()->forget();
        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('viewAny', Expense::class));
        $this->assertFalse($gate->allows('view', $expense));
        $this->assertFalse($gate->allows('create', Expense::class));
        $this->assertFalse($gate->allows('update', $expense));
        $this->assertFalse($gate->allows('delete', $expense));
    }

    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }
}
