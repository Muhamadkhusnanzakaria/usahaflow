<x-layouts.app :title="'Edit '.$product->name">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('products.show', $product) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke produk
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge :variant="$product->type->tone()">{{ $product->type->label() }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">Edit produk</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Perubahan harga tidak mengubah riwayat stok. Untuk mengubah produk menjadi jasa, stoknya
                harus sudah 0.
            </p>
        </div>

        <x-card title="Informasi produk" description="Nama, tipe, satuan, dan harga jual wajib diisi.">
            @include('pages.products._form', [
                'product' => $product,
                'action' => route('products.update', $product),
                'method' => 'PATCH',
                'submitLabel' => 'Simpan perubahan',
            ])
        </x-card>
    </div>
</x-layouts.app>
