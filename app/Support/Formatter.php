<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Display helpers for money and dates in the Indonesian convention:
 * thousand separator "." and decimal separator "," (1.250.000,50).
 */
final class Formatter
{
    /**
     * Format a decimal money string for display, e.g. "1250000.50" → "1.250.000,50".
     */
    public static function money(string|int|float $amount, int $scale = 2): string
    {
        $amount = Money::normalize($amount);
        $scale = max(0, min(8, $scale));

        $negative = str_starts_with($amount, '-');
        $abs = $negative ? substr($amount, 1) : $amount;

        [$integer, $fraction] = array_pad(explode('.', $abs, 2), 2, '');

        $integer = number_format((int) $integer, 0, ',', '.');

        $fraction = substr(str_pad($fraction, $scale, '0'), 0, $scale);
        $fraction = rtrim($fraction, '0');

        $result = $fraction !== '' ? $integer.','.$fraction : $integer;

        return $negative ? '-'.$result : $result;
    }

    /**
     * Format a decimal money string as Indonesian rupiah, e.g. "Rp 1.250.000,50".
     */
    public static function rupiah(string|int|float $amount, int $scale = 2): string
    {
        return 'Rp '.self::money($amount, $scale);
    }

    /**
     * Human date: "18 Nov 2026".
     */
    public static function date(?string $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        return Carbon::parse($date)->translatedFormat('d M Y');
    }
}
