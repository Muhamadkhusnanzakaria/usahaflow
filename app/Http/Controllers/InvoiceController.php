<?php

namespace App\Http\Controllers;

use App\Actions\CreateDraftInvoiceAction;
use App\Actions\ImportInvoicesAction;
use App\Actions\IssueInvoiceAction;
use App\Enums\InvoiceStatus;
use App\Http\Requests\ImportInvoicesRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Mail\InvoiceMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Support\AuditTrail;
use App\Support\CsvExporter;
use App\Support\InvoiceWriter;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InvoiceController extends Controller
{
    /**
     * List invoices in the active workspace with search, status filter, and
     * client filter.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $search = trim((string) $request->input('q'));
        $status = InvoiceStatus::tryFrom((string) $request->input('status'));
        $clientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;

        $invoices = Invoice::query()
            ->with('client')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('invoice_number', 'like', "%{$search}%")
                ->orWhere('client_name', 'like', "%{$search}%")))
            ->when($status instanceof InvoiceStatus, fn ($query) => $query->where('status', $status))
            ->when($clientId !== null, fn ($query) => $query->where('client_id', $clientId))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'all' => Invoice::query()->count(),
            'draft' => Invoice::query()->where('status', InvoiceStatus::Draft)->count(),
            'issued' => Invoice::query()->where('status', InvoiceStatus::Issued)->count(),
            'partially_paid' => Invoice::query()->where('status', InvoiceStatus::PartiallyPaid)->count(),
            'paid' => Invoice::query()->where('status', InvoiceStatus::Paid)->count(),
        ];

        return view('pages.invoices.index', [
            'invoices' => $invoices,
            'search' => $search,
            'status' => $status,
            'clientId' => $clientId,
            'clients' => Client::query()->orderBy('name')->get(),
            'counts' => $counts,
            'outstanding' => Invoice::query()
                ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid])
                ->get()
                ->reduce(
                    fn (string $carry, Invoice $invoice) => Money::add($carry, $invoice->balanceDue()),
                    '0.00',
                ),
        ]);
    }

    /**
     * Show an invoice with items, payments, balance, and audit trail.
     */
    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['client', 'creator', 'items', 'payments.recorder']);

        $audits = AuditTrail::queryFor($invoice)->latest('id')->limit(10)->get();

        return view('pages.invoices.show', [
            'invoice' => $invoice,
            'audits' => $audits,
        ]);
    }

    /**
     * Show the invoice creation form.
     */
    public function create(): View
    {
        Gate::authorize('create', Invoice::class);

        return view('pages.invoices.create', [
            'clients' => Client::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the CSV import form.
     */
    public function importForm(): View
    {
        Gate::authorize('import', Invoice::class);

        return view('pages.invoices.import');
    }

    /**
     * Import draft invoices from a CSV upload. Validation happens before any
     * write so a single bad row rejects the whole file.
     */
    public function import(ImportInvoicesRequest $request, WorkspaceContext $context): RedirectResponse
    {
        Gate::authorize('import', Invoice::class);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $count = app(ImportInvoicesAction::class)->execute(
            $workspace,
            $file,
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('invoices.index')
            ->with('status', $count.' invoice berhasil diimpor sebagai draf.');
    }

    /**
     * Download an empty CSV template with the accepted columns and one sample
     * row.
     */
    public function importTemplate(): StreamedResponse
    {
        Gate::authorize('import', Invoice::class);

        return CsvExporter::stream('usahaflow-template-invoice.csv', [
            'client_email', 'client', 'description', 'quantity', 'unit_price', 'tax_rate', 'due_date', 'notes',
        ], [[
            'contoh@example.test',
            'Contoh Klien',
            'Jasa desain logo',
            '1',
            '1500000.00',
            '11',
            '2026-12-31',
            'Catatan singkat',
        ]]);
    }

    /**
     * Store a draft invoice with its items, number, billing snapshot, and
     * computed totals — all inside one database transaction.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        app(WorkspaceContext::class)->entitlements()?->ensureWithinLimit('invoices_per_month');

        $clientId = (int) $request->validated('client_id');

        $client = Client::query()->findOrFail($clientId);

        $workspace = app(WorkspaceContext::class)->current();
        $workspace ??= $client->workspace()->withoutGlobalScopes()->first();

        $invoice = app(CreateDraftInvoiceAction::class)->execute(
            $workspace,
            $client,
            [
                'due_date' => $request->validated('due_date'),
                'tax_rate' => $request->validated('tax_rate'),
                'notes' => $request->validated('notes'),
                'items' => $request->validated('items'),
            ],
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice '.$invoice->invoice_number.' berhasil dibuat sebagai draf.');
    }

    /**
     * Show the draft edit form.
     */
    public function edit(Invoice $invoice): View
    {
        Gate::authorize('update', $invoice);

        $invoice->load('items');

        return view('pages.invoices.edit', [
            'invoice' => $invoice,
            'clients' => Client::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update a draft invoice. Items are replaced wholesale and totals are
     * recomputed server-side inside one transaction.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $client = Client::query()->findOrFail((int) $request->validated('client_id'));

        DB::transaction(function () use ($request, $invoice, $client): void {
            $invoice->fill([
                'client_id' => $client->getKey(),
                'due_date' => $request->validated('due_date'),
                'tax_rate' => $request->validated('tax_rate') ?? '0',
                'notes' => $request->validated('notes'),
            ]);

            InvoiceWriter::applySnapshot($invoice, $client);
            $invoice->save();

            InvoiceWriter::replaceItems($invoice, $request->validated('items'));

            AuditTrail::record('invoice.updated', $invoice, [
                'total' => $invoice->total,
                'items_count' => $invoice->items()->count(),
            ]);
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice '.$invoice->invoice_number.' berhasil diperbarui.');
    }

    /**
     * Issue a draft invoice through the dedicated action (transaction + lock).
     */
    public function issue(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('issue', $invoice);

        $issued = app(IssueInvoiceAction::class)->execute($invoice);

        return redirect()
            ->route('invoices.show', $issued)
            ->with('status', 'Invoice '.$issued->invoice_number.' berhasil diterbitkan.');
    }

    /**
     * Email the issued invoice to the client through its public link basis.
     * An explicit address may be supplied when the billing snapshot has none.
     */
    public function send(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('send', $invoice);

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $recipient = $data['email'] ?? $invoice->client_email;

        if ($recipient === null || trim($recipient) === '') {
            return back()->withErrors([
                'email' => 'Isi alamat email klien untuk mengirim invoice ini.',
            ]);
        }

        $invoice->ensurePublicToken();
        $invoice->loadMissing('workspace');

        try {
            Mail::to($recipient)->send(new InvoiceMail($invoice));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'email' => 'Invoice gagal dikirim. Periksa konfigurasi email lalu coba lagi.',
            ]);
        }

        AuditTrail::record('invoice.sent', $invoice, [
            'recipient' => $recipient,
        ]);

        return back()->with('status', 'Invoice '.$invoice->invoice_number.' dikirim ke '.$recipient.'.');
    }

    /**
     * Stream the invoice as a downloadable PDF.
     */
    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['client', 'items', 'payments']);

        $filename = str_replace('/', '-', $invoice->invoice_number).'.pdf';

        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4')
            ->download($filename);
    }

    /**
     * Soft delete a draft invoice.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete', $invoice);

        $number = $invoice->invoice_number;

        DB::transaction(function () use ($invoice): void {
            $invoice->delete();

            AuditTrail::record('invoice.deleted', $invoice, [
                'invoice_number' => $invoice->invoice_number,
                'total' => $invoice->total,
            ]);
        });

        return redirect()
            ->route('invoices.index')
            ->with('status', 'Invoice '.$number.' berhasil dihapus.');
    }
}
