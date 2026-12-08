<x-layouts.app :title="$product->name">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke produk
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge :variant="$product->type->tone()">{{ $product->type->label() }}</x-badge>
                <x-badge :variant="$product->is_active ? 'success' : 'neutral'">
                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                </x-badge>

                @if ($product->sku)
                    <x-badge variant="outline" icon="clipboard">{{ $product->sku }}</x-badge>
                @endif
            </div>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="truncate font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $product->name }}</h1>

                    @if ($product->description)
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">{{ $product->description }}</p>
                    @endif
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($product->tracksStock())
                        <x-button href="#catat-stok" icon="plus">
                            Catat stok
                        </x-button>
                    @endif

                    <x-button :href="route('products.edit', $product)" variant="secondary" icon="pencil">
                        Edit
                    </x-button>

                    @can('delete', $product)
                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm(@js('Hapus produk '.$product->name.'?'))">
                            @csrf
                            @method('DELETE')

                            <x-button type="submit" variant="danger" icon="trash">
                                Hapus
                            </x-button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        @if ($errors->has('product'))
            <x-alert variant="danger">{{ $errors->first('product') }}</x-alert>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <x-card
                title="Ringkasan item"
                description="Harga dan stok yang tersimpan saat ini."
                class="lg:col-span-2"
            >
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Harga jual</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($product->price) }}</dd>
                    </div>

                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Harga modal</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">
                            {{ $product->cost_price !== null ? \App\Support\Formatter::rupiah($product->cost_price) : '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Satuan</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $product->unit }}</dd>
                    </div>

                    <div class="sm:col-span-3 border-t border-line/80 pt-4">
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Stok saat ini</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-2">
                            @if ($product->tracksStock())
                                <span class="font-display text-2xl font-extrabold {{ \App\Support\Money::isPositive((string) $product->stock_quantity, 3) ? 'text-ink' : 'text-danger' }}">
                                    {{ \App\Support\Money::trim((string) $product->stock_quantity) }}
                                </span>
                                <span class="text-sm text-muted">{{ $product->unit }}</span>

                                @if (! \App\Support\Money::isPositive((string) $product->stock_quantity, 3))
                                    <x-badge variant="danger">Stok habis</x-badge>
                                @endif
                            @else
                                <span class="text-sm font-medium text-muted">Jasa tidak memakai stok.</span>
                            @endif
                        </dd>
                    </div>

                    <div class="sm:col-span-3 border-t border-line/80 pt-4">
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Metadata</dt>
                        <dd class="mt-1 text-xs leading-relaxed text-muted">
                            Dibuat oleh {{ $product->creator?->name ?? 'sistem' }}
                            · {{ $product->created_at->translatedFormat('d M Y') }}
                            · terakhir diperbarui {{ $product->updated_at->translatedFormat('d M Y') }}
                        </dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Catat pergerakan" description="Stok masuk, keluar, atau koreksi.">
                @if ($product->tracksStock())
                    <form method="POST" action="{{ route('products.stock.store', $product) }}" class="space-y-4" id="catat-stok">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="type" class="block text-xs font-semibold text-ink-soft">Jenis</label>

                            <select
                                id="type"
                                name="type"
                                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('type')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
                            >
                                @foreach (\App\Enums\StockMovementType::cases() as $option)
                                    <option value="{{ $option->value }}" @selected(old('type', \App\Enums\StockMovementType::In->value) === $option->value)>
                                        {{ $option->label() }}
                                    </option>
                                @endforeach
                            </select>

                            @if (filled($errors->first('type')))
                                <p id="type-error" class="text-xs font-medium text-danger">{{ $errors->first('type') }}</p>
                            @endif
                        </div>

                        <x-input
                            name="quantity"
                            label="Jumlah"
                            inputmode="decimal"
                            :value="old('quantity')"
                            :error="$errors->first('quantity')"
                            required
                            placeholder="10"
                            hint="Stok masuk/keluar memakai angka positif. Koreksi boleh negatif."
                        />

                        <x-input
                            name="note"
                            label="Catatan (opsional)"
                            :value="old('note')"
                            :error="$errors->first('note')"
                            placeholder="Pembelian awal, barang rusak, stok opname..."
                        />

                        <x-button type="submit" icon="check" class="w-full">
                            Simpan pergerakan
                        </x-button>
                    </form>
                @else
                    <p class="text-xs leading-relaxed text-muted">
                        Item ini adalah jasa sehingga tidak memiliki stok. Ubah tipe menjadi Produk dan
                        aktifkan "Lacak stok" jika ingin mencatat persediaan.
                    </p>
                @endif
            </x-card>
        </div>

        <x-card title="Riwayat stok" description="Ledger append-only; setiap perubahan mencatat stok sebelum dan sesudah." padding="p-0">
            @if ($movements->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-12 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-surface-muted text-muted">
                        <x-icon name="layers" class="size-6" />
                    </span>

                    <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada pergerakan stok</h3>
                    <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                        Catat stok masuk pertama untuk memulai riwayat persediaan item ini.
                    </p>
                </div>
            @else
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Riwayat stok</caption>
                        <thead>
                            <tr class="border-b border-line/80 bg-surface-muted/60 text-[0.6875rem] uppercase tracking-wide text-muted">
                                <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Waktu</th>
                                <th scope="col" class="px-3 py-2.5 font-semibold">Jenis</th>
                                <th scope="col" class="px-3 py-2.5 text-right font-semibold">Perubahan</th>
                                <th scope="col" class="px-3 py-2.5 text-right font-semibold">Stok</th>
                                <th scope="col" class="px-3 py-2.5 font-semibold">Catatan</th>
                                <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Oleh</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($movements as $movement)
                                @php
                                    $quantity = (string) $movement->quantity;
                                    $isPositive = \App\Support\Money::isPositive($quantity, 3);
                                @endphp

                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-xs text-muted sm:px-6">
                                        {{ $movement->created_at->translatedFormat('d M Y H:i') }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <x-badge :variant="$movement->type->tone()">{{ $movement->type->label() }}</x-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                        {{ $isPositive ? '+' : '' }}{{ \App\Support\Money::trim($quantity) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-xs text-muted">
                                        {{ \App\Support\Money::trim((string) $movement->stock_before) }}
                                        <span aria-hidden="true">→</span>
                                        <span class="font-semibold text-ink">{{ \App\Support\Money::trim((string) $movement->stock_after) }}</span>
                                    </td>
                                    <td class="max-w-xs px-3 py-3 text-xs text-muted">
                                        {{ $movement->note ?: '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-xs text-muted sm:px-6">
                                        {{ $movement->creator?->name ?? 'sistem' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($movements->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $movements->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
