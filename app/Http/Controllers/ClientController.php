<?php

namespace App\Http\Controllers;

use App\Actions\ImportClientsAction;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Http\Requests\ImportClientsRequest;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\CsvExporter;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    /**
     * Display clients in the active workspace with search, type filter, and
     * status tabs.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $search = trim((string) $request->input('q'));
        $type = ClientType::tryFrom((string) $request->input('type')) ?? null;
        $status = ClientStatus::tryFrom((string) $request->input('status')) ?? ClientStatus::Active;

        $clients = Client::query()
            ->with('creator')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")))
            ->when($type instanceof ClientType, fn ($query) => $query->where('client_type', $type))
            ->where('status', $status)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.clients.index', [
            'clients' => $clients,
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'activeCount' => Client::query()->where('status', ClientStatus::Active)->count(),
            'archivedCount' => Client::query()->where('status', ClientStatus::Archived)->count(),
        ]);
    }

    /**
     * Show a client detail page in the active workspace.
     */
    public function show(Client $client): View
    {
        Gate::authorize('view', $client);

        return view('pages.clients.show', [
            'client' => $client->load('creator'),
        ]);
    }

    /**
     * Show the form for creating a client.
     */
    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('pages.clients.create');
    }

    /**
     * Show the CSV import form.
     */
    public function importForm(): View
    {
        Gate::authorize('import', Client::class);

        return view('pages.clients.import');
    }

    /**
     * Import clients from a CSV upload. Validation happens before any write.
     */
    public function import(ImportClientsRequest $request, WorkspaceContext $context): RedirectResponse
    {
        Gate::authorize('import', Client::class);

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $count = app(ImportClientsAction::class)->execute(
            $this->workspace($context),
            $file,
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('clients.index')
            ->with('status', $count.' klien berhasil diimpor.');
    }

    /**
     * Download an empty CSV template with the accepted columns and one sample
     * row.
     */
    public function importTemplate(): StreamedResponse
    {
        Gate::authorize('import', Client::class);

        return CsvExporter::stream('usahaflow-template-klien.csv', [
            'name', 'email', 'phone', 'company_name', 'client_type', 'address', 'city', 'country',
            'notes',
        ], [[
            'Contoh Klien',
            'contoh@example.test',
            '08123456789',
            'PT Contoh',
            'company',
            'Jl. Contoh No. 1',
            'Jakarta',
            'Indonesia',
            'Contoh catatan',
        ]]);
    }

    /**
     * Store a client in the active workspace.
     */
    public function store(StoreClientRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $this->workspace($context);
        $context->entitlements()?->ensureWithinLimit('clients');

        $client = $workspace->clients()->create([
            ...$request->validated(),
            'created_by' => $request->user()->getKey(),
            'status' => ClientStatus::Active,
        ]);

        return redirect()
            ->route('clients.show', $client)
            ->with('status', 'Klien '.$client->name.' berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a client.
     */
    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('pages.clients.edit', [
            'client' => $client,
        ]);
    }

    /**
     * Update a client in the active workspace.
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()
            ->route('clients.show', $client)
            ->with('status', 'Data klien '.$client->name.' berhasil diperbarui.');
    }

    /**
     * Archive a client. The record and any future transaction history stay
     * intact; the client only leaves the active list.
     */
    public function archive(Client $client): RedirectResponse
    {
        Gate::authorize('archive', $client);

        $client->forceFill(['status' => ClientStatus::Archived])->save();

        return redirect()
            ->route('clients.index', ['status' => ClientStatus::Archived->value])
            ->with('status', 'Klien '.$client->name.' berhasil diarsipkan.');
    }

    /**
     * Restore an archived client back to the active list.
     */
    public function restore(Client $client): RedirectResponse
    {
        Gate::authorize('restore', $client);

        $client->forceFill(['status' => ClientStatus::Active])->save();

        return redirect()
            ->route('clients.index')
            ->with('status', 'Klien '.$client->name.' berhasil dipulihkan.');
    }

    /**
     * Enable the client portal. The first call creates the token; later calls
     * are idempotent so an already-shared link keeps working.
     */
    public function enablePortal(Client $client): RedirectResponse
    {
        Gate::authorize('sharePortal', $client);

        $alreadyEnabled = $client->portal_token !== null;

        $client->ensurePortalToken();

        if (! $alreadyEnabled) {
            AuditTrail::record('client.portal_enabled', $client);
        }

        return redirect()
            ->route('clients.show', $client)
            ->with('status', $alreadyEnabled
                ? 'Portal klien sudah aktif.'
                : 'Portal klien berhasil diaktifkan.');
    }

    /**
     * Rotate the portal token so an old or leaked link stops working.
     */
    public function rotatePortal(Client $client): RedirectResponse
    {
        Gate::authorize('sharePortal', $client);

        $client->rotatePortalToken();

        AuditTrail::record('client.portal_rotated', $client);

        return redirect()
            ->route('clients.show', $client)
            ->with('status', 'Tautan portal klien berhasil diperbarui. Tautan lama tidak berlaku lagi.');
    }

    /**
     * Soft delete a client from the active workspace. The row stays in the
     * database so no business history is lost; only owner and admin may call
     * this.
     */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $name = $client->name;
        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('status', 'Klien '.$name.' berhasil dihapus.');
    }

    private function workspace(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        return $workspace;
    }
}
