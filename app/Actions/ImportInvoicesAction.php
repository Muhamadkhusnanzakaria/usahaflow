<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\ClientMatcher;
use App\Support\CsvDate;
use App\Support\CsvImport;
use App\Support\WorkspaceEntitlements;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Import draft invoices from a CSV upload. Each row becomes one draft invoice
 * with a single line item; issuing, payments, and public tokens stay manual so
 * an import can never send a bill or record money by accident.
 */
final class ImportInvoicesAction
{
    private const MONEY_PATTERN = '/^\d+(\.\d{1,2})?$/';

    private const QUANTITY_PATTERN = '/^\d+(\.\d{1,3})?$/';

    private const TAX_PATTERN = '/^(100|\d{1,2})(\.\d{1,2})?$/';

    /**
     * @return int number of imported draft invoices
     */
    public function execute(Workspace $workspace, UploadedFile $file, int $createdBy): int
    {
        [$headers, $rows] = CsvImport::parse($file, [
            'klien' => 'client_name',
            'client' => 'client_name',
            'email_klien' => 'client_email',
            'email_client' => 'client_email',
            'deskripsi' => 'description',
            'jumlah' => 'quantity',
            'harga_satuan' => 'unit_price',
            'harga' => 'unit_price',
            'pajak' => 'tax_rate',
            'jatuh_tempo' => 'due_date',
            'catatan' => 'notes',
        ]);

        if (! in_array('description', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => 'Header "description" (atau "deskripsi") wajib ada pada baris pertama CSV.',
            ]);
        }

        if (! in_array('unit_price', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => 'Header "unit_price" (atau "harga_satuan") wajib ada pada baris pertama CSV.',
            ]);
        }

        $validated = $this->validateRows($workspace, $rows);

        $entitlements = WorkspaceEntitlements::for($workspace);
        $remaining = $entitlements->remaining('invoices_per_month');

        if ($remaining !== null && count($validated) > $remaining) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'Paket %s hanya menyisakan %d invoice bulan ini. Kurangi baris impor atau ajukan upgrade ke Pro.',
                    $entitlements->plan()->name,
                    $remaining,
                ),
            ]);
        }

        DB::transaction(function () use ($workspace, $validated, $createdBy): void {
            $action = app(CreateDraftInvoiceAction::class);

            foreach ($validated as $row) {
                $action->execute($workspace, $row['client'], [
                    'due_date' => $row['due_date'],
                    'tax_rate' => $row['tax_rate'],
                    'notes' => $row['notes'],
                    'items' => [[
                        'description' => $row['description'],
                        'quantity' => $row['quantity'],
                        'unit_price' => $row['unit_price'],
                    ]],
                ], $createdBy);
            }
        });

        AuditTrail::record('invoices.imported', $workspace, [
            'count' => count($validated),
        ]);

        return count($validated);
    }

    /**
     * @param  list<array{line: int, values: array<string, string|null>}>  $rows
     * @return list<array{client: Client, description: string, quantity: string, unit_price: string, tax_rate: string, due_date: string|null, notes: string|null}>
     */
    private function validateRows(Workspace $workspace, array $rows): array
    {
        $validated = [];
        $errors = [];

        foreach ($rows as $row) {
            $values = array_map(
                fn ($value) => $value === '' ? null : $value,
                array_intersect_key($row['values'], array_flip([
                    'client_email', 'client_name', 'description', 'quantity', 'unit_price',
                    'tax_rate', 'due_date', 'notes',
                ])),
            );

            $values['quantity'] ??= '1';
            $values['tax_rate'] ??= '0';

            $validator = Validator::make($values, [
                'description' => ['required', 'string', 'max:190'],
                'quantity' => ['required', 'string', 'regex:'.self::QUANTITY_PATTERN, 'gt:0'],
                'unit_price' => ['required', 'string', 'regex:'.self::MONEY_PATTERN, 'gt:0'],
                'tax_rate' => ['required', 'string', 'regex:'.self::TAX_PATTERN],
                'notes' => ['nullable', 'string', 'max:2000'],
                'client_email' => ['nullable', 'email', 'max:190'],
                'client_name' => ['nullable', 'string', 'max:120'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = 'Baris '.$row['line'].': '.$message;
                }

                continue;
            }

            $data = $validator->validated();
            $rowFailed = false;

            $client = ClientMatcher::resolve(
                $workspace,
                $data['client_email'] ?? null,
                $data['client_name'] ?? null,
            );

            if ($client === null) {
                $errors[] = 'Baris '.$row['line'].': isi client_email atau client (nama klien).';
                $rowFailed = true;
            } elseif ($client === false) {
                $errors[] = 'Baris '.$row['line'].': klien tidak ditemukan atau ambigu di workspace ini.';
                $rowFailed = true;
            }

            $dueDate = CsvDate::parse($row['values']['due_date'] ?? null);

            if ($dueDate === false) {
                $errors[] = 'Baris '.$row['line'].': jatuh tempo harus berformat YYYY-MM-DD atau DD/MM/YYYY.';
                $rowFailed = true;
            } elseif (is_string($dueDate) && $dueDate < now()->toDateString()) {
                $errors[] = 'Baris '.$row['line'].': jatuh tempo tidak boleh sebelum hari ini.';
                $rowFailed = true;
            }

            if ($rowFailed || ! $client instanceof Client) {
                continue;
            }

            $validated[] = [
                'client' => $client,
                'description' => $data['description'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'tax_rate' => $data['tax_rate'],
                'due_date' => is_string($dueDate) ? $dueDate : null,
                'notes' => $data['notes'] ?? null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return $validated;
    }
}
