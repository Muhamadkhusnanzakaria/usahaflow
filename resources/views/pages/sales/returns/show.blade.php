<x-layouts.app :title="'Retur '.$saleReturn->return_number">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <div>
            <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke penjualan
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="warning" dot>{{ $saleReturn->return_number }}</x-badge>
                <x-badge variant="outline" icon="calendar">{{ $saleReturn->return_date->translatedFormat('d M Y') }}</x-badge>
                <x-badge variant="neutral" icon="receipt">{{ $sale->sale_number }}</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Retur {{ $saleReturn->return_number }}
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-muted">
                Dicatat oleh {{ $saleReturn->creator?->name ?? 'sistem' }}
                · {{ $saleReturn->created_at->translatedFormat('d M Y, H:i') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Nilai retur"
                :value="\App\Support\Formatter::rupiah($saleReturn->total)"
                hint="Nilai item yang dikembalikan"
                icon="wallet"
                tone="warning"
            />

            <x-stat-card
                label="Item"
                :value="$saleReturn->items->count()"
                hint="Baris yang diretur"
                icon="box"
                tone="brand"
            />

            <x-stat-card
                label="Penjualan asal"
                :value="$sale->sale_number"
                hint="Dokumen tidak diubah"
                icon="receipt"
                tone="neutral"
            />
        </div>

        <x-alert variant="info">
            Refund tidak diproses otomatis. Jika dana dikembalikan ke klien, catat sebagai pengeluaran
            agar laporan kas tetap akurat.
        </x-alert>

        <x-card title="Item retur" description="Deskripsi, satuan, dan harga disalin dari penjualan asal." padding="p-0">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Item retur</caption>
                    <thead>
                        <tr class="border-b border-line/80 bg-surface-muted/60 text-[0.6875rem] uppercase tracking-wide text-muted">
                            <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Item</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold">Jumlah</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-semibold">Harga satuan</th>
                            <th scope="col" class="px-5 py-2.5 text-right font-semibold sm:px-6">Total</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-line/80">
                        @foreach ($saleReturn->items as $item)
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
                            <th scope="row" colspan="3" class="px-5 py-3 text-right text-sm font-bold text-ink sm:px-6">Total retur</th>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-display text-base font-extrabold text-ink sm:px-6">
                                {{ \App\Support\Formatter::rupiah($saleReturn->total) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card title="Alasan" description="Alasan retur yang dicatat.">
                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $saleReturn->reason ?: 'Tidak ada alasan.' }}</p>
            </x-card>

            <x-card title="Catatan" description="Catatan internal retur.">
                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $saleReturn->notes ?: 'Tidak ada catatan.' }}</p>
            </x-card>
        </div>

        <x-card padding="p-0">
            <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                <h2 class="font-display text-base font-bold text-ink">Jejak audit</h2>
                <p class="mt-1 text-xs text-muted">Riwayat aksi pada retur ini, hanya ditambah, tidak pernah diubah.</p>
            </div>

            @if ($audits->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada aktivitas tercatat.</p>
            @else
                <ul class="divide-y divide-line/80">
                    @foreach ($audits as $audit)
                        <li class="flex items-start justify-between gap-3 px-5 py-3 sm:px-6">
                            <div>
                                <p class="text-xs font-semibold text-ink">
                                    @if ($audit->action === 'sale_return.created') Retur dicatat
                                    @else {{ $audit->action }}
                                    @endif
                                </p>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    oleh {{ $audit->user?->name ?? 'sistem' }}
                                    @php
                                        $detail = $audit->properties ?? [];
                                    @endphp
                                    @if (isset($detail['total'])) · Total {{ \App\Support\Formatter::rupiah($detail['total']) }} @endif
                                    @if (isset($detail['items_count'])) · {{ $detail['items_count'] }} item @endif
                                </p>
                            </div>

                            <span class="shrink-0 text-[0.6875rem] text-muted">{{ $audit->created_at->translatedFormat('d M Y, H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
