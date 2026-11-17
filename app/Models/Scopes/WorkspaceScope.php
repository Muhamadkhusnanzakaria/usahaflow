<?php

namespace App\Models\Scopes;

use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class WorkspaceScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $workspace = app(WorkspaceContext::class)->current();

        if ($workspace) {
            $builder->where($model->qualifyColumn('workspace_id'), $workspace->getKey());

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
