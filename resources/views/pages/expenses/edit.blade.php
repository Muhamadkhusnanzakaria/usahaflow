<x-layouts.app :title="'Edit Pengeluaran'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('expenses.show', $expense) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke pengeluaran
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge :variant="$expense->category->tone()">{{ $expense->category->label() }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Edit pengeluaran</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Perubahan dicatat di jejak audit. Gunakan hapus hanya jika catatan ini memang tidak berlaku.
            </p>
        </div>

        <x-card title="Detail pengeluaran" description="Semua kolom bertanda wajib diisi kecuali catatan.">
            @include('pages.expenses._form', [
                'expense' => $expense,
                'action' => route('expenses.update', $expense),
                'method' => 'PATCH',
                'submitLabel' => 'Simpan perubahan',
            ])
        </x-card>
    </div>
</x-layouts.app>
