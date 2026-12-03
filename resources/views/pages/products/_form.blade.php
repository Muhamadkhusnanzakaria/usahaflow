@php
    $product = $product ?? null;
    $method = $method ?? 'POST';
    $selectedType = old('type', $product?->type?->value ?? \App\Enums\ProductType::Product->value);
    $tracksStock = (bool) old('track_stock', $product?->track_stock ?? true);
    $isActive = (bool) old('is_active', $product?->is_active ?? true);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" x-data="{ type: '{{ $selectedType }}' }">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-input
            name="name"
            label="Nama produk atau jasa"
            icon="box"
            :value="old('name', $product?->name)"
            :error="$errors->first('name')"
            required
            autofocus
            placeholder="Kaos polos katun"
            class="sm:col-span-2"
        />

        <x-input
            name="sku"
            label="SKU (opsional)"
            :value="old('sku', $product?->sku)"
            :error="$errors->first('sku')"
            hint="Harus unik di workspace ini."
            placeholder="KAOS-001"
        />

        <div class="space-y-1.5">
            <label for="type" class="block text-xs font-semibold text-ink-soft">Tipe</label>

            <select
                id="type"
                name="type"
                x-model="type"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('type')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                @foreach (\App\Enums\ProductType::cases() as $option)
                    <option value="{{ $option->value }}" @selected($selectedType === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('type')))
                <p id="type-error" class="text-xs font-medium text-danger">{{ $errors->first('type') }}</p>
            @else
                <p id="type-hint" class="text-xs text-muted">Produk fisik memakai stok; jasa tidak.</p>
            @endif
        </div>

        <x-input
            name="unit"
            label="Satuan"
            :value="old('unit', $product?->unit ?? 'pcs')"
            :error="$errors->first('unit')"
            required
            placeholder="pcs, jam, paket"
            hint="Dipakai saat menampilkan jumlah stok dan item penjualan."
        />

        <x-input
            name="price"
            label="Harga jual"
            inputmode="decimal"
            :value="old('price', $product?->price)"
            :error="$errors->first('price')"
            required
            placeholder="150000.00"
            hint="Angka positif, maksimal 2 desimal."
        />

        <x-input
            name="cost_price"
            label="Harga modal (opsional)"
            inputmode="decimal"
            :value="old('cost_price', $product?->cost_price)"
            :error="$errors->first('cost_price')"
            placeholder="100000.00"
            hint="Dipakai untuk menghitung nilai stok dan margin."
        />
    </div>

    <x-textarea
        name="description"
        label="Deskripsi"
        :error="$errors->first('description')"
        hint="Opsional — spesifikasi, bahan, atau cakupan jasa."
        placeholder="Jelaskan produk atau jasa ini..."
    >{{ old('description', $product?->description) }}</x-textarea>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div x-show="type === 'product'" x-cloak class="rounded-xl border border-line bg-surface-muted/40 px-4 py-3">
            <input type="hidden" name="track_stock" value="0">

            <label class="flex items-start gap-3">
                <input
                    type="checkbox"
                    name="track_stock"
                    value="1"
                    @checked($tracksStock)
                    x-bind:disabled="type === 'service'"
                    class="mt-0.5 size-4 rounded border-line text-brand focus:ring-ring/40"
                >

                <span>
                    <span class="block text-xs font-semibold text-ink">Lacak stok</span>
                    <span class="mt-0.5 block text-[0.6875rem] leading-relaxed text-muted">
                        Setiap stok masuk, keluar, dan koreksi akan dicatat di riwayat.
                    </span>
                </span>
            </label>
        </div>

        <div class="rounded-xl border border-line bg-surface-muted/40 px-4 py-3">
            <input type="hidden" name="is_active" value="0">

            <label class="flex items-start gap-3">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked($isActive)
                    class="mt-0.5 size-4 rounded border-line text-brand focus:ring-ring/40"
                >

                <span>
                    <span class="block text-xs font-semibold text-ink">Aktif</span>
                    <span class="mt-0.5 block text-[0.6875rem] leading-relaxed text-muted">
                        Item nonaktif tetap tersimpan untuk riwayat tetapi tidak dipakai untuk transaksi baru.
                    </span>
                </span>
            </label>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button
            :href="$product ? route('products.show', $product) : route('products.index')"
            variant="secondary"
        >
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
