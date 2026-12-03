<x-layouts.app :title="'Produk & Stok'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Produk &amp; stok
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Kelola produk dan jasa, harga jual, serta pergerakan stok. Setiap perubahan stok dicatat
                    sebagai riwayat yang tidak bisa diubah, dan stok tidak pernah boleh negatif.
                </p>
            </div>

            <x-button :href="route('products.create')" icon="plus" class="shrink-0">
                Tambah produk
            </x-button>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                label="Total item"
                :value="$counts['total']"
                hint="Produk dan jasa di workspace ini"
                icon="layers"
                tone="neutral"
            />

            <x-stat-card
                label="Produk"
                :value="$counts['products']"
                hint="Item fisik dengan stok"
                icon="box"
                tone="brand"
            />

            <x-stat-card
                label="Jasa"
                :value="$counts['services']"
                hint="Layanan tanpa stok"
                icon="sparkles"
                tone="success"
            />

            <x-stat-card
                label="Nonaktif"
                :value="$counts['inactive']"
                hint="Disembunyikan dari pilihan baru"
                icon="archive"
                tone="warning"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('products.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama atau SKU..."
                            aria-label="Cari produk"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="type"
                        aria-label="Filter tipe"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua tipe</option>
                        @foreach (\App\Enums\ProductType::cases() as $option)
                            <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

                    <select
                        name="status"
                        aria-label="Filter status"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua status</option>
                        <option value="active" @selected($active === 'active')>Aktif</option>
                        <option value="inactive" @selected($active === 'inactive')>Nonaktif</option>
                    </select>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($search !== '' || $type !== null || $active !== null)
                        <x-button :href="route('products.index')" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $products->total() }} item</x-badge>
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="box" class="size-6" />
                    </span>

                    @if ($search !== '' || $type !== null || $active !== null)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada item yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Coba kata kunci lain atau reset filter untuk melihat seluruh produk dan jasa.
                        </p>

                        <x-button :href="route('products.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset pencarian
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada produk</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tambahkan produk fisik atau jasa pertama. Stok awal dicatat lewat pergerakan
                            "Stok masuk" setelah produk dibuat.
                        </p>

                        <x-button :href="route('products.create')" class="mt-5" icon="plus">
                            Tambah produk pertama
                        </x-button>
                    @endif
                </div>
            @else
                <div class="divide-y divide-line/80">
                    @foreach ($products as $product)
                        @php
                            $stock = (string) $product->stock_quantity;
                            $hasStock = $product->tracksStock() && \App\Support\Money::isPositive($stock, 3);
                            $isEmpty = $product->tracksStock() && ! $hasStock;
                        @endphp

                        <a
                            href="{{ route('products.show', $product) }}"
                            class="flex flex-col gap-3 px-5 py-4 transition hover:bg-surface-muted sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $product->name }}</p>
                                    <x-badge :variant="$product->type->tone()">{{ $product->type->label() }}</x-badge>

                                    @unless ($product->is_active)
                                        <x-badge variant="neutral">Nonaktif</x-badge>
                                    @endunless
                                </div>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    {{ $product->sku ? 'SKU '.$product->sku : 'Tanpa SKU' }}
                                    · {{ $product->unit }}
                                    · diperbarui {{ $product->updated_at->translatedFormat('d M Y') }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 sm:justify-end">
                                @if ($product->tracksStock())
                                    <div class="text-right">
                                        <p class="text-sm font-semibold {{ $isEmpty ? 'text-danger' : 'text-ink' }}">
                                            {{ \App\Support\Money::trim($stock) }} {{ $product->unit }}
                                        </p>
                                        <p class="text-[0.6875rem] text-muted">
                                            {{ $isEmpty ? 'Stok habis' : 'Stok tersedia' }}
                                        </p>
                                    </div>
                                @endif

                                <div class="text-right">
                                    <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($product->price) }}</p>
                                    <p class="text-[0.6875rem] text-muted">Harga jual</p>
                                </div>

                                <x-icon name="chevron-right" class="size-4 text-muted" />
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $products->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
