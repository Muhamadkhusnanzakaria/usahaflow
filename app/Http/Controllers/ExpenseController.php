<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Support\AuditTrail;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    /**
     * List expenses with search, category filter, and an optional month.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $search = trim((string) $request->input('q'));
        $category = ExpenseCategory::tryFrom((string) $request->input('category'));
        $month = $this->parseMonth($request->input('month'));

        $expenses = Expense::query()
            ->with('creator')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('description', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")))
            ->when($category instanceof ExpenseCategory, fn ($query) => $query->where('category', $category))
            ->when($month !== null, fn ($query) => $query->whereBetween('expense_date', [
                $month->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $monthExpenses = Expense::query()
            ->whereBetween('expense_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->get();

        return view('pages.expenses.index', [
            'expenses' => $expenses,
            'search' => $search,
            'category' => $category,
            'month' => $month,
            'counts' => [
                'total_amount' => $this->sumAmount(Expense::query()->get()),
                'month_amount' => $this->sumAmount($monthExpenses),
                'month_count' => $monthExpenses->count(),
                'total_count' => Expense::query()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Expense::class);

        return view('pages.expenses.create');
    }

    public function store(StoreExpenseRequest $request, WorkspaceContext $context): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $data = $request->validated();
        $data['created_by'] = $request->user()->getKey();

        $expense = $workspace->expenses()->create($data);

        AuditTrail::record('expense.created', $expense, [
            'category' => $expense->category->value,
            'amount' => $expense->amount,
        ]);

        return redirect()
            ->route('expenses.show', $expense)
            ->with('status', 'Pengeluaran '.$expense->description.' berhasil dicatat.');
    }

    public function show(Expense $expense): View
    {
        Gate::authorize('view', $expense);

        return view('pages.expenses.show', [
            'expense' => $expense->load('creator'),
            'audits' => AuditTrail::queryFor($expense)->with('user')->latest('id')->limit(10)->get(),
        ]);
    }

    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        return view('pages.expenses.edit', [
            'expense' => $expense,
        ]);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('update', $expense);

        $expense->update($request->validated());

        AuditTrail::record('expense.updated', $expense, [
            'category' => $expense->category->value,
            'amount' => $expense->amount,
        ]);

        return redirect()
            ->route('expenses.show', $expense)
            ->with('status', 'Pengeluaran '.$expense->description.' berhasil diperbarui.');
    }

    /**
     * Soft delete keeps historical reports reproducible; the audit entry
     * records what was removed.
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $description = $expense->description;
        $amount = $expense->amount;

        $expense->delete();

        AuditTrail::record('expense.deleted', $expense, [
            'description' => $description,
            'amount' => $amount,
        ]);

        return redirect()
            ->route('expenses.index')
            ->with('status', 'Pengeluaran '.$description.' berhasil dihapus.');
    }

    private function parseMonth(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     */
    private function sumAmount($expenses): string
    {
        return $expenses->reduce(
            static fn (string $carry, Expense $expense): string => Money::add($carry, (string) $expense->amount),
            '0.00',
        );
    }
}
