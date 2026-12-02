<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Shared CSV reader for bulk imports. It normalizes encoding, detects the
 * delimiter, strips a UTF-8 BOM from the header row, and enforces the row cap
 * before any caller starts validating or writing data.
 */
final class CsvImport
{
    public const MAX_ROWS = 1000;

    /**
     * @param  array<string, string>  $aliases  normalized header => canonical header
     * @return array{0: list<string>, 1: list<array{line: int, values: array<string, string|null>}>}
     */
    public static function parse(UploadedFile $file, array $aliases = []): array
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

        $headers = array_map(
            fn ($header): string => self::normalizeHeader((string) $header, $aliases),
            $rawHeaders,
        );

        $rows = [];
        $line = 1;

        while (($raw = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if (self::isEmptyRow($raw)) {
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
     * @param  array<string, string>  $aliases
     */
    private static function normalizeHeader(string $header, array $aliases): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $header = strtolower(trim($header));
        $header = str_replace([' ', '-'], '_', $header);

        return $aliases[$header] ?? $header;
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
