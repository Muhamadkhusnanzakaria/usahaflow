<x-layouts.app :title="'Pengeluaran '.$expense->description">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <div>
            <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke pengeluaran
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge :variant="$expense->category->tone()">{{ $expense->category->label() }}</x-badge>
                <x-badge variant="outline" icon="calendar">{{ \App\Support\Formatter::date($expense->expense_date?->toDateString()) }}</x-badge>
            </div>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="truncate font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                        {{ $expense->description }}
                    </h1>

                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        Dicatat oleh {{ $expense->creator?->name ?? 'sistem' }}
                        · {{ $expense->created_at->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @can('update', $expense)
                        <x-button :href="route('expenses.edit', $expense)" variant="secondary" icon="pencil">
                            Edit
                        </x-button>
                    @endcan

                    @can('delete', $expense)
                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm(@js('Hapus pengeluaran ini? Data tetap tersimpan sebagai arsip.'))">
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

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Jumlah"
                :value="\App\Support\Formatter::rupiah($expense->amount)"
                hint="Nilai pengeluaran"
                icon="wallet"
                tone="danger"
            />

            <x-stat-card
                label="Kategori"
                :value="$expense->category->label()"
                hint="Kelompok laporan"
                icon="layers"
                tone="brand"
            />

            <x-stat-card
                label="Tanggal"
                :value="\App\Support\Formatter::date($expense->expense_date?->toDateString())"
                hint="Tanggal transaksi"
                icon="calendar"
                tone="neutral"
            />
        </div>

        <x-card title="Catatan" description="Keterangan tambahan untuk pengeluaran ini.">
            <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $expense->notes ?: 'Tidak ada catatan.' }}</p>
        </x-card>

        <x-card padding="p-0">
            <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                <h2 class="font-display text-base font-bold text-ink">Jejak audit</h2>
                <p class="mt-1 text-xs text-muted">Riwayat aksi pada pengeluaran ini, hanya ditambah, tidak pernah diubah.</p>
            </div>

            @if ($audits->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada aktivitas tercatat.</p>
            @else
                <ul class="divide-y divide-line/80">
                    @foreach ($audits as $audit)
                        <li class="flex items-start justify-between gap-3 px-5 py-3 sm:px-6">
                            <div>
                                <p class="text-xs font-semibold text-ink">
                                    @if ($audit->action === 'expense.created') Pengeluaran dicatat
                                    @elseif ($audit->action === 'expense.updated') Pengeluaran diperbarui
                                    @elseif ($audit->action === 'expense.deleted') Pengeluaran dihapus
                                    @else {{ $audit->action }}
                                    @endif
                                </p>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    oleh {{ $audit->user?->name ?? 'sistem' }}
                                    @php
                                        $detail = $audit->properties ?? [];
                                    @endphp
                                    @if (isset($detail['amount'])) · {{ \App\Support\Formatter::rupiah($detail['amount']) }} @endif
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
