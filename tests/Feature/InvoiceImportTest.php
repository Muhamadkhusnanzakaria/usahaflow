<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InvoiceImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_import_draft_invoices_from_csv(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $dueDate = now()->addDays(10)->toDateString();

        $csv = $this->csv(
            ['client_email', 'description', 'quantity', 'unit_price', 'tax_rate', 'due_date', 'notes'],
            [
                ['klien@example.test', 'Jasa desain', '2', '1500000.00', '11', $dueDate, 'Termin pertama'],
                ['klien@example.test', 'Konsultasi', '', '500000.00', '', '', ''],
            ],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $invoices = Invoice::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $invoices);

        $first = $invoices[0];

        $this->assertSame($client->id, $first->client_id);
        $this->assertSame(InvoiceStatus::Draft, $first->status);
        $this->assertNull($first->issue_date);
        $this->assertNull($first->public_token);
        $this->assertSame($owner->id, $first->created_by);
        $this->assertSame('3000000.00', (string) $first->subtotal);
        $this->assertSame('330000.00', (string) $first->tax_amount);
        $this->assertSame('3330000.00', (string) $first->total);
        $this->assertSame($dueDate, $first->due_date?->toDateString());
        $this->assertSame('Termin pertama', $first->notes);
        $this->assertCount(1, $first->items);
        $this->assertSame('Jasa desain', $first->items[0]->description);
        $this->assertSame('3000000.00', (string) $first->items[0]->line_total);

        $second = $invoices[1];

        $this->assertSame('1.000', (string) $second->items[0]->quantity);
        $this->assertSame('500000.00', (string) $second->total);
        $this->assertNull($second->due_date);

        $audit = AuditLog::query()
            ->where('action', 'invoices.imported')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame(2, $audit->properties['count']);
    }

    public function test_import_accepts_indonesian_headers_and_semicolon_delimiters(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'PT Klien Indonesia',
        ]);

        $csv = $this->csv(
            ['klien', 'deskripsi', 'jumlah', 'harga_satuan', 'pajak', 'jatuh_tempo', 'catatan'],
            [[
                'PT Klien Indonesia',
                'Jasa pemeliharaan',
                '3',
                '250000.00',
                '10',
                now()->addDays(14)->format('d/m/Y'),
                'Catatan Indonesia',
            ]],
            ';',
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame($client->id, $invoice->client_id);
        $this->assertSame('750000.00', (string) $invoice->subtotal);
        $this->assertSame('75000.00', (string) $invoice->tax_amount);
        $this->assertSame('825000.00', (string) $invoice->total);
        $this->assertSame(now()->addDays(14)->toDateString(), $invoice->due_date?->toDateString());
        $this->assertSame('Catatan Indonesia', $invoice->notes);
    }

    public function test_unknown_client_email_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price'],
            [['tidak-ada@example.test', 'Jasa desain', '100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_client_from_another_workspace_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $otherWorkspace = $this->createWorkspaceFor(User::factory()->create());
        Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'email' => 'rahasia@example.test',
        ]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price'],
            [['rahasia@example.test', 'Jasa desain', '100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_ambiguous_client_name_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        Client::factory()->count(2)->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Sama',
        ]);

        $csv = $this->csv(
            ['client', 'description', 'unit_price'],
            [['Nama Sama', 'Jasa desain', '100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_missing_client_reference_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['description', 'unit_price'],
            [['Jasa desain', '100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_invalid_or_negative_money_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price'],
            [['klien@example.test', 'Jasa desain', '-100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_due_date_before_today_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price', 'due_date'],
            [['klien@example.test', 'Jasa desain', '100000.00', now()->subDay()->toDateString()]],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_invalid_due_date_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price', 'due_date'],
            [['klien@example.test', 'Jasa desain', '100000.00', '2026-13-40']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_one_invalid_row_rejects_the_whole_import(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'klien@example.test',
        ]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price'],
            [
                ['klien@example.test', 'Jasa valid', '100000.00'],
                ['klien@example.test', '', '100000.00'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    public function test_import_respects_the_free_plan_monthly_invoice_limit(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'kuota@example.test',
        ]);

        Invoice::factory()
            ->forClient($client)
            ->count(9)
            ->create(['created_at' => now()]);

        $csv = $this->csv(
            ['client_email', 'description', 'unit_price'],
            [
                ['kuota@example.test', 'Jasa satu', '100000.00'],
                ['kuota@example.test', 'Jasa dua', '100000.00'],
            ],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(9, $this->invoiceCount($workspace->id));
    }

    public function test_members_cannot_open_or_submit_the_import_form(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)->get(route('invoices.import.create'))->assertForbidden();
        $this->actingAs($member)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', "description,unit_price\nJasa,100000.00\n"),
            ])
            ->assertForbidden();
    }

    public function test_template_download_contains_the_expected_headers(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $response = $this->actingAs($owner)->get(route('invoices.import.template'));

        $response->assertOk()->assertDownload('usahaflow-template-invoice.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString(
            'client_email,client,description,quantity,unit_price,tax_rate,due_date,notes',
            $csv,
        );
        $this->assertStringContainsString('contoh@example.test', $csv);
    }

    public function test_csv_without_description_header_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $csv = $this->csv(
            ['client_email', 'unit_price'],
            [['klien@example.test', '100000.00']],
        );

        $this->actingAs($owner)
            ->post(route('invoices.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('invoices.csv', $csv),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->invoiceCount($workspace->id));
    }

    private function invoiceCount(int $workspaceId): int
    {
        return Invoice::withoutGlobalScopes()
            ->where('workspace_id', $workspaceId)
            ->count();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function csv(array $headers, array $rows, string $delimiter = ','): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $headers, $delimiter, '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, $delimiter, '"', '');
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }
}
