<x-layouts.app :title="'Invoice '.$invoice->invoice_number">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-muted transition hover:text-brand">
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 4.5-7.5 7.5L15 19.5"/></svg>
            Kembali ke invoice
        </a>

        @if ($errors->hasAny(['due_date', 'total', 'status', 'invoice_number']))
            <x-alert variant="danger">
                <p class="font-semibold">Invoice belum dapat diproses.</p>

                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach (['due_date', 'total', 'status', 'invoice_number'] as $field)
                        @foreach ($errors->get($field) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($errors->has('email'))
            <x-alert variant="danger">{{ $errors->first('email') }}</x-alert>
        @endif

        <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                    <x-badge variant="outline" icon="user">{{ $invoice->client_name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">{{ $invoice->invoice_number }}</h1>

                <p class="mt-2 text-sm text-muted">
                    Dibuat {{ $invoice->created_at->translatedFormat('d M Y') }} oleh {{ $invoice->creator?->name ?? '—' }}
                    @if ($invoice->issue_date)
                        · Diterbitkan {{ $invoice->issue_date->translatedFormat('d M Y') }}
                    @endif
                    @if ($invoice->due_date)
                        · Jatuh tempo {{ $invoice->due_date->translatedFormat('d M Y') }}
                        @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft && $invoice->due_date->lt(today()))
                            <span class="font-semibold text-danger">(telah jatuh tempo)</span>
                        @endif
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($invoice->isDraft())
                    @can('issue', $invoice)
                        <form method="POST" action="{{ route('invoices.issue', $invoice) }}" x-data @submit.prevent="if (confirm('Terbitkan invoice ini? Invoice yang sudah diterbitkan tidak dapat diubah lagi.')) $root.submit()">
                            @csrf
                            <x-button type="submit" icon="flag">Terbitkan</x-button>
                        </form>
                    @endcan

                    @can('update', $invoice)
                        <x-button :href="route('invoices.edit', $invoice)" variant="secondary" icon="pencil">Edit</x-button>
                    @endcan

                    @can('delete', $invoice)
                        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" x-data @submit.prevent="if (confirm('Hapus invoice ini?')) $root.submit()">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" icon="trash">Hapus</x-button>
                        </form>
                    @endcan
                @endif

                <x-button :href="route('invoices.pdf', $invoice)" variant="secondary" icon="receipt" iconPosition="left">
                    Unduh PDF
                </x-button>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <x-card padding="p-0">
                    <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                        <h2 class="font-display text-base font-bold text-ink">Item invoice</h2>
                        <p class="mt-1 text-xs text-muted">Perhitungan dilakukan di server dengan aritmetika desimal presisi tetap.</p>
                    </div>

                    @if ($invoice->items->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Invoice ini belum memiliki item.</p>
                    @else
                        <div class="relative overflow-x-auto">
                            <table class="w-full min-w-[560px] text-sm">
                                <caption class="sr-only">Item invoice</caption>
                                <thead>
                                    <tr class="border-b border-line/80 text-left text-[0.6875rem] uppercase tracking-[0.14em] text-muted">
                                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Deskripsi</th>
                                        <th scope="col" class="px-3 py-3 text-right font-semibold">Jumlah</th>
                                        <th scope="col" class="px-3 py-3 text-right font-semibold">Harga satuan</th>
                                        <th scope="col" class="px-5 py-3 text-right font-semibold sm:px-6">Total</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-line/80">
                                    @foreach ($invoice->items as $item)
                                        <tr>
                                            <td class="px-5 py-3 text-ink sm:px-6">{{ $item->description }}</td>
                                            <td class="px-3 py-3 text-right text-ink-soft">{{ \App\Support\Money::trim((string) $item->quantity) }}</td>
                                            <td class="px-3 py-3 text-right text-ink-soft">{{ \App\Support\Formatter::rupiah($item->unit_price) }}</td>
                                            <td class="px-5 py-3 text-right font-semibold text-ink sm:px-6">{{ \App\Support\Formatter::rupiah($item->line_total) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="space-y-1.5 border-t border-line/80 px-5 py-4 text-sm sm:px-6">
                            <div class="flex items-center justify-between gap-4 text-muted">
                                <span>Subtotal</span>
                                <span class="font-semibold text-ink-soft">{{ \App\Support\Formatter::rupiah($invoice->subtotal) }}</span>
                            </div>

                            <div class="flex items-center justify-between gap-4 text-muted">
                                <span>Pajak ({{ \App\Support\Money::trim((string) $invoice->tax_rate) }}%)</span>
                                <span class="font-semibold text-ink-soft">{{ \App\Support\Formatter::rupiah($invoice->tax_amount) }}</span>
                            </div>

                            <div class="flex items-center justify-between gap-4 border-t border-line/80 pt-2 text-base font-bold text-ink">
                                <span>Total</span>
                                <span>{{ \App\Support\Formatter::rupiah($invoice->total) }}</span>
                            </div>
                        </div>
                    @endif
                </x-card>

                <x-card padding="p-0">
                    <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                        <h2 class="font-display text-base font-bold text-ink">Pembayaran</h2>
                        <p class="mt-1 text-xs text-muted">Pencatatan manual; status invoice diperbarui otomatis dari total terbayar.</p>
                    </div>

                    @if ($invoice->status->isPayable() && \Illuminate\Support\Facades\Gate::allows('create', \App\Models\Payment::class))
                        <div class="border-b border-line/80 px-5 py-4 sm:px-6" x-data="{ open: {{ $errors->hasAny(['amount', 'paid_at', 'method', 'reference', 'notes']) ? 'true' : 'false' }} }">
                            <button
                                type="button"
                                x-on:click="open = !open"
                                class="inline-flex items-center gap-2 text-xs font-semibold text-brand transition hover:underline"
                            >
                                <x-icon name="plus" class="size-3.5" />
                                Catat pembayaran
                            </button>

                            <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" x-show="open" x-cloak class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                @csrf

                                <x-input
                                    name="amount"
                                    label="Nominal"
                                    :error="$errors->first('amount')"
                                    required
                                    inputmode="decimal"
                                    placeholder="500000.00"
                                    hint="Sisa tagihan: {{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}"
                                />

                                <x-input
                                    name="paid_at"
                                    type="date"
                                    label="Tanggal bayar"
                                    :value="old('paid_at', now()->toDateString())"
                                    :error="$errors->first('paid_at')"
                                    required
                                />

                                <div class="space-y-1.5">
                                    <label for="method" class="block text-xs font-semibold text-ink-soft">Metode</label>

                                    <select
                                        id="method"
                                        name="method"
                                        class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('method')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
                                    >
                                        @foreach (\App\Enums\PaymentMethod::cases() as $option)
                                            <option value="{{ $option->value }}" @selected(old('method', 'bank_transfer') === $option->value)>{{ $option->label() }}</option>
                                        @endforeach
                                    </select>

                                    @if (filled($errors->first('method')))
                                        <p class="text-xs font-medium text-danger">{{ $errors->first('method') }}</p>
                                    @endif
                                </div>

                                <x-input
                                    name="reference"
                                    label="Referensi"
                                    :value="old('reference')"
                                    :error="$errors->first('reference')"
                                    hint="Opsional — nomor transfer atau kwitansi."
                                />

                                <x-textarea
                                    name="notes"
                                    label="Catatan"
                                    :error="$errors->first('notes')"
                                    class="sm:col-span-2"
                                >{{ old('notes') }}</x-textarea>

                                <div class="sm:col-span-2">
                                    <x-button type="submit" icon="check">Simpan pembayaran</x-button>
                                </div>
                            </form>
                        </div>
                    @endif

                    @if ($invoice->payments->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada pembayaran yang dicatat.</p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($invoice->payments as $payment)
                                <li class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div>
                                        <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($payment->amount) }}</p>
                                        <p class="mt-0.5 text-[0.6875rem] text-muted">
                                            {{ $payment->paid_at->translatedFormat('d M Y') }} · {{ $payment->method->label() }}
                                            @if ($payment->reference)
                                                · Ref {{ $payment->reference }}
                                            @endif
                                            · Dicatat oleh {{ $payment->recorder?->name ?? '—' }}
                                        </p>

                                        @if ($payment->notes)
                                            <p class="mt-1 text-xs text-muted">{{ $payment->notes }}</p>
                                        @endif
                                    </div>

                                    @can('delete', $payment)
                                        <form method="POST" action="{{ route('payments.destroy', $payment) }}" x-data @submit.prevent="if (confirm('Hapus pembayaran ini? Saldo invoice akan diperbarui.')) $root.submit()">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" icon="trash">Hapus</x-button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card padding="p-0">
                    <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                        <h2 class="font-display text-base font-bold text-ink">Jejak audit</h2>
                        <p class="mt-1 text-xs text-muted">Riwayat aksi keuangan pada invoice ini, hanya ditambah, tidak pernah diubah.</p>
                    </div>

                    @if ($audits->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">Belum ada aktivitas tercatat.</p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($audits as $audit)
                                <li class="flex items-start justify-between gap-3 px-5 py-3 sm:px-6">
                                    <div>
                                        <p class="text-xs font-semibold text-ink">
                                            @if ($audit->action === 'invoice.created') Invoice dibuat
                                            @elseif ($audit->action === 'invoice.updated') Invoice diperbarui
                                            @elseif ($audit->action === 'invoice.issued') Invoice diterbitkan
                                            @elseif ($audit->action === 'invoice.sent') Invoice dikirim ke klien
                                            @elseif ($audit->action === 'invoice.reminder_sent') Pengingat jatuh tempo dikirim
                                            @elseif ($audit->action === 'invoice.payment_recorded') Pembayaran dicatat
                                            @elseif ($audit->action === 'invoice.payment_deleted') Pembayaran dihapus
                                            @elseif ($audit->action === 'invoice.deleted') Invoice dihapus
                                            @else {{ $audit->action }}
                                            @endif
                                        </p>

                                        <p class="mt-0.5 text-[0.6875rem] text-muted">
                                            oleh {{ $audit->user?->name ?? 'sistem' }}
                                            @php
                                                $detail = $audit->properties ?? [];
                                            @endphp
                                            @if (isset($detail['amount'])) · {{ \App\Support\Formatter::rupiah($detail['amount']) }} @endif
                                            @if (isset($detail['total'])) · Total {{ \App\Support\Formatter::rupiah($detail['total']) }} @endif
                                            @if (isset($detail['recipient'])) · {{ $detail['recipient'] }} @endif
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
                @if (! $invoice->isDraft())
                    <x-card>
                        <h2 class="font-display text-base font-bold text-ink">Bagikan ke klien</h2>
                        <p class="mt-1 text-xs text-muted">
                            Tautan publik hanya dapat dibuka lewat token invoice ini dan tidak menampilkan data workspace lain.
                        </p>

                        @if ($invoice->isShareable())
                            <div class="mt-4" x-data="{ copied: false, link: @js($invoice->publicUrl()) }">
                                <label for="invoice-public-link" class="block text-xs font-semibold text-ink-soft">Tautan invoice</label>

                                <div class="mt-1.5 flex items-center gap-2">
                                    <input
                                        id="invoice-public-link"
                                        type="text"
                                        readonly
                                        value="{{ $invoice->publicUrl() }}"
                                        class="h-9 w-full min-w-0 rounded-xl border border-line bg-surface-muted px-3 text-xs text-ink-soft"
                                    >

                                    <button
                                        type="button"
                                        class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                        @click="navigator.clipboard.writeText(link).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
                                    >
                                        <x-icon name="copy" class="size-3.5" />
                                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-button :href="$invoice->publicUrl()" target="_blank" rel="noopener" variant="secondary" size="sm" icon="external-link" iconPosition="right">
                                        Buka
                                    </x-button>

                                    <x-button :href="$invoice->publicPdfUrl()" variant="ghost" size="sm" icon="receipt">
                                        PDF publik
                                    </x-button>

                                    @if ($invoice->client?->portalUrl())
                                        <x-button :href="$invoice->client->portalUrl()" target="_blank" rel="noopener" variant="ghost" size="sm" icon="external-link" iconPosition="right">
                                            Portal klien
                                        </x-button>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @can('send', $invoice)
                            <form method="POST" action="{{ route('invoices.send', $invoice) }}" class="mt-4 space-y-3 border-t border-line/80 pt-4">
                                @csrf

                                <x-input
                                    type="email"
                                    name="email"
                                    label="Email klien"
                                    :value="old('email', $invoice->client_email)"
                                    :error="$errors->first('email')"
                                    hint="Kosongkan untuk memakai email pada snapshot invoice bila tersedia."
                                />

                                <x-button type="submit" size="sm" icon="mail">Kirim invoice</x-button>
                            </form>
                        @endcan

                        @if ($invoice->last_reminder_at)
                            <p class="mt-4 border-t border-line/80 pt-3 text-[0.6875rem] text-muted">
                                Pengingat terakhir terkirim {{ $invoice->last_reminder_at->translatedFormat('d M Y, H:i') }}
                                · total {{ $invoice->reminder_count }} pengingat.
                            </p>
                        @endif
                    </x-card>
                @endif

                <x-card>
                    <h2 class="font-display text-base font-bold text-ink">Ringkasan tagihan</h2>
                    <p class="mt-1 text-xs text-muted">Saldo dihitung dari total dikurangi pembayaran tercatat.</p>

                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-muted">Total tagihan</span>
                            <span class="font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->total) }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-muted">Sudah dibayar</span>
                            <span class="font-semibold text-success">{{ \App\Support\Formatter::rupiah($invoice->paid_amount) }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-line/80 pt-3">
                            <span class="text-sm text-muted">Sisa tagihan</span>
                            <span class="font-display text-lg font-bold text-ink">{{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}</span>
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <h2 class="font-display text-base font-bold text-ink">Snapshot tagihan</h2>
                    <p class="mt-1 text-xs text-muted">Identitas klien dibekukan saat invoice dibuat; perubahan data klien tidak mengubah invoice ini.</p>

                    <dl class="mt-4 space-y-2.5 text-xs">
                        <div>
                            <dt class="text-muted">Nama</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $invoice->client_name }}</dd>
                        </div>

                        <div>
                            <dt class="text-muted">Email</dt>
                            <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_email ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-muted">Telepon</dt>
                            <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_phone ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-muted">Alamat</dt>
                            <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_address ?? '—' }}</dd>
                        </div>

                        @if ($invoice->notes)
                            <div>
                                <dt class="text-muted">Catatan</dt>
                                <dd class="mt-0.5 text-ink-soft">{{ $invoice->notes }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
