<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Scopes\WorkspaceScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only client-facing invoice pages. Access is granted only through the
 * unguessable public token; there is no workspace context and no login, so
 * every query explicitly bypasses the tenant scope while keeping the
 * soft-delete scope in place.
 */
class PublicInvoiceController extends Controller
{
    public function show(string $token): Response
    {
        $invoice = $this->findShareableInvoice($token);

        return response()
            ->view('pages.invoices.public', ['invoice' => $invoice])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function pdf(string $token): Response
    {
        $invoice = $this->findShareableInvoice($token);

        $filename = str_replace('/', '-', $invoice->invoice_number).'.pdf';

        $response = Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4')
            ->download($filename);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    private function findShareableInvoice(string $token): Invoice
    {
        $invoice = Invoice::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->with(['workspace', 'items'])
            ->where('public_token', $token)
            ->first();

        abort_if($invoice === null || ! $invoice->isShareable(), 404);

        return $invoice;
    }
}
