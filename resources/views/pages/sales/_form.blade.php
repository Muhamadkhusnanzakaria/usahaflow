@php
    // Validated old input (retry after an error), or one blank row.
    $seedRows = collect(old('items'))->values();

    if ($seedRows->isEmpty()) {
        $seedRows = collect([['product_id' => '', 'quantity' => '1']]);
    }
@endphp

<form
    method="POST"
    action="{{ route('sales.store') }}"
    class="space-y-5"
    x-data="{
        rows: @js($seedRows->all()),
        products: @js($productOptions),
        addRow() {
            this.rows.push({ product_id: '', quantity: '1' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
        product(id) {
            return this.products.find((item) => String(item.id) === String(id));
        },
        priceLabel(id) {
            const item = this.product(id);
            return item ? item.price_label : '—';
        },
        stockLabel(id) {
            const item = this.product(id);

            if (!item) {
                return 'Pilih produk atau jasa';
            }

            return item.tracks_stock
                ? 'Stok ' + item.stock_label + ' ' + item.unit
                : 'Jasa tanpa stok';
        }
    }"
>
    @csrf

    <x-card title="Detail penjualan" description="Tanggal, klien, dan pajak transaksi.">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="client_id" class="block text-xs font-semibold text-ink-soft">Klien (opsional)</label>

                <select
                    id="client_id"
                    name="client_id"
                    class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ $errors->has('client_id') ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
                >
                    <option value="">Tanpa klien</option>
                    @foreach ($clients as $option)
                        <option value="{{ $option->id }}" @selected((string) old('client_id') === (string) $option->id)>
                            {{ $option->name }}{{ $option->company_name ? ' — '.$option->company_name : '' }}
                        </option>
                    @endforeach
                </select>

                @if ($errors->has('client_id'))
                    <p class="text-xs font-medium text-danger">{{ $errors->first('client_id') }}</p>
                @else
                    <p class="text-xs leading-relaxed text-muted">
                        Klien diperlukan jika penjualan ini akan diubah menjadi invoice.
                    </p>
                @endif
            </div>

            <x-input
                name="sale_date"
                type="date"
                label="Tanggal penjualan"
                :value="old('sale_date', now()->toDateString())"
                :error="$errors->first('sale_date')"
                required
                hint="Tidak boleh melewati hari ini."
            />

            <x-input
                name="tax_rate"
                label="Tarif pajak (%)"
                icon="percent"
                inputmode="decimal"
                :value="old('tax_rate')"
                :error="$errors->first('tax_rate')"
                placeholder="11 atau 11.5"
                hint="Opsional — 0 sampai 100, maksimal dua desimal."
            />

            <x-textarea
                name="notes"
                label="Catatan (opsional)"
                :error="$errors->first('notes')"
                rows="3"
                placeholder="Nomor pesanan, instruksi pengiriman, atau catatan lain…"
            >{{ old('notes') }}</x-textarea>
        </div>
    </x-card>

    <x-card padding="p-0">
        <div class="flex items-center justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
            <div>
                <h2 class="font-display text-base font-bold text-ink">Item penjualan</h2>
                <p class="mt-1 text-xs text-muted">
                    Harga satuan diambil dari katalog. Subtotal, pajak, dan total dihitung ulang di server.
                </p>
            </div>

            <button
                type="button"
                x-on:click="addRow()"
                class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3 py-2 text-xs font-semibold text-ink transition hover:border-line-strong hover:bg-surface-muted"
            >
                <x-icon name="plus" class="size-3.5" />
                Tambah item
            </button>
        </div>

        @if ($errors->has('items.*'))
            <div class="mx-5 mt-4 rounded-xl border border-danger/40 bg-danger-soft/40 px-4 py-3 text-xs font-medium text-danger sm:mx-6">
                {{ $errors->first('items.*') }}
            </div>
        @endif

        @if ($errors->has('quantity'))
            <div class="mx-5 mt-4 rounded-xl border border-danger/40 bg-danger-soft/40 px-4 py-3 text-xs font-medium text-danger sm:mx-6">
                {{ $errors->first('quantity') }}
            </div>
        @endif

        <div class="space-y-3 px-5 py-4 sm:px-6">
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-surface-muted/60 p-4 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted" :for="'items-'+index+'-product_id'">
                            Produk atau jasa
                        </label>

                        <select
                            :name="'items['+index+'][product_id]'"
                            :id="'items-'+index+'-product_id'"
                            x-model="row.product_id"
                            required
                            class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Pilih produk atau jasa…</option>
                            @foreach ($productOptions as $option)
                                <option value="{{ $option['id'] }}">
                                    {{ $option['name'] }}{{ $option['tracks_stock'] ? ' · stok '.$option['stock_label'].' '.$option['unit'] : ' · jasa' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-3">
                        <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted" :for="'items-'+index+'-quantity'">
                            Jumlah
                        </label>

                        <input
                            type="text"
                            inputmode="decimal"
                            :name="'items['+index+'][quantity]'"
                            :id="'items-'+index+'-quantity'"
                            x-model="row.quantity"
                            required
                            placeholder="1 atau 2.5"
                            class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-right text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <div class="sm:col-span-3">
                        <p class="mb-1.5 text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Harga satuan</p>
                        <p class="text-sm font-semibold text-ink" x-text="priceLabel(row.product_id)">—</p>
                        <p class="mt-0.5 text-[0.6875rem] text-muted" x-text="stockLabel(row.product_id)">Pilih produk atau jasa</p>
                    </div>

                    <div class="flex items-end justify-end sm:col-span-1">
                        <button
                            type="button"
                            x-on:click="removeRow(index)"
                            class="inline-flex size-10 items-center justify-center rounded-xl text-muted transition hover:bg-danger-soft hover:text-danger"
                            aria-label="Hapus item ini"
                            title="Hapus item ini"
                        >
                            <x-icon name="trash" class="size-4" />
                        </button>
                    </div>
                </div>
            </template>

            <p class="text-xs leading-relaxed text-muted">
                Jumlah boleh sampai tiga desimal. Setiap produk hanya boleh muncul sekali; tambahkan baris
                terpisah untuk produk lain.
            </p>
        </div>
    </x-card>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-button :href="route('sales.index')" variant="ghost" icon="x">Batal</x-button>

        <x-button type="submit" icon="check">
            Simpan penjualan
        </x-button>
    </div>
</form>
