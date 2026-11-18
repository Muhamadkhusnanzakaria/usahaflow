<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'project_id' => Project::factory(),
            'title' => fake()->unique()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Medium,
            'assignee_id' => null,
            'due_date' => null,
            'created_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Task $task): void {
            $workspaceId = Project::withoutGlobalScopes()
                ->whereKey($task->project_id)
                ->value('workspace_id');

            if ($workspaceId !== null && (int) $task->workspace_id !== (int) $workspaceId) {
                $task->forceFill(['workspace_id' => $workspaceId])->saveQuietly();
            }
        });
    }

    /**
     * Indicate the task belongs to the given project's workspace.
     */
    public function forProject(Project $project): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->getKey(),
        ]);
    }

    /**
     * Indicate the task is done.
     */
    public function done(): static
    {
        return $this->state(fn (): array => [
            'status' => TaskStatus::Done,
        ]);
    }

    /**
     * Indicate the task is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'status' => TaskStatus::InProgress,
        ]);
    }

    /**
     * Indicate the task is urgent.
     */
    public function urgent(): static
    {
        return $this->state(fn (): array => [
            'priority' => TaskPriority::Urgent,
        ]);
    }

    /**
     * Indicate the task has an explicit assignee (must be a workspace member).
     */
    public function assignedTo(User $user): static
    {
        return $this->state(fn (): array => [
            'assignee_id' => $user->getKey(),
        ]);
    }
}
