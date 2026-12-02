<?php

namespace App\Actions;

use App\Enums\ClientType;
use App\Models\Workspace;
use App\Support\AuditTrail;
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
    private const MAX_ROWS = 1000;

    /**
     * @return int number of imported clients
     */
    public function execute(Workspace $workspace, UploadedFile $file, int $createdBy): int
    {
        [$headers, $rows] = $this->parse($file);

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
     * @return array{0: list<string>, 1: list<array{line: int, values: array<string, string|null>}>}
     */
    private function parse(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rawHeaders = fgetcsv($handle, 0, $delimiter, '"', '');

        if ($rawHeaders === false) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'File CSV kosong atau tidak dapat dibaca.',
            ]);
        }

        $headers = array_map(fn ($header): string => $this->normalizeHeader((string) $header), $rawHeaders);

        $rows = [];
        $line = 1;

        while (($raw = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if ($this->isEmptyRow($raw)) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file' => 'Impor dibatasi '.self::MAX_ROWS.' baris per file.',
                ]);
            }

            $values = [];

            foreach ($headers as $index => $header) {
                $values[$header] = isset($raw[$index]) ? trim((string) $raw[$index]) : '';
            }

            $rows[] = ['line' => $line, 'values' => $values];
        }

        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak berisi baris data.',
            ]);
        }

        return [$headers, $rows];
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

    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $header = strtolower(trim($header));
        $header = str_replace([' ', '-'], '_', $header);

        return match ($header) {
            'nama' => 'name',
            'telepon' => 'phone',
            'perusahaan', 'company' => 'company_name',
            'tipe', 'type' => 'client_type',
            'alamat' => 'address',
            'kota' => 'city',
            'negara' => 'country',
            'catatan' => 'notes',
            default => $header,
        };
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
