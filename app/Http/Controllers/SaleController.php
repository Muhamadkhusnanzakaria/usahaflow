<?php

namespace App\Http\Controllers;

use App\Actions\CreateInvoiceFromSaleAction;
use App\Actions\CreateSaleAction;
use App\Actions\VoidSaleAction;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Support\AuditTrail;
use App\Support\Formatter;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleController extends Controller
{
    /**
     * List sales with search across the sale number and client name.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Sale::class);

        $search = trim((string) $request->input('q'));

        $sales = Sale::query()
            ->with('client')
            ->withCount('items')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('sale_number', 'like', "%{$search}%")
                ->orWhereHas('client', fn ($client) => $client->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $monthSales = Sale::query()
            ->whereNull('voided_at')
            ->where('sale_date', '>=', now()->startOfMonth()->toDateString())
            ->get();

        return view('pages.sales.index', [
            'sales' => $sales,
            'search' => $search,
            'counts' => [
                'total' => Sale::query()->whereNull('voided_at')->count(),
                'month_count' => $monthSales->count(),
                'month_total' => $monthSales->reduce(
                    static fn (string $carry, Sale $sale): string => Money::add($carry, (string) $sale->total),
                    '0.00',
                ),
                'invoiced' => Sale::query()->whereNull('voided_at')->whereNotNull('invoice_id')->count(),
            ],
        ]);
    }

    /**
     * Show the sale creation form with active catalog items.
     */
    public function create(): View
    {
        Gate::authorize('create', Sale::class);

        return view('pages.sales.create', [
            'clients' => Client::query()->orderBy('name')->get(),
            'productOptions' => Product::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->map(static fn (Product $product): array => [
                    'id' => (int) $product->getKey(),
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'price' => (string) $product->price,
                    'price_label' => Formatter::rupiah($product->price),
                    'tracks_stock' => $product->tracksStock(),
                    'stock_label' => Money::trim((string) $product->stock_quantity),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Store a sale, snapshot its catalog items, and deduct tracked stock.
     */
    public function store(StoreSaleRequest $request, WorkspaceContext $context, CreateSaleAction $create): RedirectResponse
    {
        Gate::authorize('create', Sale::class);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $sale = $create->execute(
            $workspace,
            $request->validated(),
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', 'Penjualan '.$sale->sale_number.' berhasil dicatat.');
    }

    /**
     * Show a sale with its items, linked invoice, and audit trail.
     */
    public function show(Sale $sale): View
    {
        Gate::authorize('view', $sale);

        $sale->load(['client', 'creator', 'voider', 'items.product', 'invoice', 'returns']);

        return view('pages.sales.show', [
            'sale' => $sale,
            'audits' => AuditTrail::queryFor($sale)->with('user')->latest('id')->limit(10)->get(),
        ]);
    }

    /**
     * Generate one draft invoice from the sale and link it back.
     */
    public function invoice(Request $request, Sale $sale, CreateInvoiceFromSaleAction $createInvoice): RedirectResponse
    {
        Gate::authorize('invoice', $sale);

        $invoice = $createInvoice->execute($sale, (int) $request->user()->getKey());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice '.$invoice->invoice_number.' dibuat dari penjualan '.$sale->sale_number.'.');
    }

    /**
     * Void an uninvoiced sale, restore tracked stock, and keep the document
     * number and totals intact for the audit trail.
     */
    public function void(Request $request, Sale $sale, VoidSaleAction $void): RedirectResponse
    {
        Gate::authorize('void', $sale);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:190'],
        ], [
            'reason.required' => 'Alasan void wajib diisi.',
            'reason.max' => 'Alasan void maksimal 190 karakter.',
        ]);

        $void->execute($sale, (int) $request->user()->getKey(), $data['reason']);

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', 'Penjualan '.$sale->sale_number.' dibatalkan dan stok yang terlacak dikembalikan.');
    }
}
