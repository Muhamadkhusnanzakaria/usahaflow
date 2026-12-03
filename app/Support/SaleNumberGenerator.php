<?php

namespace App\Support;

use App\Models\SaleSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Workspace-unique sale numbers of the form SAL/{YYYYMM}/{seq}, e.g.
 * SAL/202612/0001. A per-workspace, per-period counter row is locked with
 * `lockForUpdate` inside the caller's transaction so concurrent creations
 * never share a number.
 */
final class SaleNumberGenerator
{
    public const FORMAT = 'SAL/{period}/{seq}';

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
        SaleSequence::query()->insertOrIgnore([
            'workspace_id' => $workspaceId,
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = SaleSequence::query()
            ->where('workspace_id', $workspaceId)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf('SAL/%s/%04d', $period, $sequence->last_number);
    }

    /**
     * Convenience wrapper when no outer transaction exists.
     */
    public static function nextWithinTransaction(int $workspaceId, ?Carbon $date = null): string
    {
        return DB::transaction(fn (): string => self::next($workspaceId, $date));
    }
}
