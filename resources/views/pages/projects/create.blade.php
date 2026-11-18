<x-layouts.app :title="'Tambah Proyek'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke proyek
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline">{{ $currentWorkspaceRole?->label() ?? 'Anggota' }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Tambah proyek</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Proyek baru otomatis terikat ke workspace <span class="font-semibold text-ink">{{ $currentWorkspace->name }}</span>.
                Progres akan dihitung dari tugas selesai.
            </p>
        </div>

        <x-card title="Informasi proyek" description="Hanya nama proyek yang wajib diisi. Klien dan tanggal bersifat opsional.">
            @include('pages.projects._form', [
                'project' => null,
                'action' => route('projects.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan proyek',
            ])
        </x-card>
    </div>
</x-layouts.app>
