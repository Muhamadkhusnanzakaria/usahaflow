<x-layouts.app :title="'Invoice platform'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="danger" dot>Platform admin</x-badge>
                <x-badge variant="outline">{{ $invoices->total() }} invoice</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Invoice platform</h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Semua tagihan langganan manual. Tandai lunas untuk memperpanjang periode langganan workspace terkait.
            </p>
        </section>

        @include('pages.platform._nav')

        <x-card padding="p-0">
            <div class="flex flex-wrap items-center gap-1 border-b border-line/80 px-5 py-4 sm:px-6">
                <a
                    href="{{ route('platform.invoices.index') }}"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === null ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}"
                >
                    Semua <span class="ml-1 text-[0.625rem]">{{ $counts['all'] }}</span>
                </a>

                <a
                    href="{{ route('platform.invoices.index', ['status' => 'issued']) }}"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\PlatformInvoiceStatus::Issued ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}"
                >
                    Terbuka <span class="ml-1 text-[0.625rem]">{{ $counts['issued'] }}</span>
                </a>

                <a
                    href="{{ route('platform.invoices.index', ['status' => 'paid']) }}"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\PlatformInvoiceStatus::Paid ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}"
                >
                    Lunas <span class="ml-1 text-[0.625rem]">{{ $counts['paid'] }}</span>
                </a>
            </div>

            @if ($invoices->isEmpty())
                <p class="px-5 py-12 text-center text-sm text-muted sm:px-6">Belum ada invoice platform.</p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <caption class="sr-only">Daftar invoice platform</caption>
                        <thead class="bg-surface-muted/60">
                            <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                <th scope="col" class="px-5 py-3 sm:px-6">Invoice</th>
                                <th scope="col" class="px-5 py-3">Workspace</th>
                                <th scope="col" class="px-5 py-3">Periode</th>
                                <th scope="col" class="px-5 py-3">Jumlah</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($invoices as $invoice)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <p class="text-xs font-semibold text-ink">{{ $invoice->number }}</p>
                                        <p class="text-[0.6875rem] text-muted">
                                            Terbit {{ \App\Support\Formatter::date($invoice->issue_date?->toDateString()) }}
                                            · Tempo {{ \App\Support\Formatter::date($invoice->due_date?->toDateString()) }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if ($invoice->workspace)
                                            <a href="{{ route('platform.workspaces.show', $invoice->workspace) }}" class="text-xs font-semibold text-ink transition hover:text-brand">
                                                {{ $invoice->workspace->name }}
                                            </a>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-ink-soft">{{ $invoice->periodLabel() }}</td>
                                    <td class="px-5 py-3.5 text-xs font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->amount) }}</td>
                                    <td class="px-5 py-3.5">
                                        <x-badge :variant="$invoice->status->tone()">{{ $invoice->status->label() }}</x-badge>
                                    </td>
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($invoice->status === \App\Enums\PlatformInvoiceStatus::Issued)
                                                <form method="POST" action="{{ route('platform.invoices.paid', $invoice) }}" onsubmit="return confirm(@js('Tandai '.$invoice->number.' lunas?'))">
                                                    @csrf
                                                    <x-button type="submit" variant="soft" size="sm" icon="check">Lunas</x-button>
                                                </form>

                                                <form method="POST" action="{{ route('platform.invoices.void', $invoice) }}" onsubmit="return confirm(@js('Batalkan '.$invoice->number.'?'))">
                                                    @csrf
                                                    <x-button type="submit" variant="ghost" size="sm" icon="x">Void</x-button>
                                                </form>
                                            @elseif ($invoice->isPaid())
                                                <span class="text-[0.6875rem] text-muted">
                                                    {{ $invoice->paid_at?->translatedFormat('d M Y') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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
