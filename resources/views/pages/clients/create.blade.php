<x-layouts.app :title="'Tambah Klien'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('clients.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke klien
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline">{{ $currentWorkspaceRole?->label() ?? 'Anggota' }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Tambah klien</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Klien baru otomatis terikat ke workspace <span class="font-semibold text-ink">{{ $currentWorkspace->name }}</span>.
            </p>
        </div>

        <x-card title="Informasi klien" description="Isi data yang Anda perlukan. Hanya nama dan tipe klien yang wajib diisi.">
            @include('pages.clients._form', [
                'client' => null,
                'action' => route('clients.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan klien',
            ])
        </x-card>
    </div>
</x-layouts.app>
