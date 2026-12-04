<x-layouts.app :title="'Catat Pengeluaran'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke pengeluaran
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline">{{ $currentWorkspaceRole?->label() ?? 'Anggota' }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Catat pengeluaran</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Isi kategori, deskripsi, jumlah, dan tanggal. Jumlah harus lebih dari nol dan tanggal tidak
                boleh melewati hari ini.
            </p>
        </div>

        <x-card title="Detail pengeluaran" description="Semua kolom bertanda wajib diisi kecuali catatan.">
            @include('pages.expenses._form', [
                'expense' => null,
                'action' => route('expenses.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan pengeluaran',
            ])
        </x-card>
    </div>
</x-layouts.app>
