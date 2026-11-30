<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Scopes\WorkspaceScope;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['client_id', 'name', 'description', 'status', 'start_date', 'deadline', 'created_by'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Every query is constrained to the active workspace. When no workspace
     * context exists, the scope fails closed instead of leaking all tenants.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new WorkspaceScope);
    }

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => ProjectStatus::class,
        'start_date' => 'date',
        'deadline' => 'date',
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Optional client link. Soft-deleted clients stay resolvable so a project
     * keeps its historical client label after the client row is removed.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Progress is always derived from task completion, never a stored number.
     * The queries bypass the workspace scope on purpose: the project itself
     * already pins the workspace, so the result is deterministic even without
     * an active workspace context.
     */
    public function progressPercent(): int
    {
        $tasks = Task::query()->withoutGlobalScope(WorkspaceScope::class)->where('project_id', $this->getKey());

        $total = (clone $tasks)->count();

        if ($total === 0) {
            return 0;
        }

        $done = (clone $tasks)->where('status', TaskStatus::Done)->count();

        return (int) floor(($done / $total) * 100);
    }
}
