<x-layouts.app :title="'Penjualan '.$sale->sale_number">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <div>
            <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke penjualan
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $sale->sale_number }}</x-badge>
                <x-badge variant="outline" icon="calendar">{{ $sale->sale_date->translatedFormat('d M Y') }}</x-badge>

                @if ($sale->client)
                    <x-badge variant="neutral" icon="users">{{ $sale->client->name }}</x-badge>
                @else
                    <x-badge variant="outline">Tanpa klien</x-badge>
                @endif

                @if ($sale->isVoided())
                    <x-badge variant="danger" dot>Void</x-badge>
                @elseif ($sale->hasInvoice())
                    <x-badge variant="success" dot>Sudah invoice</x-badge>
                @else
                    <x-badge variant="outline">Belum invoice</x-badge>
                @endif
            </div>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="truncate font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                        Penjualan {{ $sale->sale_number }}
                    </h1>

                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        Dicatat oleh {{ $sale->creator?->name ?? 'sistem' }}
                        · {{ $sale->created_at->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($sale->hasInvoice())
                        <x-button :href="route('invoices.show', $sale->invoice)" icon="receipt">
                            Lihat invoice
                        </x-button>
                    @elseif (! $sale->isVoided() && $sale->client_id !== null)
                        @can('invoice', $sale)
                            <form method="POST" action="{{ route('sales.invoice', $sale) }}" onsubmit="return confirm(@js('Buat invoice draf dari penjualan '.$sale->sale_number.'?'))">
                                @csrf

                                <x-button type="submit" icon="receipt">
                                    Buat invoice
                                </x-button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>

        @if ($errors->any())
            <x-alert variant="danger">{{ $errors->first() }}</x-alert>
        @endif

        @if ($sale->isVoided())
            <x-alert variant="danger">
                <p class="font-semibold text-ink">Penjualan ini dibatalkan (void).</p>
                <p class="mt-1">
                    Dibatalkan {{ $sale->voided_at?->translatedFormat('d M Y, H:i') }}
                    oleh {{ $sale->voider?->name ?? 'sistem' }}.
                    @if ($sale->void_reason)
                        Alasan: {{ $sale->void_reason }}.
                    @endif
                    Nomor, item, dan total tetap disimpan untuk jejak audit; stok yang terlacak sudah dikembalikan.
                </p>
            </x-alert>
        @endif

        @if ($sale->client_id === null && ! $sale->hasInvoice() && ! $sale->isVoided())
            <x-alert variant="warning">
                Penjualan ini tidak memiliki klien, sehingga belum bisa diubah menjadi invoice. Catat penjualan
                baru dengan klien jika pelanggan memerlukan tagihan.
            </x-alert>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                label="Subtotal"
                :value="\App\Support\Formatter::rupiah($sale->subtotal)"
                hint="Jumlah seluruh item"
                icon="layers"
                tone="neutral"
            />

            <x-stat-card
                label="Pajak"
                :value="\App\Support\Formatter::rupiah($sale->tax_amount)"
                :hint="\App\Support\Money::trim((string) $sale->tax_rate).'% dari subtotal'"
                icon="percent"
                tone="warning"
            />

            <x-stat-card
                label="Total"
                :value="\App\Support\Formatter::rupiah($sale->total)"
                hint="Nilai penjualan"
                icon="wallet"
                tone="success"
            />

            <x-stat-card
                label="Item"
                :value="$sale->items->count()"
                hint="Baris produk dan jasa"
                icon="box"
                tone="brand"
            />
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <x-card title="Item penjualan" description="Deskripsi, satuan, dan harga dibekukan saat penjualan dicatat." padding="p-0">
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Item penjualan</caption>
                            <thead>
                                <tr class="border-b border-line/80 bg-surface-muted/60 text-[0.6875rem] uppercase tracking-wide text-muted">
                                    <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Item</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold">Jumlah</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold">Harga satuan</th>
                                    <th scope="col" class="px-5 py-2.5 text-right font-semibold sm:px-6">Total</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-line/80">
                                @foreach ($sale->items as $item)
                                    <tr>
                                        <td class="px-5 py-3 sm:px-6">
                                            <p class="text-sm font-semibold text-ink">{{ $item->description }}</p>

                                            @if ($item->product)
                                                <a href="{{ route('products.show', $item->product) }}" class="mt-0.5 inline-flex items-center gap-1 text-[0.6875rem] font-medium text-brand transition hover:underline">
                                                    <x-icon name="box" class="size-3" />
                                                    Lihat produk
                                                </a>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right text-sm text-ink-soft">
                                            {{ \App\Support\Money::trim((string) $item->quantity) }} {{ $item->unit }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right text-sm text-ink-soft">
                                            {{ \App\Support\Formatter::rupiah($item->unit_price) }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-semibold text-ink sm:px-6">
                                            {{ \App\Support\Formatter::rupiah($item->line_total) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                            <tfoot class="border-t border-line/80 bg-surface-muted/40">
                                <tr>
                                    <th scope="row" colspan="3" class="px-5 py-2.5 text-right text-xs font-semibold text-muted sm:px-6">Subtotal</th>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-right text-sm font-medium text-ink sm:px-6">{{ \App\Support\Formatter::rupiah($sale->subtotal) }}</td>
                                </tr>
                                <tr>
                                    <th scope="row" colspan="3" class="px-5 py-2 text-right text-xs font-semibold text-muted sm:px-6">
                                        Pajak ({{ \App\Support\Money::trim((string) $sale->tax_rate) }}%)
                                    </th>
                                    <td class="whitespace-nowrap px-5 py-2 text-right text-sm font-medium text-ink sm:px-6">{{ \App\Support\Formatter::rupiah($sale->tax_amount) }}</td>
                                </tr>
                                <tr>
                                    <th scope="row" colspan="3" class="px-5 py-3 text-right text-sm font-bold text-ink sm:px-6">Total</th>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-display text-base font-extrabold text-ink sm:px-6">{{ \App\Support\Formatter::rupiah($sale->total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-card>

                <x-card padding="p-0">
                    <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                        <h2 class="font-display text-base font-bold text-ink">Jejak audit</h2>
                        <p class="mt-1 text-xs text-muted">Riwayat aksi pada penjualan ini, hanya ditambah, tidak pernah diubah.</p>
                    </div>

                    @if ($audits->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada aktivitas tercatat.</p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($audits as $audit)
                                <li class="flex items-start justify-between gap-3 px-5 py-3 sm:px-6">
                                    <div>
                                        <p class="text-xs font-semibold text-ink">
                                            @if ($audit->action === 'sale.created') Penjualan dicatat
                                            @elseif ($audit->action === 'sale.invoiced') Invoice dibuat dari penjualan
                                            @elseif ($audit->action === 'sale.voided') Penjualan dibatalkan
                                            @else {{ $audit->action }}
                                            @endif
                                        </p>

                                        <p class="mt-0.5 text-[0.6875rem] text-muted">
                                            oleh {{ $audit->user?->name ?? 'sistem' }}
                                            @php
                                                $detail = $audit->properties ?? [];
                                            @endphp
                                            @if (isset($detail['total'])) · Total {{ \App\Support\Formatter::rupiah($detail['total']) }} @endif
                                            @if (isset($detail['invoice_number'])) · {{ $detail['invoice_number'] }} @endif
                                            @if (isset($detail['reason'])) · {{ $detail['reason'] }} @endif
                                        </p>
                                    </div>

                                    <span class="shrink-0 text-[0.6875rem] text-muted">{{ $audit->created_at->translatedFormat('d M Y, H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>

            <div class="space-y-5">
                <x-card title="Klien" description="Klien yang terkait dengan penjualan ini.">
                    @if ($sale->client)
                        <p class="text-sm font-semibold text-ink">{{ $sale->client->name }}</p>

                        @if ($sale->client->company_name)
                            <p class="mt-0.5 text-xs text-muted">{{ $sale->client->company_name }}</p>
                        @endif

                        <dl class="mt-4 space-y-2 text-xs">
                            @if ($sale->client->email)
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-muted">Email</dt>
                                    <dd class="text-right font-medium text-ink">{{ $sale->client->email }}</dd>
                                </div>
                            @endif

                            @if ($sale->client->phone)
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-muted">Telepon</dt>
                                    <dd class="text-right font-medium text-ink">{{ $sale->client->phone }}</dd>
                                </div>
                            @endif
                        </dl>

                        <x-button :href="route('clients.show', $sale->client)" variant="secondary" size="sm" icon="chevron-right" class="mt-4">
                            Buka klien
                        </x-button>
                    @else
                        <p class="text-sm text-muted">Penjualan ini tidak terkait klien.</p>
                    @endif
                </x-card>

                <x-card title="Catatan" description="Catatan internal penjualan.">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $sale->notes ?: 'Tidak ada catatan.' }}</p>
                </x-card>

                <x-card title="Invoice" description="Invoice draf yang dibuat dari penjualan ini.">
                    @if ($sale->isVoided())
                        <p class="text-xs leading-relaxed text-muted">
                            Penjualan ini sudah dibatalkan, sehingga tidak dapat dibuatkan invoice.
                        </p>
                    @elseif ($sale->hasInvoice() && $sale->invoice)
                        <p class="text-sm font-semibold text-ink">{{ $sale->invoice->invoice_number }}</p>
                        <p class="mt-0.5 text-xs text-muted">
                            Total {{ \App\Support\Formatter::rupiah($sale->invoice->total) }}
                            · {{ $sale->invoice->status->label() }}
                        </p>

                        <x-button :href="route('invoices.show', $sale->invoice)" variant="secondary" size="sm" icon="chevron-right" class="mt-4">
                            Buka invoice
                        </x-button>
                    @elseif ($sale->client_id === null)
                        <p class="text-xs leading-relaxed text-muted">
                            Tambahkan klien pada penjualan baru untuk dapat membuat invoice.
                        </p>
                    @else
                        @can('invoice', $sale)
                            <p class="text-xs leading-relaxed text-muted">
                                Buat invoice draf dari item penjualan ini. Invoice dapat diperiksa dan diterbitkan
                                dari halaman invoice.
                            </p>

                            <form method="POST" action="{{ route('sales.invoice', $sale) }}" class="mt-4" onsubmit="return confirm(@js('Buat invoice draf dari penjualan '.$sale->sale_number.'?'))">
                                @csrf

                                <x-button type="submit" icon="receipt" class="w-full">
                                    Buat invoice draf
                                </x-button>
                            </form>
                        @else
                            <p class="text-xs leading-relaxed text-muted">
                                Hanya pemilik atau admin yang dapat membuat invoice dari penjualan ini.
                            </p>
                        @endcan
                    @endif
                </x-card>

                @can('void', $sale)
                    <x-card title="Batalkan penjualan" description="Void hanya tersedia untuk penjualan tanpa invoice dan tanpa retur.">
                        <p class="text-xs leading-relaxed text-muted">
                            Stok produk yang dilacak akan dikembalikan lewat ledger. Nomor, item, dan total penjualan
                            tetap disimpan sebagai dokumen audit dan tidak dapat diubah.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('sales.void', $sale) }}"
                            class="mt-4 space-y-3"
                            onsubmit="return confirm(@js('Batalkan penjualan '.$sale->sale_number.'? Stok yang terlacak akan dikembalikan.'))"
                        >
                            @csrf

                            <x-input
                                name="reason"
                                label="Alasan void"
                                :error="$errors->first('reason')"
                                required
                                maxlength="190"
                                placeholder="Contoh: salah input produk"
                            />

                            <x-button type="submit" variant="danger" icon="x" class="w-full">
                                Void penjualan
                            </x-button>
                        </form>
                    </x-card>
                @endcan
            </div>
        </div>

        <x-card padding="p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-display text-base font-bold text-ink">Retur</h2>
                    <p class="mt-1 text-xs text-muted">
                        Dokumen retur parsial. Stok produk yang dilacak bertambah kembali; refund dicatat manual.
                    </p>
                </div>

                @if ($sale->items->isNotEmpty() && ! $sale->isVoided())
                    <x-button :href="route('sales.returns.create', $sale)" variant="secondary" size="sm" icon="refresh">
                        Catat retur
                    </x-button>
                @endif
            </div>

            @if ($sale->returns->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada retur untuk penjualan ini.</p>
            @else
                <ul class="divide-y divide-line/80">
                    @foreach ($sale->returns as $saleReturn)
                        <li>
                            <a href="{{ route('sales.returns.show', [$sale, $saleReturn]) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 transition hover:bg-surface-muted sm:px-6">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-ink">{{ $saleReturn->return_number }}</p>
                                        <x-badge variant="warning">{{ $saleReturn->return_date->translatedFormat('d M Y') }}</x-badge>
                                    </div>

                                    <p class="mt-0.5 text-[0.6875rem] text-muted">
                                        {{ $saleReturn->reason ?: 'Tanpa alasan' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-4">
                                    <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($saleReturn->total) }}</p>
                                    <x-icon name="chevron-right" class="size-4 text-muted" />
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
