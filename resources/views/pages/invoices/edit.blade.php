<x-layouts.app :title="'Edit invoice '.$invoice->invoice_number">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <a href="{{ route('invoices.show', $invoice) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted transition hover:text-brand">
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 4.5-7.5 7.5L15 19.5"/></svg>
            Kembali ke {{ $invoice->invoice_number }}
        </a>

        <section>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                <x-badge variant="outline" icon="receipt">{{ $invoice->invoice_number }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Edit invoice</h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Hanya invoice berstatus draf yang dapat diubah. Nomor invoice tidak ikut diubah;
                item yang ada diganti dengan daftar di bawah dan total dihitung ulang.
            </p>
        </section>

        <x-card>
            @include('pages.invoices._form', [
                'action' => route('invoices.update', $invoice),
                'method' => 'PUT',
                'invoice' => $invoice,
                'submitLabel' => 'Simpan perubahan',
                'cancelUrl' => route('invoices.show', $invoice),
            ])
        </x-card>
    </div>
</x-layouts.app>
