<x-layouts.app :title="'Catat penjualan'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted transition hover:text-brand">
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 4.5-7.5 7.5L15 19.5"/></svg>
            Kembali ke penjualan
        </a>

        <section>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>Workspace</x-badge>
                <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Catat penjualan</h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Pilih produk atau jasa, isi jumlah, dan simpan. Harga diambil dari katalog saat penyimpanan,
                total dihitung di server, dan stok produk yang dilacak berkurang otomatis.
            </p>
        </section>

        @if ($errors->any())
            <x-alert variant="danger">{{ $errors->first() }}</x-alert>
        @endif

        @include('pages.sales._form')
    </div>
</x-layouts.app>
