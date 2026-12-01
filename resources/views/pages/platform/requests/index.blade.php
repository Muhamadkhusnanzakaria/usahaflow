<x-layouts.app :title="'Permintaan paket'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="danger" dot>Platform admin</x-badge>
                <x-badge variant="warning">{{ $pendingCount }} menunggu</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Permintaan paket</h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Setujui permintaan setelah pembayaran manual dikonfirmasi. Persetujuan langsung mengaktifkan paket
                tujuan untuk workspace pemohon.
            </p>
        </section>

        @include('pages.platform._nav')

        <div class="flex flex-wrap items-center gap-1 rounded-xl border border-line bg-surface p-1">
            <a href="{{ route('platform.requests.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === null ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}">Semua</a>
            <a href="{{ route('platform.requests.index', ['status' => 'pending']) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\SubscriptionRequestStatus::Pending ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}">Menunggu</a>
            <a href="{{ route('platform.requests.index', ['status' => 'approved']) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\SubscriptionRequestStatus::Approved ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}">Disetujui</a>
            <a href="{{ route('platform.requests.index', ['status' => 'rejected']) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\SubscriptionRequestStatus::Rejected ? 'bg-surface-muted text-ink' : 'text-muted hover:text-ink' }}">Ditolak</a>
        </div>

        @if ($requests->isEmpty())
            <x-card>
                <p class="py-8 text-center text-sm text-muted">Tidak ada permintaan paket.</p>
            </x-card>
        @else
            <div class="space-y-4">
                @foreach ($requests as $item)
                    <x-card padding="p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('platform.workspaces.show', $item->workspace) }}" class="text-sm font-bold text-ink transition hover:text-brand">
                                    {{ $item->workspace?->name }}
                                </a>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $item->requestedPlan?->name }} · {{ $item->billing_cycle?->label() }}
                                    · diminta oleh {{ $item->requester?->name ?? 'Pemilik' }}
                                </p>
                                <p class="mt-0.5 text-[0.6875rem] text-muted">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</p>
                            </div>

                            <x-badge :variant="$item->status->tone()">{{ $item->status->label() }}</x-badge>
                        </div>

                        @if ($item->note)
                            <p class="mt-3 rounded-xl bg-surface-muted/60 px-3.5 py-3 text-xs leading-relaxed text-ink-soft">
                                {{ $item->note }}
                            </p>
                        @endif

                        @if ($item->isPending())
                            <div class="mt-4 flex flex-col gap-2 border-t border-line/80 pt-4 sm:flex-row sm:items-center">
                                <form method="POST" action="{{ route('platform.requests.approve', $item) }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                                    @csrf
                                    <input
                                        type="text"
                                        name="review_note"
                                        placeholder="Catatan persetujuan (opsional)"
                                        aria-label="Catatan persetujuan"
                                        class="block h-9 flex-1 rounded-xl border border-line bg-surface px-3 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    >
                                    <x-button type="submit" variant="soft" size="sm" icon="check">Setujui &amp; aktifkan</x-button>
                                </form>

                                <form method="POST" action="{{ route('platform.requests.reject', $item) }}" class="flex flex-1 flex-col gap-2 sm:flex-row" onsubmit="return confirm(@js('Tolak permintaan ini?'))">
                                    @csrf
                                    <input
                                        type="text"
                                        name="review_note"
                                        placeholder="Alasan penolakan (opsional)"
                                        aria-label="Alasan penolakan"
                                        class="block h-9 flex-1 rounded-xl border border-line bg-surface px-3 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    >
                                    <x-button type="submit" variant="ghost" size="sm" icon="x">Tolak</x-button>
                                </form>
                            </div>
                        @elseif ($item->review_note)
                            <p class="mt-3 rounded-xl bg-surface-muted/60 px-3.5 py-3 text-xs leading-relaxed text-ink-soft">
                                Catatan admin: {{ $item->review_note }}
                            </p>
                        @endif
                    </x-card>
                @endforeach
            </div>

            @if ($requests->hasPages())
                <div>{{ $requests->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
