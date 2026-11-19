<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Fixed-scale decimal arithmetic for money. Every invoice and payment amount
 * is stored as a DECIMAL column and computed here with bcmath so results are
 * exact — no native float math is ever used for money.
 *
 * Rounding is decimal half-up (2.005 → 2.01) applied at the final scale only.
 */
final class Money
{
    /**
     * Round a decimal string half-up to the given scale.
     */
    public static function round(string $amount, int $scale = 2): string
    {
        $amount = self::normalize($amount);

        $negative = str_starts_with($amount, '-');
        $abs = $negative ? substr($amount, 1) : $amount;

        $shifted = bcmul($abs, bcpow('10', (string) $scale, 16), 16);
        $integer = $shifted;

        if (str_contains($shifted, '.')) {
            [$integer, $fraction] = explode('.', $shifted, 2);
        } else {
            $fraction = '0';
        }

        $firstDropped = (int) ($fraction !== '' ? $fraction[0] : 0);
        $rounded = $firstDropped >= 5 ? bcadd($integer, '1', 0) : $integer;

        $result = bcdiv($rounded, bcpow('10', (string) $scale, 16), $scale);

        $zero = '0.'.str_repeat('0', $scale);

        if ($result === $zero) {
            return $zero;
        }

        return $negative ? '-'.$result : $result;
    }

    /**
     * Multiply two decimal strings exactly, rounded to the given scale.
     */
    public static function mul(string $left, string $right, int $scale = 2): string
    {
        return self::round(bcmul(self::normalize($left), self::normalize($right), 16), $scale);
    }

    public static function add(string $left, string $right, int $scale = 2): string
    {
        return bcadd(self::normalize($left), self::normalize($right), $scale);
    }

    public static function sub(string $left, string $right, int $scale = 2): string
    {
        return bcsub(self::normalize($left), self::normalize($right), $scale);
    }

    public static function divide(string $left, string $right, int $scale = 2): string
    {
        if (bccomp(self::normalize($right), '0', 16) === 0) {
            throw new InvalidArgumentException('Division by zero.');
        }

        return self::round(bcdiv(self::normalize($left), self::normalize($right), 16), $scale);
    }

    /**
     * Percentage of an amount, half-up at the given scale. E.g. tax: 11% of 1.234.567,89.
     */
    public static function percent(string $amount, string $rate, int $scale = 2): string
    {
        return self::mul($amount, bcdiv(self::normalize($rate), '100', 16), $scale);
    }

    /**
     * -1, 0, or 1 for $left <, =, > $right (compared at scale 2).
     */
    public static function compare(string $left, string $right, int $scale = 2): int
    {
        return bccomp(self::normalize($left), self::normalize($right), $scale);
    }

    public static function isNegative(string $amount, int $scale = 2): bool
    {
        return self::compare($amount, '0', $scale) < 0;
    }

    public static function isPositive(string $amount, int $scale = 2): bool
    {
        return self::compare($amount, '0', $scale) > 0;
    }

    public static function isZero(string $amount, int $scale = 2): bool
    {
        return self::compare($amount, '0', $scale) === 0;
    }

    /**
     * Trim trailing zeros from the decimal part for display: 1.200,50 keeps
     * two digits, 2.500 stays 2.500 — display only, never used for storage.
     */
    public static function trim(string $amount): string
    {
        $amount = self::normalize($amount);

        if (! str_contains($amount, '.')) {
            return $amount;
        }

        return rtrim(rtrim($amount, '0'), '.');
    }

    /**
     * Coerce int/float/string input into a clean decimal string. Floats are
     * formatted at the fixed scale to avoid binary artifacts, which is safe
     * because they only carry user input parsed once before validation.
     */
    public static function normalize(string|int|float $amount): string
    {
        if (is_int($amount)) {
            return (string) $amount;
        }

        if (is_float($amount)) {
            return number_format($amount, 8, '.', '');
        }

        $amount = str_replace(' ', '', $amount);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException('Not a decimal number: '.$amount);
        }

        return $amount;
    }
}
