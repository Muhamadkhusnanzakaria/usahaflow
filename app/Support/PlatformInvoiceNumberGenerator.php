<?php

namespace App\Support;

use App\Models\PlatformInvoiceSequence;
use Illuminate\Support\Carbon;

/**
 * Platform-wide invoice numbers of the form PLT/{YYYYMM}/{seq}. A single
 * counter row per period is locked inside the caller's transaction.
 */
final class PlatformInvoiceNumberGenerator
{
    public const FORMAT = 'PLT/{period}/{seq}';

    public static function next(?Carbon $date = null): string
    {
        $period = ($date ?? now())->format('Ym');

        PlatformInvoiceSequence::query()->insertOrIgnore([
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = PlatformInvoiceSequence::query()
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf('PLT/%s/%04d', $period, $sequence->last_number);
    }
}
