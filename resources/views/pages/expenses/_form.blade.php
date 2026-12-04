@php
    $expense = $expense ?? null;
    $method = $method ?? 'POST';
    $selectedCategory = old('category', $expense?->category?->value ?? \App\Enums\ExpenseCategory::Operational->value);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-input
            name="description"
            label="Deskripsi"
            icon="receipt"
            :value="old('description', $expense?->description)"
            :error="$errors->first('description')"
            required
            autofocus
            placeholder="Sewa kantor bulan Desember"
            class="sm:col-span-2"
        />

        <div class="space-y-1.5">
            <label for="category" class="block text-xs font-semibold text-ink-soft">Kategori</label>

            <select
                id="category"
                name="category"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('category')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                @foreach (\App\Enums\ExpenseCategory::cases() as $option)
                    <option value="{{ $option->value }}" @selected($selectedCategory === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('category')))
                <p class="text-xs font-medium text-danger">{{ $errors->first('category') }}</p>
            @else
                <p class="text-xs text-muted">Dipakai untuk mengelompokkan laporan pengeluaran.</p>
            @endif
        </div>

        <x-input
            name="amount"
            label="Jumlah"
            inputmode="decimal"
            :value="old('amount', $expense?->amount)"
            :error="$errors->first('amount')"
            required
            placeholder="1500000.00"
            hint="Angka positif, maksimal 2 desimal."
        />

        <x-input
            name="expense_date"
            type="date"
            label="Tanggal pengeluaran"
            :value="old('expense_date', $expense?->expense_date?->toDateString() ?? now()->toDateString())"
            :error="$errors->first('expense_date')"
            required
            :max="now()->toDateString()"
            hint="Tidak boleh melewati hari ini."
            class="sm:col-span-2"
        />
    </div>

    <x-textarea
        name="notes"
        label="Catatan (opsional)"
        :error="$errors->first('notes')"
        rows="3"
        placeholder="Nomor referensi, nama vendor, atau keterangan lain…"
    >{{ old('notes', $expense?->notes) }}</x-textarea>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button
            :href="$expense ? route('expenses.show', $expense) : route('expenses.index')"
            variant="secondary"
        >
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
