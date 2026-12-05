@php
    $oldSelections = collect(old('items', []))
        ->filter(fn ($row): bool => is_array($row) && isset($row['sale_item_id']))
        ->mapWithKeys(fn (array $row): array => [(string) $row['sale_item_id'] => (string) ($row['quantity'] ?? '')])
        ->all();

    $rows = $items
        ->map(fn (array $item): array => array_merge($item, [
            'checked' => array_key_exists((string) $item['id'], $oldSelections),
            'selectedQuantity' => $oldSelections[(string) $item['id']] ?? '1',
        ]))
        ->values()
        ->all();
@endphp

<x-layouts.app :title="'Retur '.$sale->sale_number">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <div>
            <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke penjualan
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $sale->sale_number }}</x-badge>
                <x-badge variant="outline" icon="calendar">{{ $sale->sale_date->translatedFormat('d M Y') }}</x-badge>
                @if ($sale->client)
                    <x-badge variant="neutral" icon="users">{{ $sale->client->name }}</x-badge>
                @endif
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Catat retur
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-muted">
                Pilih item dan jumlah yang dikembalikan. Stok produk yang dilacak akan bertambah kembali,
                dan nilai retur dicatat sebagai dokumen terpisah. Pengembalian dana dilakukan manual dan
                tidak mengubah penjualan asal.
            </p>
        </div>

        @if ($errors->any())
            <x-alert variant="danger">{{ $errors->first() }}</x-alert>
        @endif

        @if ($items->isEmpty())
            <x-alert variant="info">
                Semua item pada penjualan ini sudah diretur penuh. Tidak ada sisa yang dapat dikembalikan.
            </x-alert>

            <x-button :href="route('sales.show', $sale)" variant="secondary">
                Kembali ke penjualan
            </x-button>
        @else
        <form
            method="POST"
            action="{{ route('sales.returns.store', $sale) }}"
            class="space-y-5"
            x-data="{ rows: @js($rows) }"
        >
            @csrf

            <x-card title="Detail retur" description="Tanggal, alasan, dan catatan retur.">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-input
                        name="return_date"
                        type="date"
                        label="Tanggal retur"
                        :value="old('return_date', now()->toDateString())"
                        :error="$errors->first('return_date')"
                        required
                        :max="now()->toDateString()"
                        hint="Tidak boleh melewati hari ini."
                    />

                    <x-input
                        name="reason"
                        label="Alasan (opsional)"
                        :value="old('reason')"
                        :error="$errors->first('reason')"
                        placeholder="Barang rusak, salah kirim, …"
                    />

                    <x-textarea
                        name="notes"
                        label="Catatan (opsional)"
                        :error="$errors->first('notes')"
                        rows="3"
                        placeholder="Kondisi barang, nomor referensi, atau kesepakatan dengan klien…"
                        class="sm:col-span-2"
                    >{{ old('notes') }}</x-textarea>
                </div>
            </x-card>

            <x-card padding="p-0">
                <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                    <h2 class="font-display text-base font-bold text-ink">Item yang dikembalikan</h2>
                    <p class="mt-1 text-xs text-muted">
                        Centang item, lalu isi jumlah. Jumlah tidak boleh melebihi sisa yang belum diretur.
                    </p>
                </div>

                @if ($errors->has('items.*'))
                    <div class="mx-5 mt-4 rounded-xl border border-danger/40 bg-danger-soft/40 px-4 py-3 text-xs font-medium text-danger sm:mx-6">
                        {{ $errors->first('items.*') }}
                    </div>
                @endif

                <div class="divide-y divide-line/80">
                    @foreach ($items as $index => $item)
                        <div class="grid grid-cols-1 gap-3 px-5 py-4 sm:grid-cols-12 sm:items-center sm:px-6">
                            <div class="sm:col-span-6">
                                <label class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        x-model="rows[{{ $index }}].checked"
                                        class="mt-0.5 size-4 rounded border-line text-brand focus:ring-ring/40"
                                    >

                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-ink">{{ $item['description'] }}</span>
                                        <span class="mt-0.5 block text-[0.6875rem] text-muted">
                                            {{ $item['quantity'] }} {{ $item['unit'] }} terjual
                                            · {{ $item['returned'] }} sudah diretur
                                            · sisa {{ $item['remaining'] }} {{ $item['unit'] }}
                                        </span>
                                    </span>
                                </label>
                            </div>

                            <div class="sm:col-span-3">
                                <p class="text-[0.6875rem] text-muted">Harga satuan</p>
                                <p class="text-sm font-semibold text-ink">{{ $item['unit_price'] }}</p>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="return-quantity-{{ $item['id'] }}" class="mb-1 block text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                    Jumlah retur
                                </label>

                                <template x-if="rows[{{ $index }}].checked">
                                    <div>
                                        <input
                                            type="hidden"
                                            x-bind:name="'items[{{ $index }}][sale_item_id]'"
                                            value="{{ $item['id'] }}"
                                        >

                                        <input
                                            type="text"
                                            inputmode="decimal"
                                            x-bind:name="'items[{{ $index }}][quantity]'"
                                            x-model="rows[{{ $index }}].selectedQuantity"
                                            required
                                            placeholder="1"
                                            class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-right text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                        >
                                    </div>
                                </template>

                                <template x-if="! rows[{{ $index }}].checked">
                                    <p class="text-xs text-muted">Tidak dikembalikan</p>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <x-button :href="route('sales.show', $sale)" variant="secondary">
                    Batal
                </x-button>

                <x-button type="submit" icon="check">
                    Simpan retur
                </x-button>
            </div>
        </form>
        @endif
    </div>
</x-layouts.app>
