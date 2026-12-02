<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\CsvExporter;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Owner/admin CSV exports for the active workspace. Every export is scoped by
 * the workspace context, streams rows instead of loading them all at once, and
 * records an audit entry with the exported type and row count.
 */
class DataExportController extends Controller
{
    public function clients(WorkspaceContext $context): StreamedResponse
    {
        $workspace = $this->authorizeExport($context);
        $count = Client::query()->count();

        $rows = Client::query()
            ->orderBy('name')
            ->lazy()
            ->map(fn (Client $client): array => [
                $client->getKey(),
                $client->name,
                $client->client_type->label(),
                $client->company_name,
                $client->email,
                $client->phone,
                $client->address,
                $client->city,
                $client->country,
                $client->status->label(),
                $client->created_at?->toDateTimeString(),
            ]);

        $this->audit($workspace, 'clients', $count);

        return CsvExporter::stream($this->filename('klien'), [
            'ID', 'Nama', 'Tipe', 'Perusahaan', 'Email', 'Telepon', 'Alamat', 'Kota', 'Negara',
            'Status', 'Dibuat',
        ], $rows);
    }

    public function projects(WorkspaceContext $context): StreamedResponse
    {
        $workspace = $this->authorizeExport($context);
        $count = Project::query()->count();

        $rows = Project::query()
            ->with('client')
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn (Builder $query) => $query->where('status', TaskStatus::Done),
            ])
            ->orderBy('name')
            ->lazy()
            ->map(function (Project $project): array {
                $total = (int) $project->tasks_count;
                $done = (int) $project->completed_tasks_count;

                return [
                    $project->getKey(),
                    $project->name,
                    $project->client?->name,
                    $project->status->label(),
                    $project->start_date?->toDateString(),
                    $project->deadline?->toDateString(),
                    $total === 0 ? 0 : (int) floor(($done / $total) * 100),
                    $project->created_at?->toDateTimeString(),
                ];
            });

        $this->audit($workspace, 'projects', $count);

        return CsvExporter::stream($this->filename('proyek'), [
            'ID', 'Nama Proyek', 'Klien', 'Status', 'Tanggal Mulai', 'Tenggat', 'Progres (%)',
            'Dibuat',
        ], $rows);
    }

    public function invoices(WorkspaceContext $context): StreamedResponse
    {
        $workspace = $this->authorizeExport($context);
        $count = Invoice::query()->count();

        $rows = Invoice::query()
            ->orderByDesc('id')
            ->lazy()
            ->map(fn (Invoice $invoice): array => [
                $invoice->invoice_number,
                $invoice->status->label(),
                $invoice->issue_date?->toDateString(),
                $invoice->due_date?->toDateString(),
                $invoice->client_name,
                $invoice->client_email,
                $invoice->total,
                $invoice->paid_amount,
                $invoice->balanceDue(),
                $invoice->created_at?->toDateTimeString(),
            ]);

        $this->audit($workspace, 'invoices', $count);

        return CsvExporter::stream($this->filename('invoice'), [
            'Nomor Invoice', 'Status', 'Tanggal Terbit', 'Jatuh Tempo', 'Klien', 'Email', 'Total',
            'Dibayar', 'Sisa', 'Dibuat',
        ], $rows);
    }

    private function authorizeExport(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        Gate::authorize('update', $workspace);

        return $workspace;
    }

    private function audit(Workspace $workspace, string $type, int $count): void
    {
        AuditTrail::record('data.exported', $workspace, [
            'type' => $type,
            'count' => $count,
        ]);
    }

    private function filename(string $label): string
    {
        return sprintf('usahaflow-%s-%s.csv', $label, now()->format('Y-m-d'));
    }
}
