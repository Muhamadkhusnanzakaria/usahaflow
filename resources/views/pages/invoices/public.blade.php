{{-- Public, read-only invoice page. Reached only through the invoice's
     unguessable token; it never exposes workspace navigation or app data. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Invoice {{ $invoice->invoice_number }} dari {{ $invoice->workspace->name }}.">

        <title>Invoice {{ $invoice->invoice_number }} · {{ $invoice->workspace->name }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <script>
            (function () {
                try {
                    var stored = window.localStorage.getItem('usahaflow.theme');
                    var preference = ['system', 'light', 'dark'].indexOf(stored) !== -1 ? stored : 'system';
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var isDark = preference === 'dark' || (preference === 'system' && prefersDark);

                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
                    document.documentElement.dataset.themePreference = preference;
                } catch (error) {
                    document.documentElement.dataset.themePreference = 'system';
                }
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-dvh bg-canvas text-ink antialiased">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-ink"
        >
            Lompat ke konten
        </a>

        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex w-full max-w-4xl flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <x-logo :href="route('login')" />

                <p class="text-xs font-semibold text-muted">
                    Invoice dari {{ $invoice->workspace->name }}
                </p>
            </div>
        </header>

        <main id="konten" class="mx-auto w-full max-w-4xl space-y-6 px-5 py-10 sm:px-8 sm:py-14">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                        <x-badge variant="outline">{{ $invoice->invoice_number }}</x-badge>
                    </div>

                    <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                        Invoice
                    </h1>

                    <p class="mt-2 text-sm text-muted">
                        Diterbitkan {{ $invoice->issue_date?->translatedFormat('d F Y') ?? '—' }}
                        @if ($invoice->due_date)
                            · Jatuh tempo {{ $invoice->due_date->translatedFormat('d F Y') }}
                            @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft && $invoice->due_date->lt(today()))
                                <span class="font-semibold text-danger">(telah jatuh tempo)</span>
                            @endif
                        @endif
                    </p>
                </div>

                <x-button :href="route('invoices.public.pdf', ['token' => $invoice->public_token])" variant="secondary" icon="receipt" iconPosition="left">
                    Unduh PDF
                </x-button>
            </section>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <x-card padding="p-0" class="lg:col-span-2">
                    <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                        <h2 class="font-display text-base font-bold text-ink">Rincian tagihan</h2>
                        <p class="mt-1 text-xs text-muted">Total dihitung otomatis oleh sistem penagihan.</p>
                    </div>

                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Rincian tagihan</caption>
                            <thead>
                                <tr class="border-b border-line/80 bg-surface-muted/60 text-[0.6875rem] uppercase tracking-wide text-muted">
                                    <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Deskripsi</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold">Jumlah</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-semibold">Harga satuan</th>
                                    <th scope="col" class="px-5 py-2.5 text-right font-semibold sm:px-6">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/80">
                                @forelse ($invoice->items as $item)
                                    <tr>
                                        <td class="px-5 py-3 align-top font-medium text-ink sm:px-6">{{ $item->description }}</td>
                                        <td class="px-3 py-3 text-right align-top text-muted">{{ \App\Support\Money::trim((string) $item->quantity) }}</td>
                                        <td class="px-3 py-3 text-right align-top text-muted">{{ \App\Support\Formatter::rupiah($item->unit_price) }}</td>
                                        <td class="px-5 py-3 text-right align-top font-semibold text-ink sm:px-6">{{ \App\Support\Formatter::rupiah($item->line_total) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-muted sm:px-6">Belum ada item pada invoice ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <dl class="space-y-2.5 border-t border-line/80 px-5 py-4 text-sm sm:px-6">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->subtotal) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Pajak ({{ \App\Support\Money::trim((string) $invoice->tax_rate) }}%)</dt>
                            <dd class="font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->tax_amount) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-line/80 pt-2.5">
                            <dt class="font-semibold text-ink">Total</dt>
                            <dd class="font-display text-base font-bold text-ink">{{ \App\Support\Formatter::rupiah($invoice->total) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Sudah dibayar</dt>
                            <dd class="font-semibold text-success">{{ \App\Support\Formatter::rupiah($invoice->paid_amount) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-line/80 pt-2.5">
                            <dt class="font-semibold text-ink">Sisa tagihan</dt>
                            <dd class="font-display text-lg font-bold text-ink">{{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}</dd>
                        </div>
                    </dl>
                </x-card>

                <div class="space-y-5">
                    <x-card>
                        <h2 class="font-display text-base font-bold text-ink">Ditagihkan kepada</h2>

                        <dl class="mt-3 space-y-2.5 text-xs">
                            <div>
                                <dt class="text-muted">Nama</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ $invoice->client_name }}</dd>
                            </div>

                            @if ($invoice->client_email)
                                <div>
                                    <dt class="text-muted">Email</dt>
                                    <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_email }}</dd>
                                </div>
                            @endif

                            @if ($invoice->client_phone)
                                <div>
                                    <dt class="text-muted">Telepon</dt>
                                    <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_phone }}</dd>
                                </div>
                            @endif

                            @if ($invoice->client_address)
                                <div>
                                    <dt class="text-muted">Alamat</dt>
                                    <dd class="mt-0.5 text-ink-soft">{{ $invoice->client_address }}</dd>
                                </div>
                            @endif
                        </dl>
                    </x-card>

                    @if ($invoice->notes)
                        <x-card>
                            <h2 class="font-display text-base font-bold text-ink">Catatan</h2>
                            <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-ink-soft">{{ $invoice->notes }}</p>
                        </x-card>
                    @endif

                    <x-card>
                        <h2 class="font-display text-base font-bold text-ink">Pembayaran</h2>
                        <p class="mt-2 text-xs leading-relaxed text-muted">
                            Hubungi {{ $invoice->workspace->name }} untuk informasi metode pembayaran.
                            Halaman ini hanya menampilkan ringkasan tagihan.
                        </p>
                    </x-card>
                </div>
            </div>

            <footer class="border-t border-line pt-6 text-center text-xs text-muted">
                <p>
                    Invoice {{ $invoice->invoice_number }} diterbitkan oleh {{ $invoice->workspace->name }}
                    melalui UsahaFlow. Tautan ini bersifat rahasia dan hanya ditujukan untuk penerima.
                </p>
            </footer>
        </main>
    </body>
</html>
