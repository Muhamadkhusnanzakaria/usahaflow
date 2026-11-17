<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display customers in the active workspace.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->with('creator')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10);

        return view('pages.customers.index', [
            'customers' => $customers,
        ]);
    }

    /**
     * Show the form for creating a customer.
     */
    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('pages.customers.create');
    }

    /**
     * Store a customer in the active workspace.
     */
    public function store(StoreCustomerRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $this->workspace($context);

        $customer = $workspace->customers()->create([
            ...$request->validated(),
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()
            ->route('customers.index')
            ->with('status', 'Pelanggan '.$customer->name.' berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a customer.
     */
    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('pages.customers.edit', [
            'customer' => $customer,
        ]);
    }

    /**
     * Update a customer in the active workspace.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('status', 'Data pelanggan '.$customer->name.' berhasil diperbarui.');
    }

    /**
     * Delete a customer from the active workspace.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $name = $customer->name;
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('status', 'Pelanggan '.$name.' berhasil dihapus.');
    }

    private function workspace(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        return $workspace;
    }
}
