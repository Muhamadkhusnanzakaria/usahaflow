<?php

namespace App\Support;

use App\Models\SaleReturnSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Workspace-unique sale return numbers of the form RET/{YYYYMM}/{seq}, e.g.
 * RET/202612/0001. A per-workspace, per-period counter row is locked with
 * `lockForUpdate` inside the caller's transaction so concurrent returns never
 * share a number.
 */
final class SaleReturnNumberGenerator
{
    public const FORMAT = 'RET/{period}/{seq}';

    /**
     * Generate the next number for the workspace in the given transaction.
     * The caller is responsible for wrapping this in DB::transaction().
     */
    public static function next(int $workspaceId, ?Carbon $date = null): string
    {
        $period = ($date ?? now())->format('Ym');

        SaleReturnSequence::query()->insertOrIgnore([
            'workspace_id' => $workspaceId,
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = SaleReturnSequence::query()
            ->where('workspace_id', $workspaceId)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf('RET/%s/%04d', $period, $sequence->last_number);
    }

    /**
     * Convenience wrapper when no outer transaction exists.
     */
    public static function nextWithinTransaction(int $workspaceId, ?Carbon $date = null): string
    {
        return DB::transaction(fn (): string => self::next($workspaceId, $date));
    }
}
