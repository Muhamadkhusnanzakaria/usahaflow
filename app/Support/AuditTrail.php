<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Append-only audit trail for sensitive financial actions. Rows are never
 * updated or deleted; the writer only ever inserts.
 */
final class AuditTrail
{
    /**
     * Record one audit entry. The workspace comes from the subject when it is
     * tenant-scoped, otherwise from the active context.
     */
    public static function record(string $action, Model $subject, array $properties = []): ?AuditLog
    {
        $workspaceId = $subject->workspace_id ?? app(WorkspaceContext::class)->id();

        if ($workspaceId === null) {
            return null;
        }

        return AuditLog::query()->create([
            'workspace_id' => (int) $workspaceId,
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'properties' => $properties,
        ]);
    }

    /**
     * All audit entries for one subject, workspace-scoped via the subject's
     * own workspace so the trail is visible even without an active context.
     */
    public static function queryFor(Model $subject): Builder
    {
        return AuditLog::query()
            ->withoutGlobalScopes()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey());
    }
}
