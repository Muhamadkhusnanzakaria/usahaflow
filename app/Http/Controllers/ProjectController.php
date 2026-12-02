<?php

namespace App\Http\Controllers;

use App\Actions\ImportProjectsAction;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\ImportProjectsRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Support\CsvExporter;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    /**
     * Display projects in the active workspace with search and filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $search = trim((string) $request->input('q'));
        $status = ProjectStatus::tryFrom((string) $request->input('status'));
        $clientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;

        $projects = Project::query()
            ->with(['client', 'creator'])
            ->withCount(['tasks', 'tasks as tasks_done_count' => fn ($query) => $query->where('status', TaskStatus::Done)])
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($status instanceof ProjectStatus, fn ($query) => $query->where('status', $status))
            ->when($clientId !== null, fn ($query) => $query->where('client_id', $clientId))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('pages.projects.index', [
            'projects' => $projects,
            'search' => $search,
            'status' => $status,
            'clientId' => $clientId,
            'clients' => Client::query()->orderBy('name')->orderBy('id')->get(['id', 'name']),
            'counts' => [
                'total' => Project::query()->count(),
                'active' => Project::query()->where('status', ProjectStatus::Active)->count(),
                'completed' => Project::query()->where('status', ProjectStatus::Completed)->count(),
                'planning' => Project::query()->where('status', ProjectStatus::Planning)->count(),
            ],
        ]);
    }

    /**
     * Show a project detail page with its tasks.
     */
    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $taskStatus = TaskStatus::tryFrom((string) $request->input('task_status'));
        $taskPriority = TaskPriority::tryFrom((string) $request->input('priority'));
        $assigneeId = $request->filled('assignee_id') ? (int) $request->input('assignee_id') : null;

        $tasks = $project->tasks()
            ->with('assignee')
            ->when($taskStatus instanceof TaskStatus, fn ($query) => $query->where('status', $taskStatus))
            ->when($taskPriority instanceof TaskPriority, fn ($query) => $query->where('priority', $taskPriority))
            ->when($assigneeId !== null, fn ($query) => $query->where('assignee_id', $assigneeId))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByRaw('due_date IS NULL, due_date, id')
            ->get();

        $members = $project->workspace->members()->orderBy('users.name')->get();

        return view('pages.projects.show', [
            'project' => $project,
            'tasks' => $tasks,
            'taskStatus' => $taskStatus,
            'taskPriority' => $taskPriority,
            'assigneeId' => $assigneeId,
            'members' => $members,
            'progress' => $project->progressPercent(),
            'taskCounts' => [
                'total' => $project->tasks()->count(),
                'done' => $project->tasks()->where('status', TaskStatus::Done)->count(),
            ],
        ]);
    }

    /**
     * Show the form for creating a project.
     */
    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('pages.projects.create', [
            'clients' => Client::query()->orderBy('name')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    /**
     * Show the CSV import form.
     */
    public function importForm(): View
    {
        Gate::authorize('import', Project::class);

        return view('pages.projects.import');
    }

    /**
     * Import projects from a CSV upload. Validation happens before any write.
     */
    public function import(ImportProjectsRequest $request, WorkspaceContext $context): RedirectResponse
    {
        Gate::authorize('import', Project::class);

        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $count = app(ImportProjectsAction::class)->execute(
            $workspace,
            $file,
            (int) $request->user()->getKey(),
        );

        return redirect()
            ->route('projects.index')
            ->with('status', $count.' proyek berhasil diimpor.');
    }

    /**
     * Download an empty CSV template with the accepted columns and one sample
     * row.
     */
    public function importTemplate(): StreamedResponse
    {
        Gate::authorize('import', Project::class);

        return CsvExporter::stream('usahaflow-template-proyek.csv', [
            'name', 'client_email', 'status', 'start_date', 'deadline', 'description',
        ], [[
            'Contoh Proyek',
            'contoh@example.test',
            'active',
            '2026-12-01',
            '2026-12-31',
            'Deskripsi singkat proyek',
        ]]);
    }

    /**
     * Store a project in the active workspace.
     */
    public function store(StoreProjectRequest $request, WorkspaceContext $context): RedirectResponse
    {
        $workspace = $context->current();
        abort_unless($workspace !== null, 403);

        $context->entitlements()?->ensureWithinLimit('projects');

        $project = $workspace->projects()->create([
            ...$request->validated(),
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Proyek '.$project->name.' berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a project.
     */
    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('pages.projects.edit', [
            'project' => $project,
            'clients' => Client::query()->orderBy('name')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    /**
     * Update a project in the active workspace.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Data proyek '.$project->name.' berhasil diperbarui.');
    }

    /**
     * Soft delete a project and keep the row recoverable. Only owner and
     * admin may call this.
     */
    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $name = $project->name;
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('status', 'Proyek '.$name.' berhasil dihapus.');
    }
}
