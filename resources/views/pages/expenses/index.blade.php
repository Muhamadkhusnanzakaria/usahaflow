<x-layouts.app :title="'Pengeluaran'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Pengeluaran
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Catat biaya operasional, pemasaran, gaji, dan pengeluaran lain. Data ini menjadi dasar
                    laporan laba setelah dikurangi pendapatan invoice yang sudah lunas.
                </p>
            </div>

            <x-button :href="route('expenses.create')" icon="plus" class="shrink-0">
                Catat pengeluaran
            </x-button>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                label="Total pengeluaran"
                :value="\App\Support\Formatter::rupiah($counts['total_amount'])"
                hint="Seluruh pengeluaran tercatat"
                icon="wallet"
                tone="neutral"
            />

            <x-stat-card
                label="Bulan ini"
                :value="\App\Support\Formatter::rupiah($counts['month_amount'])"
                hint="Nilai pengeluaran bulan berjalan"
                icon="chart"
                tone="brand"
            />

            <x-stat-card
                label="Transaksi bulan ini"
                :value="$counts['month_count']"
                hint="Jumlah catatan bulan berjalan"
                icon="receipt"
                tone="warning"
            />

            <x-stat-card
                label="Total transaksi"
                :value="$counts['total_count']"
                hint="Seluruh catatan pengeluaran"
                icon="layers"
                tone="success"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari deskripsi atau catatan..."
                            aria-label="Cari pengeluaran"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="category"
                        aria-label="Filter kategori"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua kategori</option>
                        @foreach (\App\Enums\ExpenseCategory::cases() as $option)
                            <option value="{{ $option->value }}" @selected($category === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

                    <input
                        type="month"
                        name="month"
                        value="{{ $month?->format('Y-m') }}"
                        aria-label="Filter bulan"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($search !== '' || $category !== null || $month !== null)
                        <x-button :href="route('expenses.index')" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $expenses->total() }} catatan</x-badge>
                </div>
            </div>

            @if ($expenses->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="wallet" class="size-6" />
                    </span>

                    @if ($search !== '' || $category !== null || $month !== null)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada pengeluaran yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Coba kata kunci, kategori, atau bulan lain untuk melihat seluruh catatan.
                        </p>

                        <x-button :href="route('expenses.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset filter
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada pengeluaran</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Catat biaya operasional pertama agar laporan laba mulai mencerminkan pengeluaran
                            usaha.
                        </p>

                        <x-button :href="route('expenses.create')" class="mt-5" icon="plus">
                            Catat pengeluaran pertama
                        </x-button>
                    @endif
                </div>
            @else
                <div class="divide-y divide-line/80">
                    @foreach ($expenses as $expense)
                        <a
                            href="{{ route('expenses.show', $expense) }}"
                            class="flex flex-col gap-3 px-5 py-4 transition hover:bg-surface-muted sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $expense->description }}</p>
                                    <x-badge :variant="$expense->category->tone()">{{ $expense->category->label() }}</x-badge>
                                </div>

                                <p class="mt-0.5 text-[0.6875rem] text-muted">
                                    {{ \App\Support\Formatter::date($expense->expense_date?->toDateString()) }}
                                    · dicatat {{ $expense->creator?->name ?? 'sistem' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 sm:justify-end">
                                <div class="text-right">
                                    <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($expense->amount) }}</p>
                                    <p class="text-[0.6875rem] text-muted">Jumlah</p>
                                </div>

                                <x-icon name="chevron-right" class="size-4 text-muted" />
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($expenses->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $expenses->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
