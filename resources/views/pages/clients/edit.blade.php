<x-layouts.app :title="'Ubah Klien'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('clients.show', $client) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke detail klien
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline">{{ $currentWorkspaceRole?->label() ?? 'Anggota' }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Ubah klien</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Perbarui data <span class="font-semibold text-ink">{{ $client->name }}</span>. Perubahan hanya berlaku di workspace ini.
            </p>
        </div>

        <x-card title="Informasi klien" description="Perubahan langsung tersimpan setelah formulir dikirim.">
            @include('pages.clients._form', [
                'client' => $client,
                'action' => route('clients.update', $client),
                'method' => 'PUT',
                'submitLabel' => 'Simpan perubahan',
            ])
        </x-card>
    </div>
</x-layouts.app>
