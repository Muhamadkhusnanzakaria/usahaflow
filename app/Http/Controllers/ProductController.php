<?php

namespace App\Http\Controllers;

use App\Actions\RecordStockMovementAction;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\StoreStockMovementRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Support\AuditTrail;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * List products and services with search and type/status filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->input('q'));
        $type = ProductType::tryFrom((string) $request->input('type'));
        $status = $request->input('status');
        $active = in_array($status, ['active', 'inactive'], true) ? $status : null;

        $products = Product::query()
            ->with('creator')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")))
            ->when($type instanceof ProductType, fn ($query) => $query->where('type', $type))
            ->when($active !== null, fn ($query) => $query->where('is_active', $active === 'active'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.products.index', [
            'products' => $products,
            'search' => $search,
            'type' => $type,
            'active' => $active,
            'counts' => [
                'total' => Product::query()->count(),
                'products' => Product::query()->where('type', ProductType::Product)->count(),
                'services' => Product::query()->where('type', ProductType::Service)->count(),
                'inactive' => Product::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    /**
     * Show a product with its stock ledger and adjustment form.
     */
    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        return view('pages.products.show', [
            'product' => $product->load('creator'),
            'movements' => $product->stockMovements()
                ->with('creator')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('pages.products.create');
    }

    public function store(StoreProductRequest $request, WorkspaceContext $context): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $data = $request->validated();
        $type = ProductType::from($data['type']);

        $data['track_stock'] = $type === ProductType::Product
            && $request->boolean('track_stock', true);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['created_by'] = $request->user()->getKey();

        $product = $workspace->products()->create($data);

        AuditTrail::record('product.created', $product, [
            'type' => $type->value,
            'price' => $product->price,
        ]);

        return redirect()
            ->route('products.show', $product)
            ->with('status', 'Produk '.$product->name.' berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('pages.products.edit', [
            'product' => $product,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validated();
        $type = ProductType::from($data['type']);

        if ($type === ProductType::Service && ! Money::isZero((string) $product->stock_quantity, 3)) {
            return back()->withErrors([
                'type' => 'Kosongkan stok produk ini menjadi 0 sebelum mengubahnya menjadi jasa.',
            ])->withInput();
        }

        $data['track_stock'] = $type === ProductType::Product
            && $request->boolean('track_stock', $product->track_stock);
        $data['is_active'] = $request->boolean('is_active', $product->is_active);

        $product->update($data);

        AuditTrail::record('product.updated', $product, [
            'type' => $type->value,
            'price' => $product->price,
        ]);

        return redirect()
            ->route('products.show', $product)
            ->with('status', 'Produk '.$product->name.' berhasil diperbarui.');
    }

    /**
     * Record one stock movement through the locked action. Services and
     * negative stock are rejected by the action.
     */
    public function stock(StoreStockMovementRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('adjustStock', $product);

        $movement = app(RecordStockMovementAction::class)->execute(
            $product,
            StockMovementType::from((string) $request->validated('type')),
            (string) $request->validated('quantity'),
            $request->validated('note') !== null ? (string) $request->validated('note') : null,
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('products.show', $product)
            ->with('status', 'Stok diperbarui menjadi '.Money::trim((string) $movement->stock_after).' '.$product->unit.'.');
    }

    /**
     * Soft delete a product only when its stock is empty. Inactive products are
     * kept for history instead.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        if (! Money::isZero((string) $product->stock_quantity, 3)) {
            return back()->withErrors([
                'product' => 'Kosongkan stok produk ini menjadi 0 sebelum menghapusnya. Nonaktifkan produk untuk menyimpan riwayat.',
            ]);
        }

        $name = $product->name;
        $product->delete();

        AuditTrail::record('product.deleted', $product, [
            'name' => $name,
        ]);

        return redirect()
            ->route('products.index')
            ->with('status', 'Produk '.$name.' berhasil dihapus.');
    }
}
