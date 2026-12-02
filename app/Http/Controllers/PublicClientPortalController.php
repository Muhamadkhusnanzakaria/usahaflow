<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Scopes\WorkspaceScope;
use App\Support\Money;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only client portal. One unguessable token lists every issued invoice
 * for a single client. There is no workspace context and no login, so the
 * lookup bypasses the tenant scope explicitly while keeping soft deletes in
 * force, and every invoice query is constrained to the client's workspace.
 */
class PublicClientPortalController extends Controller
{
    public function show(string $token): Response
    {
        $client = Client::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->with('workspace')
            ->where('portal_token', $token)
            ->first();

        abort_if($client === null, 404);

        $invoices = Invoice::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->where('workspace_id', $client->workspace_id)
            ->where('client_id', $client->getKey())
            ->whereNotNull('public_token')
            ->where('status', '!=', InvoiceStatus::Draft)
            ->latest('issue_date')
            ->latest('id')
            ->get();

        $outstanding = $invoices
            ->filter(fn (Invoice $invoice): bool => $invoice->status->isPayable())
            ->reduce(
                fn (string $carry, Invoice $invoice): string => Money::add($carry, $invoice->balanceDue()),
                '0.00',
            );

        return response()
            ->view('pages.clients.portal', [
                'client' => $client,
                'invoices' => $invoices,
                'outstanding' => $outstanding,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
