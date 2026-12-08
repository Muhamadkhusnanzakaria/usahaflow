<?php

namespace App\Actions;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transfer ownership of a workspace to another active member. The current
 * owner becomes an admin so the workspace always keeps at least one manager,
 * and the new owner's pivot role is promoted in the same transaction.
 */
final class TransferWorkspaceOwnershipAction
{
    public function execute(Workspace $workspace, User $currentOwner, User $newOwner): Workspace
    {
        return DB::transaction(function () use ($workspace, $currentOwner, $newOwner): Workspace {
            $locked = Workspace::query()
                ->whereKey($workspace->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isOwnedBy($currentOwner)) {
                throw ValidationException::withMessages([
                    'member_id' => 'Hanya pemilik workspace yang dapat mentransfer kepemilikan.',
                ]);
            }

            if ($locked->isOwnedBy($newOwner)) {
                throw ValidationException::withMessages([
                    'member_id' => 'Pilih anggota lain sebagai pemilik baru.',
                ]);
            }

            if (! $locked->hasMember($newOwner)) {
                throw ValidationException::withMessages([
                    'member_id' => 'Pemilik baru harus anggota workspace ini.',
                ]);
            }

            $locked->forceFill(['owner_id' => $newOwner->getKey()])->save();

            $locked->members()->updateExistingPivot($currentOwner->getKey(), [
                'role' => WorkspaceRole::Admin->value,
            ]);

            $locked->members()->updateExistingPivot($newOwner->getKey(), [
                'role' => WorkspaceRole::Owner->value,
            ]);

            AuditTrail::record('workspace.ownership_transferred', $locked, [
                'from_user_id' => $currentOwner->getKey(),
                'from_name' => $currentOwner->name,
                'to_user_id' => $newOwner->getKey(),
                'to_name' => $newOwner->name,
            ]);

            return $locked->refresh();
        });
    }
}
