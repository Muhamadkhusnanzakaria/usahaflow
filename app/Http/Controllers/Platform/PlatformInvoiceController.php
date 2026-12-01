<?php

namespace App\Http\Controllers\Platform;

use App\Actions\CreatePlatformInvoice;
use App\Actions\MarkPlatformInvoicePaid;
use App\Enums\PlatformInvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlatformInvoiceRequest;
use App\Models\PlatformInvoice;
use App\Models\Workspace;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = PlatformInvoiceStatus::tryFrom((string) $request->input('status'));

        $invoices = PlatformInvoice::query()
            ->with('workspace')
            ->when($status instanceof PlatformInvoiceStatus, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.platform.invoices.index', [
            'invoices' => $invoices,
            'status' => $status,
            'counts' => [
                'all' => PlatformInvoice::query()->count(),
                'issued' => PlatformInvoice::query()->where('status', PlatformInvoiceStatus::Issued)->count(),
                'paid' => PlatformInvoice::query()->where('status', PlatformInvoiceStatus::Paid)->count(),
            ],
        ]);
    }

    public function store(
        StorePlatformInvoiceRequest $request,
        Workspace $workspace,
        CreatePlatformInvoice $createInvoice,
    ): RedirectResponse {
        $invoice = $createInvoice->handle($workspace, $request->validated(), $request->user());

        return redirect()
            ->route('platform.workspaces.show', $workspace)
            ->with('status', 'Invoice platform '.$invoice->number.' berhasil dibuat.');
    }

    public function markPaid(PlatformInvoice $invoice, MarkPlatformInvoicePaid $markPaid): RedirectResponse
    {
        $markPaid->handle($invoice);

        return redirect()
            ->back()
            ->with('status', 'Invoice '.$invoice->number.' ditandai lunas dan periode langganan diperbarui.');
    }

    public function void(PlatformInvoice $invoice): RedirectResponse
    {
        if ($invoice->isPaid()) {
            return redirect()
                ->back()
                ->withErrors(['invoice' => 'Invoice yang sudah lunas tidak dapat dibatalkan.']);
        }

        $invoice->forceFill(['status' => PlatformInvoiceStatus::Void])->save();

        AuditTrail::record('platform_invoice.void', $invoice, [
            'amount' => $invoice->amount,
            'workspace_id' => $invoice->workspace_id,
        ]);

        return redirect()
            ->back()
            ->with('status', 'Invoice '.$invoice->number.' dibatalkan.');
    }
}
