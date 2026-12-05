<?php

namespace App\Http\Controllers;

use App\Actions\RecordSaleReturnAction;
use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Support\AuditTrail;
use App\Support\Formatter;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    /**
     * Show the return form with the remaining returnable quantity per line.
     */
    public function create(Sale $sale): View
    {
        Gate::authorize('recordReturn', $sale);

        $sale->load(['items.returnItems']);

        $items = $sale->items
            ->map(function (SaleItem $item): array {
                $returned = $item->returnItems->reduce(
                    static fn (string $carry, SaleReturnItem $row): string => Money::add($carry, (string) $row->quantity, 3),
                    '0.000',
                );

                $remaining = Money::sub((string) $item->quantity, $returned, 3);

                return [
                    'id' => (int) $item->getKey(),
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'quantity' => Money::trim((string) $item->quantity),
                    'returned' => Money::trim($returned),
                    'remaining' => Money::trim($remaining),
                    'unit_price' => Formatter::rupiah($item->unit_price),
                    'returnable' => Money::compare($remaining, '0', 3) > 0,
                ];
            })
            ->filter(static fn (array $item): bool => $item['returnable'])
            ->values();

        return view('pages.sales.returns.create', [
            'sale' => $sale,
            'items' => $items,
        ]);
    }

    /**
     * Record a partial return, restore tracked stock, and store its value.
     */
    public function store(
        StoreSaleReturnRequest $request,
        Sale $sale,
        WorkspaceContext $context,
        RecordSaleReturnAction $action,
    ): RedirectResponse {
        Gate::authorize('recordReturn', $sale);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $saleReturn = $action->execute(
            $sale,
            $workspace,
            $request->validated(),
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('sales.returns.show', [$sale, $saleReturn])
            ->with('status', 'Retur '.$saleReturn->return_number.' berhasil dicatat.');
    }

    /**
     * Show a return document with its items and audit trail.
     */
    public function show(Sale $sale, SaleReturn $saleReturn): View
    {
        Gate::authorize('view', $saleReturn);

        abort_unless((int) $saleReturn->sale_id === (int) $sale->getKey(), 404);

        $saleReturn->load(['items.product', 'creator', 'sale']);

        return view('pages.sales.returns.show', [
            'sale' => $sale,
            'saleReturn' => $saleReturn,
            'audits' => AuditTrail::queryFor($saleReturn)->with('user')->latest('id')->limit(10)->get(),
        ]);
    }
}
