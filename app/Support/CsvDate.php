<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Parse dates from imported rows. Accepts the ISO form plus the two common
 * Indonesian numeric forms and rejects overflow dates such as 2026-13-40.
 */
final class CsvDate
{
    /**
     * @return string|false|null Y-m-d for a valid date, null for an empty value,
     *                           false for an invalid value
     */
    public static function parse(?string $value): string|false|null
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
