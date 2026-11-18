<x-layouts.app :title="'Edit Tugas'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('projects.show', $task->project) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke {{ $task->project->name }}
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline" icon="folder">{{ $task->project->name }}</x-badge>
                <x-badge variant="{{ $task->status->tone() }}" dot>{{ $task->status->label() }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Edit tugas</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Perbarui tugas <span class="font-semibold text-ink">{{ $task->title }}</span>.
            </p>
        </div>

        <x-card title="Informasi tugas" description="Hanya judul tugas yang wajib diisi. Penanggung jawab dan tenggat bersifat opsional.">
            @include('pages.tasks._form', [
                'task' => $task,
                'project' => $task->project,
                'members' => $members,
                'action' => route('tasks.update', $task),
                'method' => 'PUT',
                'submitLabel' => 'Simpan perubahan',
            ])
        </x-card>
    </div>
</x-layouts.app>
