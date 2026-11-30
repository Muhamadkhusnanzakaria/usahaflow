<?php

namespace App\Support;

use App\Models\InvoiceSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Workspace-unique invoice numbers of the form INV/{YYYYMM}/{seq}, e.g.
 * INV/202611/0001. A per-workspace, per-period counter row is locked with
 * `lockForUpdate` inside the caller's transaction so concurrent creations
 * never share a number.
 */
final class InvoiceNumberGenerator
{
    public const FORMAT = 'INV/{period}/{seq}';

    /**
     * Generate the next number for the workspace in the given transaction.
     * The caller is responsible for wrapping this in DB::transaction().
     */
    public static function next(int $workspaceId, ?Carbon $date = null): string
    {
        $period = ($date ?? now())->format('Ym');

        // Create the counter row if it does not exist yet. `insertOrIgnore`
        // tolerates a concurrent transaction inserting the same workspace and
        // period, which the unique index guards, instead of throwing.
        InvoiceSequence::query()->insertOrIgnore([
            'workspace_id' => $workspaceId,
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = InvoiceSequence::query()
            ->where('workspace_id', $workspaceId)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf('INV/%s/%04d', $period, $sequence->last_number);
    }

    /**
     * Convenience wrapper when no outer transaction exists.
     */
    public static function nextWithinTransaction(int $workspaceId, ?Carbon $date = null): string
    {
        return DB::transaction(fn (): string => self::next($workspaceId, $date));
    }
}
