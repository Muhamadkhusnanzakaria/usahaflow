@php
    $invoice = $invoice ?? null;
    $method = $method ?? 'POST';

    // Shared invoice form for create and edit. Existing items (edit mode),
    // validated old input (retry after a validation error), or one blank row
    // (create mode) seed the Alpine item rows.
    $seedRows = collect(old('items'))->values();

    if ($seedRows->isEmpty()) {
        $seedRows = collect($invoice?->items ?? [])->map(fn ($item) => [
            'description' => $item->description,
            'quantity' => (string) $item->quantity,
            'unit_price' => (string) $item->unit_price,
        ])->values();
    }

    if ($seedRows->isEmpty()) {
        $seedRows = collect([['description' => '', 'quantity' => '1', 'unit_price' => '']]);
    }

    $taxRateValue = old('tax_rate');

    if ($taxRateValue === null && $invoice?->tax_rate !== null) {
        $taxRateValue = rtrim(rtrim((string) $invoice->tax_rate, '0'), '.');

        if ($taxRateValue === '') {
            $taxRateValue = '0';
        }
    }
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="space-y-5"
    x-data="{
        rows: @js($seedRows->all()),
        addRow() {
            this.rows.push({ description: '', quantity: '1', unit_price: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        }
    }"
>
    @csrf

    @if (($method ?? 'POST') !== 'POST')
        @method($method ?? 'POST')
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1.5 sm:col-span-2">
            <label for="client_id" class="block text-xs font-semibold text-ink-soft">Klien</label>

            <select
                id="client_id"
                name="client_id"
                required
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ $errors->has('client_id') ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                <option value="">Pilih klien workspace ini…</option>
                @foreach ($clients as $option)
                    <option value="{{ $option->id }}" @selected(old('client_id', $invoice?->client_id) == $option->id)>
                        {{ $option->name }}{{ $option->company_name ? ' — '.$option->company_name : '' }}
                    </option>
                @endforeach
            </select>

            @if ($errors->has('client_id'))
                <p class="text-xs font-medium text-danger">{{ $errors->first('client_id') }}</p>
            @else
                <p class="text-xs leading-relaxed text-muted">Identitas klien dibekukan ke invoice sebagai snapshot tagihan.</p>
            @endif
        </div>

        <x-input
            name="tax_rate"
            label="Tarif pajak (%)"
            icon="percent"
            :value="$taxRateValue"
            :error="$errors->first('tax_rate')"
            inputmode="decimal"
            placeholder="11 atau 11.5"
            hint="Opsional — 0 sampai 100, maksimal dua desimal."
        />

        <x-input
            name="due_date"
            type="date"
            label="Jatuh tempo"
            :value="old('due_date', $invoice?->due_date?->toDateString())"
            :error="$errors->first('due_date')"
            hint="Opsional — tidak boleh mendahului tanggal penerbitan."
        />

        <x-textarea
            name="notes"
            label="Catatan"
            :error="$errors->first('notes')"
            rows="3"
            class="sm:col-span-2"
            placeholder="Instruksi pembayaran, nomor rekening, atau catatan lain untuk klien…"
        >{{ old('notes', $invoice?->notes) }}</x-textarea>
    </div>

    <x-card padding="p-0">
        <div class="flex items-center justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
            <div>
                <h2 class="font-display text-base font-bold text-ink">Item tagihan</h2>
                <p class="mt-1 text-xs text-muted">Subtotal, pajak, dan total dihitung ulang di server — nilai dari sisi klien diabaikan.</p>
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

        <div class="space-y-3 px-5 py-4 sm:px-6">
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-surface-muted/60 p-4 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted" :for="'items-'+index+'-description'">
                            Deskripsi
                        </label>

                        <input
                            type="text"
                            :name="'items['+index+'][description]'"
                            :id="'items-'+index+'-description'"
                            x-model="row.description"
                            required
                            maxlength="190"
                            placeholder="Jasa pengembangan website"
                            class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <div class="sm:col-span-2">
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
                        <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted" :for="'items-'+index+'-unit_price'">
                            Harga satuan
                        </label>

                        <input
                            type="text"
                            inputmode="decimal"
                            :name="'items['+index+'][unit_price]'"
                            :id="'items-'+index+'-unit_price'"
                            x-model="row.unit_price"
                            required
                            placeholder="1500000.00"
                            class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-right text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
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
                Jumlah boleh sampai tiga desimal, harga satuan dua desimal. Minimal satu item.
            </p>
        </div>
    </x-card>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
        <x-button :href="$cancelUrl" variant="ghost" icon="x">Batal</x-button>

        <x-button type="submit" icon="check">
            {{ ($submitLabel ?? 'Simpan invoice') }}
        </x-button>
    </div>
</form>
