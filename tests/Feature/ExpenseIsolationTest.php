<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_detail_returns_not_found(): void
    {
        [$user, , $foreignExpense] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('expenses.show', $foreignExpense))
            ->assertNotFound();
    }

    public function test_cross_workspace_edit_returns_not_found(): void
    {
        [$user, , $foreignExpense] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('expenses.edit', $foreignExpense))
            ->assertNotFound();
    }

    public function test_cross_workspace_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignExpense] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('expenses.update', $foreignExpense), [
                'category' => 'operational',
                'description' => 'Nama Diambil Alih',
                'amount' => '99000.00',
                'expense_date' => now()->toDateString(),
                'notes' => '',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('expenses', [
            'id' => $foreignExpense->id,
            'description' => $foreignExpense->description,
            'amount' => $foreignExpense->amount,
        ]);
    }

    public function test_cross_workspace_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignExpense] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('expenses.destroy', $foreignExpense))
            ->assertNotFound();

        $this->assertDatabaseHas('expenses', ['id' => $foreignExpense->id, 'deleted_at' => null]);
    }

    public function test_cross_workspace_expense_is_absent_from_the_list(): void
    {
        [$user, $ownExpense, $foreignExpense] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee($ownExpense->description)
            ->assertDontSee($foreignExpense->description);
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownExpense, $foreignExpense] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(2, Expense::withoutGlobalScopes()->count());

        $context->set($ownExpense->workspace()->withoutGlobalScopes()->first(), null);

        $this->assertSame(1, Expense::query()->count());
        $this->assertTrue(Expense::query()->whereKey($ownExpense->id)->exists());
        $this->assertFalse(Expense::query()->whereKey($foreignExpense->id)->exists());
    }

    /**
     * @return array{0: User, 1: Expense, 2: Expense, 3: Workspace}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $ownExpense = Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'description' => 'Pengeluaran sendiri',
        ]);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $foreignExpense = Expense::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'description' => 'Pengeluaran asing',
        ]);

        return [$user, $ownExpense, $foreignExpense, $foreignWorkspace];
    }
}
