<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Show every task in the active workspace across projects, with search and
     * filters. Tasks stay scoped to the active workspace by the global scope.
     */
    public function index(Request $request, WorkspaceContext $context): View
    {
        Gate::authorize('viewAny', Task::class);

        $workspace = $context->current();

        abort_if($workspace === null, 403);

        $search = trim((string) $request->input('q'));
        $status = TaskStatus::tryFrom((string) $request->input('status'));
        $priority = TaskPriority::tryFrom((string) $request->input('priority'));
        $assigneeId = $request->filled('assignee_id') ? (int) $request->input('assignee_id') : null;
        $projectId = $request->filled('project_id') ? (int) $request->input('project_id') : null;
        $due = in_array($request->input('due'), ['overdue', 'today', 'upcoming', 'none'], true)
            ? (string) $request->input('due')
            : null;

        $tasks = Task::query()
            ->with(['project', 'assignee'])
            ->whereHas('project')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($status instanceof TaskStatus, fn ($query) => $query->where('status', $status))
            ->when($priority instanceof TaskPriority, fn ($query) => $query->where('priority', $priority))
            ->when($assigneeId !== null, fn ($query) => $query->where('assignee_id', $assigneeId))
            ->when($projectId !== null, fn ($query) => $query->where('project_id', $projectId))
            ->when($due === 'overdue', fn ($query) => $query
                ->whereDate('due_date', '<', today())
                ->where('status', '!=', TaskStatus::Done))
            ->when($due === 'today', fn ($query) => $query
                ->whereDate('due_date', today())
                ->where('status', '!=', TaskStatus::Done))
            ->when($due === 'upcoming', fn ($query) => $query
                ->whereDate('due_date', '>', today())
                ->where('status', '!=', TaskStatus::Done))
            ->when($due === 'none', fn ($query) => $query->whereNull('due_date'))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByRaw('due_date IS NULL, due_date, id')
            ->paginate(20)
            ->withQueryString();

        $openTasks = Task::query()->whereHas('project')->where('status', '!=', TaskStatus::Done);

        return view('pages.tasks.index', [
            'tasks' => $tasks,
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'assigneeId' => $assigneeId,
            'projectId' => $projectId,
            'due' => $due,
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
            'counts' => [
                'open' => (clone $openTasks)->count(),
                'overdue' => (clone $openTasks)->whereDate('due_date', '<', today())->count(),
                'today' => (clone $openTasks)->whereDate('due_date', today())->count(),
                'done' => Task::query()->whereHas('project')->where('status', TaskStatus::Done)->count(),
            ],
        ]);
    }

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
