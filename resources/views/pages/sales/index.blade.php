<x-layouts.app :title="'Penjualan'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Penjualan
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Catat penjualan dari katalog produk dan jasa. Stok produk yang dilacak berkurang otomatis,
                    dan setiap penjualan dapat diubah menjadi invoice draf tanpa menghitung ulang total secara manual.
                </p>
            </div>

            <x-button :href="route('sales.create')" icon="plus" class="shrink-0">
                Catat penjualan
            </x-button>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                label="Total penjualan"
                :value="$counts['total']"
                hint="Transaksi tercatat di workspace ini"
                icon="receipt"
                tone="neutral"
            />

            <x-stat-card
                label="Bulan ini"
                :value="$counts['month_count']"
                hint="Jumlah transaksi bulan berjalan"
                icon="chart"
                tone="brand"
            />

            <x-stat-card
                label="Nilai bulan ini"
                :value="\App\Support\Formatter::rupiah($counts['month_total'])"
                hint="Total penjualan bulan berjalan"
                icon="wallet"
                tone="success"
            />

            <x-stat-card
                label="Sudah berinvoice"
                :value="$counts['invoiced']"
                hint="Penjualan yang sudah punya invoice draf"
                icon="clipboard"
                tone="warning"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('sales.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nomor penjualan atau nama klien..."
                            aria-label="Cari penjualan"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Cari
                    </x-button>

                    @if ($search !== '')
                        <x-button :href="route('sales.index')" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $sales->total() }} transaksi</x-badge>
                </div>
            </div>

            @if ($sales->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="receipt" class="size-6" />
                    </span>

                    @if ($search !== '')
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada penjualan yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Coba kata kunci lain atau reset pencarian untuk melihat seluruh transaksi.
                        </p>

                        <x-button :href="route('sales.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset pencarian
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada penjualan</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Catat penjualan pertama dari katalog produk atau jasa. Stok produk yang dilacak
                            akan disesuaikan otomatis.
                        </p>

                        <x-button :href="route('sales.create')" class="mt-5" icon="plus">
                            Catat penjualan pertama
                        </x-button>
                    @endif
                </div>
            @else
                <div class="divide-y divide-line/80">
                    @foreach ($sales as $sale)
                        <a
                            href="{{ route('sales.show', $sale) }}"
                            class="flex flex-col gap-3 px-5 py-4 transition hover:bg-surface-muted sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $sale->sale_number }}</p>

                                    @if ($sale->isVoided())
                                        <x-badge variant="danger" dot>Void</x-badge>
                                    @elseif ($sale->hasInvoice())
                                        <x-badge variant="success" dot>Sudah invoice</x-badge>
                                    @else
                                        <x-badge variant="outline">Belum invoice</x-badge>
                                    @endif
                                </div>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    {{ $sale->sale_date->translatedFormat('d M Y') }}
                                    · {{ $sale->client?->name ?? 'Tanpa klien' }}
                                    · {{ $sale->items_count }} item
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 sm:justify-end">
                                <div class="text-right">
                                    <p class="text-sm font-semibold {{ $sale->isVoided() ? 'text-muted line-through' : 'text-ink' }}">{{ \App\Support\Formatter::rupiah($sale->total) }}</p>
                                    <p class="text-[0.6875rem] text-muted">Total</p>
                                </div>

                                <x-icon name="chevron-right" class="size-4 text-muted" />
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($sales->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $sales->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
