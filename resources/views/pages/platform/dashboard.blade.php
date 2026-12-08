<x-layouts.app :title="'Panel platform'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="danger" dot>Platform admin</x-badge>
                    <x-badge variant="outline" icon="shield">Akses terbatas</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Panel platform</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Kelola langganan manual, tinjau permintaan paket, dan terbitkan invoice platform. Halaman ini
                    hanya dapat diakses pengguna dengan flag platform admin.
                </p>
            </div>
        </section>

        @include('pages.platform._nav')

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan platform">
            <x-stat-card label="Workspace" :value="$workspacesCount" :hint="$subscribedCount.' memiliki langganan aktif'" icon="building" tone="brand" />
            <x-stat-card label="Paket Pro" :value="$proCount" :hint="'Dari '.$subscribedCount.' langganan aktif'" icon="sparkles" tone="accent" />
            <x-stat-card label="Permintaan paket" :value="$pendingRequestsCount" hint="Menunggu tinjauan" icon="mail" :tone="$pendingRequestsCount > 0 ? 'warning' : 'neutral'" />
            <x-stat-card label="Pendapatan bulan ini" :value="\App\Support\Formatter::rupiah($revenueThisMonth)" :hint="$openInvoicesCount.' invoice platform terbuka'" icon="wallet" tone="success" />
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card title="Permintaan terbaru" description="Permintaan upgrade atau downgrade dari pemilik workspace." padding="p-0">
                <x-slot:header>
                    <x-button :href="route('platform.requests.index')" variant="ghost" size="sm" icon="chevron-right" icon-position="right">
                        Semua
                    </x-button>
                </x-slot:header>

                @if ($recentRequests->isEmpty())
                    <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Belum ada permintaan paket.</p>
                @else
                    <ul class="divide-y divide-line/80">
                        @foreach ($recentRequests as $item)
                            <li class="px-5 py-3.5 sm:px-6">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $item->workspace?->name }}</p>
                                        <p class="text-[0.6875rem] text-muted">
                                            {{ $item->requestedPlan?->name }} · {{ $item->billing_cycle?->label() }}
                                            · {{ $item->requester?->name ?? 'Pemilik' }}
                                        </p>
                                    </div>

                                    <x-badge :variant="$item->status->tone()">{{ $item->status->label() }}</x-badge>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Langganan segera berakhir" description="Periode berbayar atau masa coba yang berakhir dalam 14 hari." padding="p-0">
                @if ($expiringSoon->isEmpty())
                    <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Tidak ada langganan yang segera berakhir.</p>
                @else
                    <ul class="divide-y divide-line/80">
                        @foreach ($expiringSoon as $subscription)
                            <li class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                                <div class="min-w-0">
                                    <a href="{{ route('platform.workspaces.show', $subscription->workspace) }}" class="block truncate text-sm font-semibold text-ink transition hover:text-brand">
                                        {{ $subscription->workspace?->name }}
                                    </a>
                                    <p class="text-[0.6875rem] text-muted">{{ $subscription->plan?->name }} · {{ $subscription->periodLabel() }}</p>
                                </div>

                                <x-badge variant="warning">{{ $subscription->daysRemaining() }} hari</x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <x-card title="Invoice platform terbaru" description="Tagihan manual untuk langganan workspace." padding="p-0">
            <x-slot:header>
                <x-button :href="route('platform.invoices.index')" variant="ghost" size="sm" icon="chevron-right" icon-position="right">
                    Semua invoice
                </x-button>
            </x-slot:header>

            @if ($recentInvoices->isEmpty())
                <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Belum ada invoice platform.</p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <caption class="sr-only">Invoice platform terbaru</caption>
                        <thead class="bg-surface-muted/60">
                            <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                <th scope="col" class="px-5 py-3 sm:px-6">Invoice</th>
                                <th scope="col" class="px-5 py-3">Workspace</th>
                                <th scope="col" class="px-5 py-3">Jumlah</th>
                                <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($recentInvoices as $invoice)
                                <tr>
                                    <td class="px-5 py-3.5 text-xs font-semibold text-ink sm:px-6">{{ $invoice->number }}</td>
                                    <td class="px-5 py-3.5 text-xs text-ink-soft">{{ $invoice->workspace?->name }}</td>
                                    <td class="px-5 py-3.5 text-xs font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->amount) }}</td>
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <x-badge :variant="$invoice->status->tone()">{{ $invoice->status->label() }}</x-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
