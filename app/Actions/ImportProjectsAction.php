<?php

namespace App\Actions;

use App\Enums\ProjectStatus;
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

            $startDate = CsvDate::parse($row['values']['start_date'] ?? null);

            if ($startDate === false) {
                $errors[] = 'Baris '.$row['line'].': tanggal mulai harus berformat YYYY-MM-DD atau DD/MM/YYYY.';
                $rowFailed = true;
            }

            $deadline = CsvDate::parse($row['values']['deadline'] ?? null);

            if ($deadline === false) {
                $errors[] = 'Baris '.$row['line'].': tenggat harus berformat YYYY-MM-DD atau DD/MM/YYYY.';
                $rowFailed = true;
            }

            if (is_string($startDate) && is_string($deadline) && $deadline < $startDate) {
                $errors[] = 'Baris '.$row['line'].': tenggat tidak boleh mendahului tanggal mulai.';
                $rowFailed = true;
            }

            $client = ClientMatcher::resolve(
                $workspace,
                $data['client_email'] ?? null,
                $data['client_name'] ?? null,
            );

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
}
