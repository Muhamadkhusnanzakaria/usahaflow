<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stream tabular data as a UTF-8 CSV download. Cells are prefixed when they
 * start with a spreadsheet formula character so exported data cannot execute
 * formulas when opened in Excel or Sheets.
 */
final class CsvExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public static function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            // Excel needs a BOM to detect UTF-8 correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv(
                    $handle,
                    array_map(fn (mixed $value): string => self::sanitize($value), $row),
                    ',',
                    '"',
                    '',
                );
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function sanitize(mixed $value): string
    {
        $value = (string) ($value ?? '');

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
