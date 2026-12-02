<?php

namespace App\Actions;

use App\Enums\ClientType;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\CsvImport;
use App\Support\WorkspaceEntitlements;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Import clients from a CSV upload. Parsing and validation happen before any
 * write, so one bad row rejects the whole file instead of leaving a partial
 * import. Rows are created inside a single transaction and the workspace plan
 * limit is checked against the number of valid rows.
 */
final class ImportClientsAction
{
    /**
     * @return int number of imported clients
     */
    public function execute(Workspace $workspace, UploadedFile $file, int $createdBy): int
    {
        [$headers, $rows] = CsvImport::parse($file, [
            'nama' => 'name',
            'telepon' => 'phone',
            'perusahaan' => 'company_name',
            'company' => 'company_name',
            'tipe' => 'client_type',
            'type' => 'client_type',
            'alamat' => 'address',
            'kota' => 'city',
            'negara' => 'country',
            'catatan' => 'notes',
        ]);

        if (! in_array('name', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => 'Header "name" (atau "nama") wajib ada pada baris pertama CSV.',
            ]);
        }

        $validated = $this->validateRows($workspace, $rows);

        $entitlements = WorkspaceEntitlements::for($workspace);
        $remaining = $entitlements->remaining('clients');

        if ($remaining !== null && count($validated) > $remaining) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'Paket %s hanya menyisakan %d klien. Kurangi baris impor atau ajukan upgrade ke Pro.',
                    $entitlements->plan()->name,
                    $remaining,
                ),
            ]);
        }

        DB::transaction(function () use ($workspace, $validated, $createdBy): void {
            foreach ($validated as $row) {
                $workspace->clients()->create([
                    'client_type' => $row['client_type'],
                    'name' => $row['name'],
                    'company_name' => $row['company_name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'address' => $row['address'],
                    'city' => $row['city'],
                    'country' => $row['country'],
                    'notes' => $row['notes'],
                    'created_by' => $createdBy,
                ]);
            }
        });

        AuditTrail::record('clients.imported', $workspace, [
            'count' => count($validated),
        ]);

        return count($validated);
    }

    /**
     * @param  list<array{line: int, values: array<string, string|null>}>  $rows
     * @return list<array{name: string, email: string|null, phone: string|null, company_name: string|null, client_type: ClientType, address: string|null, city: string|null, country: string|null, notes: string|null}>
     */
    private function validateRows(Workspace $workspace, array $rows): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'nullable',
                'email',
                'max:190',
                Rule::unique('clients', 'email')->where('workspace_id', $workspace->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'client_type' => ['nullable', Rule::enum(ClientType::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        $validated = [];
        $errors = [];
        $seenEmails = [];

        foreach ($rows as $row) {
            $values = array_intersect_key($row['values'], $rules);
            $values = array_map(fn ($value) => $value === '' ? null : $value, $values);

            if (isset($values['client_type']) && is_string($values['client_type'])) {
                $values['client_type'] = strtolower($values['client_type']);
            }

            $validator = Validator::make($values, $rules);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = 'Baris '.$row['line'].': '.$message;
                }

                continue;
            }

            $data = $validator->validated();
            $email = isset($data['email']) && $data['email'] !== null
                ? mb_strtolower($data['email'])
                : null;

            if ($email !== null) {
                if (isset($seenEmails[$email])) {
                    $errors[] = 'Baris '.$row['line'].': email '.$data['email'].' duplikat di dalam file.';

                    continue;
                }

                $seenEmails[$email] = true;
            }

            $validated[] = [
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'client_type' => isset($data['client_type'])
                    ? ClientType::from($data['client_type'])
                    : ClientType::Individual,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'notes' => $data['notes'] ?? null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return $validated;
    }
}
