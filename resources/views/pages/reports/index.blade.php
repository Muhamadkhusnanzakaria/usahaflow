<x-layouts.app :title="'Laporan'">
    @php
        $revenueTotal = $revenueByMonth->sum(fn (array $month): float => (float) $month['total']);
        $peakRevenue = max(1, (float) $revenueByMonth->max(fn (array $month): float => (float) $month['total']));
        $projectTotal = collect($projectBreakdown)->sum(fn (array $row): int => $row['count']);
        $invoiceTotal = collect($invoiceBreakdown)->sum(fn (array $row): int => $row['count']);
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Laporan langsung</x-badge>
                    <x-badge variant="outline" icon="building">{{ $workspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Laporan</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Ringkasan pendapatan, piutang, dan kondisi operasional workspace ini. Semua angka dihitung
                    langsung dari database workspace aktif — tanpa data contoh atau statistik hardcoded.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($role?->canExportReports())
                    <x-button
                        :href="route('reports.export.csv', $period->query())"
                        variant="secondary"
                        size="sm"
                        icon="clipboard"
                    >
                        Unduh CSV
                    </x-button>

                    <x-button
                        :href="route('reports.export.pdf', $period->query())"
                        variant="secondary"
                        size="sm"
                        icon="chart"
                    >
                        Unduh PDF
                    </x-button>
                @endif

                <x-button :href="route('dashboard')" variant="secondary" icon="dashboard">
                    Dashboard
                </x-button>

                <x-button :href="route('invoices.index')" variant="ghost" icon="receipt">
                    Invoice
                </x-button>
            </div>
        </section>

        <x-period-filter :period="$period" :action="route('reports.index')" />

        {{-- Period figures --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan laporan">
            <x-stat-card
                label="Pendapatan"
                :value="\App\Support\Formatter::rupiah($revenueAmount)"
                :hint="'Pembayaran sah · '.$period->label()"
                icon="wallet"
                tone="success"
            />

            <x-stat-card
                label="Pembayaran"
                :value="$paymentsCount"
                hint="Transaksi pada periode terpilih"
                icon="check-circle"
                tone="brand"
            />

            <x-stat-card
                label="Piutang"
                :value="\App\Support\Formatter::rupiah($outstandingAmount)"
                :hint="$unpaidInvoicesCount.' invoice belum lunas'"
                icon="receipt"
                tone="warning"
            />

            <x-stat-card
                label="Jatuh tempo"
                :value="$overdueInvoicesCount"
                :hint="\App\Support\Formatter::rupiah($overdueAmount).' melewati tenggat'"
                icon="clock"
                :tone="$overdueInvoicesCount > 0 ? 'warning' : 'success'"
            />
        </section>

        {{-- Profitability (cash basis) --}}
        <section class="space-y-3" aria-label="Laba dan margin">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Laba &amp; margin</h2>
                    <p class="mt-1 max-w-2xl text-xs leading-relaxed text-muted">
                        Pendapatan dihitung dari invoice lunas (basis kas) pada tanggal pembayaran terakhir,
                        dikurangi retur pada invoice lunas, pengeluaran, dan harga pokok penjualan yang tertaut
                        ke invoice tersebut.
                    </p>
                </div>

                <x-badge variant="outline" icon="calendar">{{ $period->rangeLabel() }}</x-badge>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <x-stat-card
                    label="Pendapatan bersih"
                    :value="\App\Support\Formatter::rupiah($profit['revenue'])"
                    :hint="'Lunas '.\App\Support\Formatter::rupiah($profit['paid_revenue']).' − retur '.\App\Support\Formatter::rupiah($profit['returns'])"
                    icon="wallet"
                    tone="success"
                />

                <x-stat-card
                    label="Retur"
                    :value="\App\Support\Formatter::rupiah($profit['returns'])"
                    :hint="$profit['returns_count'].' retur pada invoice lunas'"
                    icon="refresh"
                    tone="warning"
                />

                <x-stat-card
                    label="Pengeluaran"
                    :value="\App\Support\Formatter::rupiah($profit['expenses'])"
                    hint="Biaya operasional periode"
                    icon="receipt"
                    tone="warning"
                />

                <x-stat-card
                    label="Laba bersih"
                    :value="\App\Support\Formatter::rupiah($profit['net_profit'])"
                    hint="Pendapatan bersih − pengeluaran"
                    icon="chart"
                    :tone="\App\Support\Money::isNegative($profit['net_profit']) ? 'warning' : 'brand'"
                />

                <x-stat-card
                    label="Margin kotor"
                    :value="$profit['gross_margin'].'%'"
                    :hint="'HPP neto '.\App\Support\Formatter::rupiah($profit['cogs'])"
                    icon="percent"
                    tone="neutral"
                />
            </div>

            @if ($profit['missing_cost_items'] > 0)
                <p class="rounded-xl border border-warning/30 bg-warning-soft px-4 py-3 text-xs leading-relaxed text-ink-soft">
                    {{ $profit['missing_cost_items'] }} item penjualan tertaut invoice lunas belum memiliki
                    snapshot harga modal. HPP dihitung Rp 0 untuk item tersebut, jadi margin kotor dapat
                    terlihat lebih tinggi dari sebenarnya.
                </p>
            @endif

            @if ($profit['missing_return_cost_items'] > 0)
                <p class="rounded-xl border border-warning/30 bg-warning-soft px-4 py-3 text-xs leading-relaxed text-ink-soft">
                    {{ $profit['missing_return_cost_items'] }} item retur belum memiliki snapshot harga modal.
                    Pengurangan HPP untuk item tersebut dihitung Rp 0, jadi HPP neto dapat terlihat lebih
                    tinggi dari sebenarnya.
                </p>
            @endif

            @if ($profit['excluded_returns_count'] > 0)
                <p class="rounded-xl border border-line bg-surface-muted px-4 py-3 text-xs leading-relaxed text-ink-soft">
                    {{ $profit['excluded_returns_count'] }} retur senilai
                    {{ \App\Support\Formatter::rupiah($profit['excluded_returns_value']) }} tidak mengurangi
                    pendapatan karena invoice terkait belum lunas. Stok sudah dikembalikan, tetapi pendapatan
                    kasnya belum pernah diakui.
                </p>
            @endif
        </section>

        {{-- Current conditions --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Kondisi saat ini">
            <div class="flex items-center justify-between gap-4 rounded-2xl border border-line bg-surface p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-accent-soft text-accent">
                        <x-icon name="users" class="size-4" />
                    </span>

                    <div>
                        <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Total klien</p>
                        <p class="font-display text-lg font-bold text-ink">{{ $clientsCount }}</p>
                    </div>
                </div>

                <p class="text-[0.6875rem] text-muted">Kondisi saat ini</p>
            </div>

            <div class="flex items-center justify-between gap-4 rounded-2xl border border-line bg-surface p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <x-icon name="folder" class="size-4" />
                    </span>

                    <div>
                        <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Proyek aktif</p>
                        <p class="font-display text-lg font-bold text-ink">{{ $activeProjectsCount }}</p>
                    </div>
                </div>

                <p class="text-[0.6875rem] text-muted">{{ $projectsCount }} proyek total</p>
            </div>
        </section>

        {{-- Revenue trend --}}
        <x-card
            title="Tren pendapatan bulanan"
            description="Total pembayaran sah per bulan di dalam periode terpilih. Batang dinormalisasi terhadap bulan tertinggi."
        >
            <x-slot:header>
                <x-badge variant="neutral">{{ $revenueByMonth->count() }} bulan</x-badge>
            </x-slot:header>

            @if ($revenueTotal <= 0)
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-10 text-center">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="chart" class="size-5" />
                    </span>

                    <p class="mt-3 text-sm font-semibold text-ink">Belum ada pendapatan pada periode ini</p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-muted">
                        Catat pembayaran pada invoice yang sudah diterbitkan, lalu pilih periode lain untuk melihat tren.
                    </p>
                </div>
            @else
                <ul class="space-y-3.5">
                    @foreach ($revenueByMonth as $month)
                        @php
                            $width = (int) round(((float) $month['total'] / $peakRevenue) * 100);
                        @endphp

                        <li>
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="text-xs font-semibold text-ink">{{ $month['label'] }}</p>
                                <p class="text-[0.6875rem] text-muted">{{ $month['payments'] }} pembayaran</p>
                            </div>

                            <div class="mt-1.5 flex items-center gap-3">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-line/70">
                                    <div class="h-full rounded-full bg-brand" style="width: {{ $width }}%"></div>
                                </div>
                                <p class="w-36 shrink-0 text-right text-xs font-semibold text-ink">
                                    {{ \App\Support\Formatter::rupiah($month['total']) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Top clients --}}
            <x-card
                title="Klien teratas"
                description="Peringkat klien berdasarkan pendapatan pada periode terpilih, memakai nama snapshot invoice."
            >
                <x-slot:header>
                    <x-badge variant="neutral">5 teratas</x-badge>
                </x-slot:header>

                @if ($topClients->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="users" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Belum ada klien berpendapatan</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Peringkat muncul setelah ada pembayaran tercatat pada periode ini.
                        </p>
                    </div>
                @else
                    <ol class="divide-y divide-line/80">
                        @foreach ($topClients as $index => $client)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-[0.6875rem] font-bold text-ink-soft">
                                    {{ $index + 1 }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $client['client_name'] }}</p>
                                    <p class="text-[0.6875rem] text-muted">{{ $client['payments'] }} pembayaran</p>
                                </div>

                                <p class="shrink-0 text-sm font-semibold text-ink">
                                    {{ \App\Support\Formatter::rupiah($client['revenue']) }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>

            {{-- Overdue invoices --}}
            <x-card
                title="Invoice jatuh tempo"
                description="Invoice aktif yang melewati due date dan masih memiliki sisa tagihan."
            >
                <x-slot:header>
                    <x-badge :variant="$overdueInvoicesCount > 0 ? 'warning' : 'success'" dot>
                        {{ $overdueInvoicesCount }} invoice
                    </x-badge>
                </x-slot:header>

                @if ($overdueInvoices->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-success-soft text-success">
                            <x-icon name="check-circle" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Tidak ada tunggakan</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Semua invoice aktif belum melewati tenggat pembayaran.
                        </p>
                    </div>
                @else
                    <ul class="space-y-2.5">
                        @foreach ($overdueInvoices as $invoice)
                            <li class="rounded-xl border border-line bg-surface-muted/40 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="truncate text-xs font-semibold text-ink transition hover:text-brand">
                                            {{ $invoice->invoice_number }}
                                        </a>
                                        <p class="truncate text-[0.6875rem] text-muted">{{ $invoice->client_name }}</p>
                                    </div>

                                    <x-badge :variant="$invoice->status->tone()" class="!px-2 !py-0.5 !text-[0.625rem]">
                                        {{ $invoice->status->label() }}
                                    </x-badge>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2 text-[0.625rem]">
                                    <p class="flex items-center gap-1 font-semibold text-muted">
                                        <x-icon name="calendar" class="size-3" />
                                        {{ \App\Support\Formatter::date($invoice->due_date?->toDateString()) }}
                                    </p>

                                    <p class="font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Invoice status breakdown --}}
            <x-card
                title="Status invoice"
                description="Jumlah dan nilai invoice per status. Piutang dihitung dari total dikurangi pembayaran tercatat."
            >
                <x-slot:header>
                    <x-badge variant="neutral">{{ $invoiceTotal }} invoice</x-badge>
                </x-slot:header>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <caption class="sr-only">Ringkasan invoice per status</caption>
                        <thead>
                            <tr class="text-[0.625rem] uppercase tracking-[0.12em] text-muted">
                                <th scope="col" class="pb-2 pr-3 font-semibold">Status</th>
                                <th scope="col" class="pb-2 px-3 text-right font-semibold">Jumlah</th>
                                <th scope="col" class="pb-2 px-3 text-right font-semibold">Total</th>
                                <th scope="col" class="pb-2 pl-3 text-right font-semibold">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/80">
                            @foreach ($invoiceBreakdown as $row)
                                @php
                                    $isPayable = in_array($row['status'], \App\Enums\InvoiceStatus::payableStates(), true);
                                @endphp

                                <tr>
                                    <td class="py-2 pr-3">
                                        <x-badge :variant="$row['status']->tone()">{{ $row['status']->label() }}</x-badge>
                                    </td>
                                    <td class="px-3 py-2 text-right font-semibold text-ink">{{ $row['count'] }}</td>
                                    <td class="px-3 py-2 text-right text-muted">{{ \App\Support\Formatter::rupiah($row['total']) }}</td>
                                    <td class="py-2 pl-3 text-right font-semibold text-ink">
                                        {{ $isPayable ? \App\Support\Formatter::rupiah($row['balance']) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Project status breakdown --}}
            <x-card
                title="Status proyek"
                description="Sebaran proyek workspace saat ini. Persentase dihitung dari total seluruh proyek."
            >
                <x-slot:header>
                    <x-badge variant="neutral">{{ $projectTotal }} proyek</x-badge>
                </x-slot:header>

                @if ($projectTotal === 0)
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="folder" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Belum ada proyek</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Status proyek akan muncul setelah proyek pertama dibuat.
                        </p>
                    </div>
                @else
                    <ul class="space-y-3">
                        @foreach ($projectBreakdown as $row)
                            @php
                                $width = (int) round(($row['count'] / $projectTotal) * 100);
                            @endphp

                            <li>
                                <div class="flex items-center justify-between gap-2">
                                    <x-badge :variant="$row['status']->tone()">{{ $row['status']->label() }}</x-badge>
                                    <p class="text-xs font-semibold text-ink">{{ $row['count'] }}</p>
                                </div>

                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line/70">
                                    <div class="h-full rounded-full bg-brand/70" style="width: {{ $width }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- Expense breakdown --}}
        <x-card
            title="Pengeluaran per kategori"
            description="Total biaya pada periode terpilih, dikelompokkan menurut kategori pengeluaran."
        >
            <x-slot:header>
                <x-badge variant="neutral">{{ \App\Support\Formatter::rupiah($profit['expenses']) }}</x-badge>
            </x-slot:header>

            @if (collect($expensesByCategory)->sum(fn (array $row): int => $row['count']) === 0)
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="wallet" class="size-5" />
                    </span>

                    <p class="mt-3 text-sm font-semibold text-ink">Belum ada pengeluaran</p>
                    <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                        Catat biaya operasional agar laporan laba mencerminkan pengeluaran sebenarnya.
                    </p>

                    <x-button :href="route('expenses.create')" class="mt-4" variant="secondary" size="sm" icon="plus">
                        Catat pengeluaran
                    </x-button>
                </div>
            @else
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <caption class="sr-only">Pengeluaran per kategori</caption>
                        <thead>
                            <tr class="text-[0.625rem] uppercase tracking-[0.12em] text-muted">
                                <th scope="col" class="pb-2 pr-3 font-semibold">Kategori</th>
                                <th scope="col" class="pb-2 px-3 text-right font-semibold">Transaksi</th>
                                <th scope="col" class="pb-2 pl-3 text-right font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/80">
                            @foreach ($expensesByCategory as $row)
                                @continue($row['count'] === 0)

                                <tr>
                                    <td class="py-2 pr-3">
                                        <x-badge :variant="$row['category']->tone()">{{ $row['category']->label() }}</x-badge>
                                    </td>
                                    <td class="px-3 py-2 text-right font-semibold text-ink">{{ $row['count'] }}</td>
                                    <td class="py-2 pl-3 text-right text-muted">
                                        {{ \App\Support\Formatter::rupiah($row['total']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <p class="pb-2 text-center text-[0.6875rem] text-muted">
            Pendapatan, jumlah pembayaran, tren bulanan, dan klien teratas mengikuti periode terpilih.
            Piutang, jatuh tempo, klien, dan proyek ditampilkan sebagai kondisi saat ini.
            Semua nominal memakai rupiah dan aritmetika desimal presisi.
        </p>
    </div>
</x-layouts.app>
