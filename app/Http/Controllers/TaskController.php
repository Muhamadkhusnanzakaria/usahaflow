<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Show the form for creating a task inside a project.
     */
    public function create(Project $project): View
    {
        Gate::authorize('view', $project);
        Gate::authorize('create', Task::class);

        $members = $project->workspace->members()->orderBy('users.name')->get();

        return view('pages.tasks.create', [
            'project' => $project,
            'members' => $members,
        ]);
    }

    /**
     * Store a task in the given project of the active workspace.
     */
    public function store(StoreTaskRequest $request, Project $project): RedirectResponse
    {
        $task = $project->tasks()->create([
            ...$request->validated(),
            'workspace_id' => $project->workspace_id,
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Tugas '.$task->title.' berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a task.
     */
    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        $project = $task->project;

        // A task whose project has been soft-deleted has no live detail page.
        abort_if($project === null, 404);

        $members = $project->workspace->members()->orderBy('users.name')->get();

        return view('pages.tasks.edit', [
            'task' => $task->load('project'),
            'members' => $members,
        ]);
    }

    /**
     * Update a task in the active workspace.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return $this->redirectAfterChange(
            $task,
            'Tugas '.$task->title.' berhasil diperbarui.',
        );
    }

    /**
     * Quick status update for a task from the project detail page.
     */
    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return $this->redirectAfterChange(
            $task,
            'Status tugas '.$task->title.' berhasil diperbarui.',
        );
    }

    /**
     * Soft delete a task and keep the row recoverable.
     */
    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $title = $task->title;
        $task->delete();

        return $this->redirectAfterChange(
            $task,
            'Tugas '.$title.' berhasil dihapus.',
        );
    }

    /**
     * Return to the task's project when it still exists; otherwise fall back
     * to the project list so a soft-deleted project cannot break the redirect.
     */
    private function redirectAfterChange(Task $task, string $message): RedirectResponse
    {
        $project = $task->project;

        $response = $project !== null
            ? redirect()->route('projects.show', $project)
            : redirect()->route('projects.index');

        return $response->with('status', $message);
    }
}
