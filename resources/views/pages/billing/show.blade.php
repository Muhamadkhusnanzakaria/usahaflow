@php
    $activePlan = $plan;
    $limitText = fn (?int $limit, string $unit): string => $limit === null ? 'Tanpa batas' : $limit.' '.$unit;
    $currentPrice = $subscription?->billing_cycle === \App\Enums\BillingCycle::Yearly
        ? $activePlan?->price_yearly
        : $activePlan?->price_monthly;
@endphp

<x-layouts.app :title="'Langganan'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Langganan</x-badge>
                    <x-badge variant="outline" icon="building">{{ $workspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Paket &amp; tagihan</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Kelola paket workspace, pantau pemakaian, dan lihat invoice platform. Pembayaran masih manual:
                    admin akan mengirim invoice dan mengaktifkan paket setelah pembayaran dikonfirmasi.
                </p>
            </div>

            @if (auth()->user()?->isPlatformAdmin())
                <x-button :href="route('platform.dashboard')" variant="secondary" icon="shield">
                    Panel platform
                </x-button>
            @endif
        </section>

        @if ($pendingRequest)
            <x-alert variant="info">
                Permintaan paket <strong>{{ $pendingRequest->requestedPlan?->name }}</strong>
                ({{ $pendingRequest->billing_cycle->label() }}) sedang menunggu tinjauan admin.
                Diajukan {{ $pendingRequest->created_at?->translatedFormat('d M Y H:i') }}.
            </x-alert>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan langganan">
            <x-stat-card
                label="Paket aktif"
                :value="$activePlan?->name ?? 'Gratis'"
                :hint="$activePlan?->isFree() ? 'Paket dasar tanpa biaya' : \App\Support\Formatter::rupiah($currentPrice ?? 0).' / '.($subscription?->billing_cycle?->shortLabel() ?? 'bulan')"
                icon="wallet"
                tone="brand"
            />

            <x-stat-card
                label="Status"
                :value="$subscription?->status?->label() ?? 'Aktif'"
                :hint="$subscription?->isTrialing() ? 'Masa coba aktif' : 'Langganan manual'"
                icon="shield"
                tone="success"
            />

            <x-stat-card
                label="Periode"
                :value="$subscription?->daysRemaining() !== null ? $subscription->daysRemaining().' hari' : 'Tanpa batas'"
                :hint="$subscription?->periodLabel() ?? 'Paket gratis tidak kedaluwarsa'"
                icon="calendar"
                tone="accent"
            />

            <x-stat-card
                label="Invoice bulan ini"
                :value="collect($usageRows)->firstWhere('key', 'invoices_per_month')['usage'] ?? 0"
                :hint="'Batas: '.collect($usageRows)->firstWhere('key', 'invoices_per_month')['limit_label'] ?? '—'"
                icon="receipt"
                tone="neutral"
            />
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card
                    title="Pilihan paket"
                    description="Harga dapat berubah selama masa validasi komersial. Semua aktivasi paket dilakukan manual oleh admin."
                >
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach ($plans as $option)
                            @php
                                $isCurrent = $activePlan?->is($option) ?? false;
                            @endphp

                            <article class="flex flex-col rounded-2xl border {{ $isCurrent ? 'border-brand/40 bg-brand-soft/40' : 'border-line bg-surface-muted/30' }} p-5">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-display text-lg font-bold text-ink">{{ $option->name }}</h3>

                                    @if ($isCurrent)
                                        <x-badge variant="brand" dot>Aktif</x-badge>
                                    @endif
                                </div>

                                <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ $option->description }}</p>

                                <div class="mt-4">
                                    @if ($option->isFree())
                                        <p class="font-display text-2xl font-extrabold text-ink">Gratis</p>
                                        <p class="text-[0.6875rem] text-muted">Selamanya, tanpa kartu kredit</p>
                                    @else
                                        <p class="font-display text-2xl font-extrabold text-ink">
                                            {{ \App\Support\Formatter::rupiah($option->price_monthly, 0) }}
                                            <span class="text-xs font-semibold text-muted">/ bulan</span>
                                        </p>
                                        <p class="text-[0.6875rem] text-muted">
                                            atau {{ \App\Support\Formatter::rupiah($option->price_yearly, 0) }} / tahun
                                        </p>
                                    @endif
                                </div>

                                <ul class="mt-4 space-y-2 text-xs text-ink-soft">
                                    @foreach ($option->features ?? [] as $feature)
                                        <li class="flex items-start gap-2">
                                            <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-success" />
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <dl class="mt-4 grid grid-cols-2 gap-2 border-t border-line/80 pt-4 text-[0.6875rem]">
                                    <div>
                                        <dt class="text-muted">Klien</dt>
                                        <dd class="font-semibold text-ink">{{ $limitText($option->limit('clients'), '') }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Proyek</dt>
                                        <dd class="font-semibold text-ink">{{ $limitText($option->limit('projects'), '') }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Invoice / bulan</dt>
                                        <dd class="font-semibold text-ink">{{ $limitText($option->limit('invoices_per_month'), '') }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Anggota</dt>
                                        <dd class="font-semibold text-ink">{{ $limitText($option->limit('members'), '') }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </x-card>

                @if ($canManage && $plans->count() > 1)
                    <x-card
                        id="ajukan"
                        title="Ajukan perubahan paket"
                        description="Pilih paket dan siklus pembayaran. Admin akan mengirim invoice platform sebelum aktivasi."
                    >
                        <form method="POST" action="{{ route('billing.request') }}" class="space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <label for="requested_plan_id" class="block text-xs font-semibold text-ink-soft">Paket tujuan</label>

                                    <select
                                        id="requested_plan_id"
                                        name="requested_plan_id"
                                        class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    >
                                        @foreach ($plans as $option)
                                            @continue($activePlan?->is($option))
                                            <option value="{{ $option->id }}" @selected((int) old('requested_plan_id') === $option->id)>
                                                {{ $option->name }} — {{ $option->isFree() ? 'Gratis' : \App\Support\Formatter::rupiah($option->price_monthly, 0).' / bulan' }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('requested_plan_id')
                                        <p class="text-xs font-medium text-danger">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="space-y-1.5">
                                    <label for="billing_cycle" class="block text-xs font-semibold text-ink-soft">Siklus pembayaran</label>

                                    <select
                                        id="billing_cycle"
                                        name="billing_cycle"
                                        class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    >
                                        <option value="monthly" @selected(old('billing_cycle', 'monthly') === 'monthly')>Bulanan</option>
                                        <option value="yearly" @selected(old('billing_cycle') === 'yearly')>Tahunan</option>
                                    </select>

                                    @error('billing_cycle')
                                        <p class="text-xs font-medium text-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <x-textarea
                                name="note"
                                label="Catatan (opsional)"
                                rows="3"
                                :error="$errors->first('note')"
                                placeholder="Contoh: mohon invoice atas nama PT Contoh, atau ingin mulai bulan depan."
                            >{{ old('note') }}</x-textarea>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-[0.6875rem] leading-relaxed text-muted">
                                    Permintaan hanya dapat dikirim oleh pemilik atau admin workspace.
                                </p>

                                <x-button type="submit" icon="mail" :disabled="$pendingRequest !== null">
                                    Kirim permintaan
                                </x-button>
                            </div>
                        </form>
                    </x-card>
                @endif

                <x-card title="Invoice platform" description="Invoice tagihan langganan yang diterbitkan admin platform." padding="p-0">
                    @if ($invoices->isEmpty())
                        <div class="px-5 py-10 text-center sm:px-6">
                            <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-surface-muted text-muted">
                                <x-icon name="receipt" class="size-5" />
                            </span>

                            <p class="mt-3 text-sm font-semibold text-ink">Belum ada invoice platform</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">
                                Invoice muncul di sini setelah admin membuat tagihan untuk paket berbayar.
                            </p>
                        </div>
                    @else
                        <div class="relative overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-left">
                                <caption class="sr-only">Invoice langganan</caption>
                                <thead class="bg-surface-muted/60">
                                    <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                        <th scope="col" class="px-5 py-3 sm:px-6">Invoice</th>
                                        <th scope="col" class="px-5 py-3">Periode</th>
                                        <th scope="col" class="px-5 py-3">Jumlah</th>
                                        <th scope="col" class="px-5 py-3">Status</th>
                                        <th scope="col" class="px-5 py-3 sm:px-6">Jatuh tempo</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-line/80">
                                    @foreach ($invoices as $invoice)
                                        <tr class="transition hover:bg-surface-muted/40">
                                            <td class="px-5 py-3.5 sm:px-6">
                                                <p class="text-xs font-semibold text-ink">{{ $invoice->number }}</p>
                                                <p class="text-[0.6875rem] text-muted">{{ $invoice->issue_date?->translatedFormat('d M Y') ?? '—' }}</p>
                                            </td>
                                            <td class="px-5 py-3.5 text-xs text-ink-soft">{{ $invoice->periodLabel() }}</td>
                                            <td class="px-5 py-3.5 text-xs font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->amount) }}</td>
                                            <td class="px-5 py-3.5">
                                                <x-badge :variant="$invoice->status->tone()">{{ $invoice->status->label() }}</x-badge>
                                            </td>
                                            <td class="px-5 py-3.5 text-xs text-ink-soft sm:px-6">{{ $invoice->due_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card title="Pemakaian" description="Dihitung langsung dari data workspace aktif.">
                    <ul class="space-y-4">
                        @foreach ($usageRows as $row)
                            <li>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                                        <x-icon :name="$row['icon']" class="size-4 text-muted" />
                                        {{ $row['label'] }}
                                    </span>
                                    <span class="text-[0.6875rem] text-muted">
                                        {{ $row['usage'] }} / {{ $row['limit_label'] }}
                                    </span>
                                </div>

                                @if ($row['percent'] !== null)
                                    <div class="mt-1.5">
                                        <x-progress :value="$row['percent']" :tone="$row['percent'] >= 100 ? 'warning' : 'brand'" :label="$row['label'].' terpakai'" />
                                    </div>
                                @else
                                    <p class="mt-1 text-[0.6875rem] text-success">Tanpa batas pada paket ini</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-card>

                <x-card title="Cara pembayaran" description="Alur manual sampai payment gateway aktif.">
                    <ol class="space-y-3 text-xs leading-relaxed text-muted">
                        <li class="flex gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-soft text-[0.625rem] font-bold text-brand">1</span>
                            <span>Kirim permintaan paket dari halaman ini.</span>
                        </li>
                        <li class="flex gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-soft text-[0.625rem] font-bold text-brand">2</span>
                            <span>Admin mengirim invoice platform dan instruksi transfer.</span>
                        </li>
                        <li class="flex gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-soft text-[0.625rem] font-bold text-brand">3</span>
                            <span>Setelah pembayaran dikonfirmasi, admin mengaktifkan paket dan periode baru.</span>
                        </li>
                    </ol>
                </x-card>

                <x-card title="Riwayat permintaan" padding="p-0">
                    @if ($requests->isEmpty())
                        <p class="px-5 py-6 text-center text-xs leading-relaxed text-muted sm:px-6">
                            Belum ada permintaan paket.
                        </p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($requests as $item)
                                <li class="px-5 py-3.5 sm:px-6">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-ink">
                                            {{ $item->requestedPlan?->name ?? 'Paket' }}
                                            <span class="font-normal text-muted">· {{ $item->billing_cycle?->label() }}</span>
                                        </p>

                                        <x-badge :variant="$item->status->tone()">{{ $item->status->label() }}</x-badge>
                                    </div>

                                    <p class="mt-1 text-[0.6875rem] text-muted">
                                        {{ $item->created_at?->translatedFormat('d M Y H:i') }}
                                        @if ($item->reviewer)
                                            · ditinjau {{ $item->reviewer->name }}
                                        @endif
                                    </p>

                                    @if ($item->review_note)
                                        <p class="mt-1.5 rounded-lg bg-surface-muted/70 px-2.5 py-2 text-[0.6875rem] leading-relaxed text-ink-soft">
                                            {{ $item->review_note }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
