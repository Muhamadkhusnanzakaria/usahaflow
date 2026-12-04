<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\WorkspaceRole;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_an_expense(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $response = $this->actingAs($owner)->post(route('expenses.store'), $this->payload([
            'category' => ExpenseCategory::Rent->value,
            'description' => 'Sewa kantor Desember',
            'amount' => '1500000.00',
            'notes' => 'Dibayar transfer',
        ]));

        $expense = Expense::withoutGlobalScopes()->latest('id')->firstOrFail();

        $response
            ->assertRedirect(route('expenses.show', $expense))
            ->assertSessionHasNoErrors();

        $this->assertSame($workspace->id, $expense->workspace_id);
        $this->assertSame($owner->id, $expense->created_by);
        $this->assertSame(ExpenseCategory::Rent, $expense->category);
        $this->assertSame('Sewa kantor Desember', $expense->description);
        $this->assertSame('1500000.00', (string) $expense->amount);
        $this->assertSame(now()->toDateString(), $expense->expense_date->toDateString());
        $this->assertSame('Dibayar transfer', $expense->notes);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'action' => 'expense.created',
            'subject_type' => $expense->getMorphClass(),
            'subject_id' => $expense->id,
        ]);
    }

    public function test_expense_amount_must_be_positive(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        foreach (['0', '0.00', '-1', 'abc'] as $amount) {
            $this->actingAs($owner)
                ->post(route('expenses.store'), $this->payload(['amount' => $amount]))
                ->assertSessionHasErrors('amount');
        }

        $this->assertSame(0, Expense::withoutGlobalScopes()->count());
    }

    public function test_future_dates_and_unknown_categories_are_rejected(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('expenses.store'), $this->payload([
                'expense_date' => Carbon::tomorrow()->toDateString(),
            ]))
            ->assertSessionHasErrors('expense_date');

        $this->actingAs($owner)
            ->post(route('expenses.store'), $this->payload([
                'category' => 'not-a-category',
            ]))
            ->assertSessionHasErrors('category');

        $this->assertSame(0, Expense::withoutGlobalScopes()->count());
    }

    public function test_owner_can_update_an_expense(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $expense = Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'description' => 'Lisensi lama',
            'amount' => '100000.00',
        ]);

        $this->actingAs($owner)
            ->patch(route('expenses.update', $expense), $this->payload([
                'category' => ExpenseCategory::Marketing->value,
                'description' => 'Iklan Instagram',
                'amount' => '250000.00',
            ]))
            ->assertRedirect(route('expenses.show', $expense))
            ->assertSessionHasNoErrors();

        $expense->refresh();

        $this->assertSame(ExpenseCategory::Marketing, $expense->category);
        $this->assertSame('Iklan Instagram', $expense->description);
        $this->assertSame('250000.00', (string) $expense->amount);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'expense.updated',
            'subject_id' => $expense->id,
        ]);
    }

    public function test_expense_is_soft_deleted_and_audited(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $expense = Expense::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'expense.deleted',
            'subject_id' => $expense->id,
        ]);
    }

    public function test_index_filters_by_search_category_and_month(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $rent = Expense::factory()->forCategory(ExpenseCategory::Rent)->create([
            'workspace_id' => $workspace->id,
            'description' => 'Sewa gudang',
            'expense_date' => now()->startOfMonth()->toDateString(),
        ]);

        $marketing = Expense::factory()->forCategory(ExpenseCategory::Marketing)->create([
            'workspace_id' => $workspace->id,
            'description' => 'Iklan lama',
            'expense_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        ]);

        $this->actingAs($owner)
            ->get(route('expenses.index', ['q' => 'gudang']))
            ->assertOk()
            ->assertSee($rent->description)
            ->assertDontSee($marketing->description);

        $this->actingAs($owner)
            ->get(route('expenses.index', ['category' => ExpenseCategory::Marketing->value]))
            ->assertOk()
            ->assertSee($marketing->description)
            ->assertDontSee($rent->description);

        $this->actingAs($owner)
            ->get(route('expenses.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee($rent->description)
            ->assertDontSee($marketing->description);
    }

    public function test_expense_pages_render_and_list_the_record(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Catat pengeluaran');

        $this->actingAs($owner)
            ->post(route('expenses.store'), $this->payload([
                'description' => 'Biaya listrik',
            ]))
            ->assertSessionHasNoErrors();

        $expense = Expense::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Biaya listrik');

        $this->actingAs($owner)
            ->get(route('expenses.show', $expense))
            ->assertOk()
            ->assertSee('Biaya listrik')
            ->assertSee('Jejak audit');

        $this->actingAs($owner)
            ->get(route('expenses.edit', $expense))
            ->assertOk()
            ->assertSee('Edit pengeluaran');
    }

    public function test_member_can_view_expenses_but_cannot_mutate_them(): void
    {
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($member, WorkspaceRole::Member);
        $expense = Expense::factory()->create([
            'workspace_id' => $workspace->id,
            'description' => 'Biaya bersama',
        ]);

        $this->actingAs($member)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Biaya bersama');

        $this->actingAs($member)
            ->get(route('expenses.show', $expense))
            ->assertOk();

        $this->actingAs($member)
            ->post(route('expenses.store'), $this->payload())
            ->assertForbidden();

        $this->actingAs($member)
            ->patch(route('expenses.update', $expense), $this->payload(['description' => 'Diubah']))
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('expenses.destroy', $expense))
            ->assertForbidden();

        $this->assertSame(1, Expense::withoutGlobalScopes()->count());
        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'description' => 'Biaya bersama',
            'deleted_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'category' => ExpenseCategory::Operational->value,
            'description' => 'Biaya operasional',
            'amount' => '100000.00',
            'expense_date' => now()->toDateString(),
            'notes' => '',
            ...$overrides,
        ];
    }
}
