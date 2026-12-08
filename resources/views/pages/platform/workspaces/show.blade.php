<x-layouts.app :title="'Detail workspace'">
    @php
        $activePlan = $entitlements->plan();
        $defaultAmount = $subscription?->plan?->priceFor($subscription?->billing_cycle ?? \App\Enums\BillingCycle::Monthly) ?? 0;
        $defaultPeriodEnd = ($subscription?->current_period_end ?? now()->addMonth())->toDateString();
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('platform.workspaces.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                    <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                    Kembali ke daftar workspace
                </a>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-badge variant="danger" dot>Platform admin</x-badge>
                    <x-badge variant="outline" icon="building">{{ $workspace->slug }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $workspace->name }}</h1>

                <p class="mt-2 text-sm leading-relaxed text-muted">
                    Pemilik {{ $workspace->owner?->name }} · {{ $workspace->owner?->email }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-badge :variant="$activePlan->isFree() ? 'neutral' : 'brand'" dot>{{ $activePlan->name }}</x-badge>
                <x-badge :variant="$subscription?->status?->tone() ?? 'neutral'">{{ $subscription?->status?->label() ?? 'Tanpa langganan' }}</x-badge>
            </div>
        </section>

        @include('pages.platform._nav')

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan workspace">
            <x-stat-card label="Paket efektif" :value="$activePlan->name" :hint="$subscription?->periodLabel() ?? 'Fallback gratis'" icon="wallet" tone="brand" />
            <x-stat-card label="Klien" :value="$entitlements->usage('clients')" :hint="'Batas: '.$entitlements->limitLabel('clients')" icon="users" tone="accent" />
            <x-stat-card label="Proyek" :value="$entitlements->usage('projects')" :hint="'Batas: '.$entitlements->limitLabel('projects')" icon="folder" tone="neutral" />
            <x-stat-card label="Invoice bulan ini" :value="$entitlements->usage('invoices_per_month')" :hint="'Batas: '.$entitlements->limitLabel('invoices_per_month')" icon="receipt" tone="success" />
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card title="Ubah langganan" description="Aktivasi manual setelah pembayaran diterima. Menyimpan perubahan langsung memperbarui paket efektif.">
                    <form method="POST" action="{{ route('platform.workspaces.subscription.update', $workspace) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="plan_id" class="block text-xs font-semibold text-ink-soft">Paket</label>
                                <select id="plan_id" name="plan_id" class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40">
                                    @foreach ($plans as $option)
                                        <option value="{{ $option->id }}" @selected((int) old('plan_id', $subscription?->plan_id) === $option->id)>
                                            {{ $option->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('plan_id')<p class="text-xs font-medium text-danger">{{ $message }}</p>@enderror
                            </div>

                            <div class="space-y-1.5">
                                <label for="billing_cycle" class="block text-xs font-semibold text-ink-soft">Siklus</label>
                                <select id="billing_cycle" name="billing_cycle" class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40">
                                    <option value="monthly" @selected(old('billing_cycle', $subscription?->billing_cycle?->value) === 'monthly')>Bulanan</option>
                                    <option value="yearly" @selected(old('billing_cycle', $subscription?->billing_cycle?->value) === 'yearly')>Tahunan</option>
                                </select>
                                @error('billing_cycle')<p class="text-xs font-medium text-danger">{{ $message }}</p>@enderror
                            </div>

                            <x-input
                                type="date"
                                name="period_end"
                                label="Akhir periode"
                                :value="old('period_end', $defaultPeriodEnd)"
                                hint="Kosongkan untuk paket gratis atau tanpa batas."
                                :error="$errors->first('period_end')"
                            />

                            <div class="space-y-1.5">
                                <label for="status" class="block text-xs font-semibold text-ink-soft">Status</label>
                                <select id="status" name="status" class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40">
                                    @foreach ([\App\Enums\SubscriptionStatus::Active, \App\Enums\SubscriptionStatus::Trialing, \App\Enums\SubscriptionStatus::Canceled, \App\Enums\SubscriptionStatus::Expired] as $option)
                                        <option value="{{ $option->value }}" @selected(old('status', $subscription?->status?->value) === $option->value)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                                @error('status')<p class="text-xs font-medium text-danger">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <x-button type="submit" icon="check">Simpan langganan</x-button>
                        </div>
                    </form>
                </x-card>

                <x-card title="Invoice platform" description="Tagihan manual untuk workspace ini." padding="p-0">
                    @if ($workspace->platformInvoices->isEmpty())
                        <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Belum ada invoice platform.</p>
                    @else
                        <div class="relative overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-left">
                                <caption class="sr-only">Invoice platform workspace</caption>
                                <thead class="bg-surface-muted/60">
                                    <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                        <th scope="col" class="px-5 py-3 sm:px-6">Invoice</th>
                                        <th scope="col" class="px-5 py-3">Periode</th>
                                        <th scope="col" class="px-5 py-3">Jumlah</th>
                                        <th scope="col" class="px-5 py-3">Status</th>
                                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-line/80">
                                    @foreach ($workspace->platformInvoices as $invoice)
                                        <tr>
                                            <td class="px-5 py-3.5 sm:px-6">
                                                <p class="text-xs font-semibold text-ink">{{ $invoice->number }}</p>
                                                <p class="text-[0.6875rem] text-muted">{{ \App\Support\Formatter::date($invoice->issue_date?->toDateString()) }}</p>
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
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>

                <x-card title="Riwayat permintaan paket" padding="p-0">
                    @if ($workspace->subscriptionRequests->isEmpty())
                        <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Belum ada permintaan paket.</p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($workspace->subscriptionRequests as $item)
                                <li class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-ink">
                                                {{ $item->requestedPlan?->name }} · {{ $item->billing_cycle?->label() }}
                                            </p>
                                            <p class="text-[0.6875rem] text-muted">
                                                {{ $item->created_at?->translatedFormat('d M Y H:i') }} · {{ $item->requester?->name ?? 'Pemilik' }}
                                            </p>
                                        </div>

                                        <x-badge :variant="$item->status->tone()">{{ $item->status->label() }}</x-badge>
                                    </div>

                                    @if ($item->note)
                                        <p class="mt-2 text-xs leading-relaxed text-muted">Catatan: {{ $item->note }}</p>
                                    @endif

                                    @if ($item->isPending())
                                        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                                            <form method="POST" action="{{ route('platform.requests.approve', $item) }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                                                @csrf
                                                <input
                                                    type="text"
                                                    name="review_note"
                                                    placeholder="Catatan persetujuan (opsional)"
                                                    aria-label="Catatan persetujuan"
                                                    class="block h-9 flex-1 rounded-xl border border-line bg-surface px-3 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                                >
                                                <x-button type="submit" variant="soft" size="sm" icon="check">Setujui</x-button>
                                            </form>

                                            <form method="POST" action="{{ route('platform.requests.reject', $item) }}" onsubmit="return confirm(@js('Tolak permintaan ini?'))">
                                                @csrf
                                                <x-button type="submit" variant="ghost" size="sm" icon="x">Tolak</x-button>
                                            </form>
                                        </div>
                                    @elseif ($item->review_note)
                                        <p class="mt-2 rounded-lg bg-surface-muted/70 px-2.5 py-2 text-[0.6875rem] leading-relaxed text-ink-soft">
                                            {{ $item->review_note }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card title="Terbitkan invoice" description="Invoice manual untuk paket berbayar.">
                    <form method="POST" action="{{ route('platform.workspaces.invoices.store', $workspace) }}" class="space-y-4">
                        @csrf

                        <x-input
                            name="amount"
                            type="number"
                            step="0.01"
                            min="0"
                            label="Jumlah ({{ config('billing.currency', 'IDR') }})"
                            :value="old('amount', $defaultAmount)"
                            :error="$errors->first('amount')"
                            required
                        />

                        <x-input type="date" name="issue_date" label="Tanggal terbit" :value="old('issue_date', now()->toDateString())" :error="$errors->first('issue_date')" />
                        <x-input type="date" name="due_date" label="Jatuh tempo" :value="old('due_date', now()->addDays(7)->toDateString())" :error="$errors->first('due_date')" />
                        <x-input type="date" name="period_start" label="Awal periode" :value="old('period_start', now()->toDateString())" :error="$errors->first('period_start')" />
                        <x-input type="date" name="period_end" label="Akhir periode" :value="old('period_end', $defaultPeriodEnd)" hint="Saat invoice ditandai lunas, periode langganan diperpanjang sampai tanggal ini." :error="$errors->first('period_end')" />

                        <x-textarea name="notes" label="Catatan" rows="2" :error="$errors->first('notes')">{{ old('notes') }}</x-textarea>

                        <x-button type="submit" icon="plus" full>Buat invoice platform</x-button>
                    </form>
                </x-card>

                <x-card title="Pemakaian" description="Dihitung langsung dari data workspace.">
                    <ul class="space-y-4">
                        @foreach ($entitlements->usageRows() as $row)
                            <li>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                                        <x-icon :name="$row['icon']" class="size-4 text-muted" />
                                        {{ $row['label'] }}
                                    </span>
                                    <span class="text-[0.6875rem] text-muted">{{ $row['usage'] }} / {{ $row['limit_label'] }}</span>
                                </div>

                                @if ($row['percent'] !== null)
                                    <div class="mt-1.5">
                                        <x-progress :value="$row['percent']" :tone="$row['percent'] >= 100 ? 'warning' : 'brand'" :label="$row['label'].' terpakai'" />
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
