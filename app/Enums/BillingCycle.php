<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan',
            self::Yearly => 'Tahunan',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Monthly => 'bulan',
            self::Yearly => 'tahun',
        };
    }

    /**
     * Add one billing period to the supplied date.
     */
    public function addTo(\DateTimeInterface $date): Carbon
    {
        $carbon = Carbon::instance($date);

        return match ($this) {
            self::Monthly => $carbon->copy()->addMonthNoOverflow(),
            self::Yearly => $carbon->copy()->addYearNoOverflow(),
        };
    }
}
