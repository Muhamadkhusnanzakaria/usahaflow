<x-layouts.app :title="'Tambah Tugas'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('projects.show', $project) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke {{ $project->name }}
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline" icon="folder">{{ $project->name }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Tambah tugas</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Tugas baru akan masuk ke proyek <span class="font-semibold text-ink">{{ $project->name }}</span>.
            </p>
        </div>

        <x-card title="Informasi tugas" description="Hanya judul tugas yang wajib diisi. Penanggung jawab dan tenggat bersifat opsional.">
            @include('pages.tasks._form', [
                'task' => null,
                'project' => $project,
                'members' => $members,
                'action' => route('projects.tasks.store', $project),
                'method' => 'POST',
                'submitLabel' => 'Simpan tugas',
            ])
        </x-card>
    </div>
</x-layouts.app>
