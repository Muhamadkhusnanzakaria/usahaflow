<x-layouts.app :title="'Invoice'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Invoice</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Tagihan klien dengan nomor unik per workspace, item terperinci, perhitungan desimal yang
                    presisi, dan pembayaran manual. Nomor invoice dibuat otomatis dan tidak bisa diubah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('import', \App\Models\Invoice::class)
                    <x-button :href="route('invoices.import.create')" variant="secondary" icon="archive" class="shrink-0">
                        Impor
                    </x-button>
                @endcan

                @can('create', \App\Models\Invoice::class)
                    <x-button :href="route('invoices.create')" icon="plus" class="shrink-0">
                        Tambah invoice
                    </x-button>
                @endcan
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Belum dibayar"
                :value="'Rp '.\App\Support\Formatter::money($outstanding)"
                hint="Total sisa tagihan invoice aktif"
                icon="wallet"
                tone="warning"
            />

            <x-stat-card
                label="Lunas"
                :value="$counts['paid']"
                hint="Invoice diterbitkan dan terbayar penuh"
                icon="check-circle"
                tone="success"
            />

            <x-stat-card
                label="Total invoice"
                :value="$counts['all']"
                :hint="$counts['draft'].' masih dalam draf'"
                icon="receipt"
                tone="neutral"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('invoices.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nomor invoice atau nama klien..."
                            aria-label="Cari invoice"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="status"
                        aria-label="Filter status invoice"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\InvoiceStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

                    <select
                        name="client_id"
                        aria-label="Filter klien"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua klien</option>
                        @foreach ($clients as $option)
                            <option value="{{ $option->id }}" @selected($clientId === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($search !== '' || $status !== null || $clientId !== null)
                        <x-button :href="route('invoices.index')" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $invoices->total() }} invoice</x-badge>
                </div>
            </div>

            @if ($invoices->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="receipt" class="size-6" />
                    </span>

                    @if ($search !== '' || $status !== null || $clientId !== null)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada invoice yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tidak ada invoice yang cocok dengan pencarian atau filter saat ini. Coba kata kunci lain
                            atau reset filter.
                        </p>

                        <x-button :href="route('invoices.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset pencarian
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada invoice</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Buat invoice pertama untuk workspace ini sebagai draf, lalu terbitkan setelah data
                            dirasa sudah benar.
                        </p>

                        @can('create', \App\Models\Invoice::class)
                            <x-button :href="route('invoices.create')" class="mt-5" icon="plus">
                                Tambah invoice pertama
                            </x-button>
                        @endcan
                    @endif
                </div>
            @else
                <div class="divide-y divide-line/80">
                    @foreach ($invoices as $invoice)
                        <a
                            href="{{ route('invoices.show', $invoice) }}"
                            class="flex flex-col gap-2 px-5 py-4 transition hover:bg-surface-muted sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">
                                    {{ $invoice->invoice_number }}
                                    <span class="font-normal text-muted">· {{ $invoice->client_name }}</span>
                                </p>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    Jatuh tempo {{ \App\Support\Formatter::date($invoice->due_date?->toDateString()) }}
                                    @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft && $invoice->due_date?->lt(today()))
                                        · <span class="font-semibold text-danger">telah jatuh tempo</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                                <div class="text-right">
                                    <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->total) }}</p>

                                    @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft)
                                        <p class="text-[0.6875rem] text-muted">
                                            Sisa {{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}
                                        </p>
                                    @endif
                                </div>

                                <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($invoices->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $invoices->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
