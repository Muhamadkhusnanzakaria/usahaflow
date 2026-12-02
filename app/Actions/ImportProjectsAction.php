<?php

namespace App\Actions;

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\CsvImport;
use App\Support\WorkspaceEntitlements;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Import projects from a CSV upload. Every row is validated before a single
 * insert runs, so one bad row rejects the whole file instead of leaving a
 * partial import. Client links are resolved by email first, then by an
 * unambiguous name within the active workspace.
 */
final class ImportProjectsAction
{
    /**
     * @return int number of imported projects
     */
    public function execute(Workspace $workspace, UploadedFile $file, int $createdBy): int
    {
        [$headers, $rows] = CsvImport::parse($file, [
            'nama' => 'name',
            'nama_proyek' => 'name',
            'deskripsi' => 'description',
            'klien' => 'client_name',
            'client' => 'client_name',
            'email_klien' => 'client_email',
            'email_client' => 'client_email',
            'tanggal_mulai' => 'start_date',
            'mulai' => 'start_date',
            'tenggat' => 'deadline',
            'tanggal_selesai' => 'deadline',
            'status_proyek' => 'status',
        ]);

        if (! in_array('name', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => 'Header "name" (atau "nama") wajib ada pada baris pertama CSV.',
            ]);
        }

        $validated = $this->validateRows($workspace, $rows);

        $entitlements = WorkspaceEntitlements::for($workspace);
        $remaining = $entitlements->remaining('projects');

        if ($remaining !== null && count($validated) > $remaining) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'Paket %s hanya menyisakan %d proyek. Kurangi baris impor atau ajukan upgrade ke Pro.',
                    $entitlements->plan()->name,
                    $remaining,
                ),
            ]);
        }

        DB::transaction(function () use ($workspace, $validated, $createdBy): void {
            foreach ($validated as $row) {
                $workspace->projects()->create([
                    'client_id' => $row['client_id'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'status' => $row['status'],
                    'start_date' => $row['start_date'],
                    'deadline' => $row['deadline'],
                    'created_by' => $createdBy,
                ]);
            }
        });

        AuditTrail::record('projects.imported', $workspace, [
            'count' => count($validated),
        ]);

        return count($validated);
    }

    /**
     * @param  list<array{line: int, values: array<string, string|null>}>  $rows
     * @return list<array{client_id: int|null, name: string, description: string|null, status: ProjectStatus, start_date: string|null, deadline: string|null}>
     */
    private function validateRows(Workspace $workspace, array $rows): array
    {
        $validated = [];
        $errors = [];

        foreach ($rows as $row) {
            $values = array_map(
                fn ($value) => $value === '' ? null : $value,
                array_intersect_key($row['values'], array_flip([
                    'name', 'description', 'client_email', 'client_name',
                ])),
            );

            $validator = Validator::make($values, [
                'name' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:5000'],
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

            $status = $this->parseStatus($row['values']['status'] ?? null);

            if ($status === false) {
                $errors[] = 'Baris '.$row['line'].': status "'.($row['values']['status'] ?? '').'" tidak dikenal.';
                $rowFailed = true;
            }

            $startDate = $this->parseDate($row['values']['start_date'] ?? null);

            if ($startDate === false) {
                $errors[] = 'Baris '.$row['line'].': tanggal mulai harus berformat YYYY-MM-DD atau DD/MM/YYYY.';
                $rowFailed = true;
            }

            $deadline = $this->parseDate($row['values']['deadline'] ?? null);

            if ($deadline === false) {
                $errors[] = 'Baris '.$row['line'].': tenggat harus berformat YYYY-MM-DD atau DD/MM/YYYY.';
                $rowFailed = true;
            }

            if (is_string($startDate) && is_string($deadline) && $deadline < $startDate) {
                $errors[] = 'Baris '.$row['line'].': tenggat tidak boleh mendahului tanggal mulai.';
                $rowFailed = true;
            }

            $client = $this->resolveClient($workspace, $data);

            if ($client === false) {
                $errors[] = 'Baris '.$row['line'].': klien tidak ditemukan atau ambigu di workspace ini.';
                $rowFailed = true;
            }

            if ($rowFailed) {
                continue;
            }

            $validated[] = [
                'client_id' => $client instanceof Client ? $client->getKey() : null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $status instanceof ProjectStatus ? $status : ProjectStatus::Planning,
                'start_date' => is_string($startDate) ? $startDate : null,
                'deadline' => is_string($deadline) ? $deadline : null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return $validated;
    }

    /**
     * Resolve an optional client by email, then by an exact, unambiguous name.
     * Returns null when no client column was supplied and false when a lookup
     * was attempted but did not match exactly one client.
     *
     * @param  array<string, string|null>  $data
     */
    private function resolveClient(Workspace $workspace, array $data): Client|false|null
    {
        $email = isset($data['client_email']) && $data['client_email'] !== null
            ? mb_strtolower($data['client_email'])
            : null;

        if ($email !== null) {
            return Client::query()
                ->withoutGlobalScope(WorkspaceScope::class)
                ->where('workspace_id', $workspace->getKey())
                ->where('email', $email)
                ->first() ?? false;
        }

        $name = $data['client_name'] ?? null;

        if ($name === null) {
            return null;
        }

        $matches = Client::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->where('workspace_id', $workspace->getKey())
            ->where('name', $name)
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : false;
    }

    private function parseStatus(?string $value): ProjectStatus|false
    {
        if ($value === null || trim($value) === '') {
            return ProjectStatus::Planning;
        }

        $normalized = str_replace([' ', '-'], '_', mb_strtolower(trim($value)));

        return match ($normalized) {
            'perencanaan', 'planning' => ProjectStatus::Planning,
            'berjalan', 'active' => ProjectStatus::Active,
            'ditunda', 'on_hold' => ProjectStatus::OnHold,
            'selesai', 'completed' => ProjectStatus::Completed,
            'dibatalkan', 'cancelled', 'canceled' => ProjectStatus::Cancelled,
            default => false,
        };
    }

    private function parseDate(?string $value): string|false|null
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($date === false) {
                continue;
            }

            $errors = DateTimeImmutable::getLastErrors();

            if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                continue;
            }

            if ($date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return false;
    }
}
