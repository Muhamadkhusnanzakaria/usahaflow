{{-- Public, read-only client portal. Reached only through the client's
     unguessable portal token; it lists issued invoices for that client and
     never exposes workspace navigation or any other client's data. --}}
@php
    $paidCount = $invoices->filter(fn ($invoice) => $invoice->status === \App\Enums\InvoiceStatus::Paid)->count();
    $openCount = $invoices->count() - $paidCount;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Portal invoice klien {{ $client->name }} dari {{ $client->workspace->name }}.">

        <title>Portal klien · {{ $client->name }} · {{ $client->workspace->name }}</title>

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
                    Portal klien dari {{ $client->workspace->name }}
                </p>
            </div>
        </header>

        <main id="konten" class="mx-auto w-full max-w-4xl space-y-6 px-5 py-10 sm:px-8 sm:py-14">
            <section>
                <x-badge variant="brand" dot>Portal klien</x-badge>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    {{ $client->name }}
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Halaman ini merangkum invoice yang diterbitkan oleh
                    <span class="font-semibold text-ink">{{ $client->workspace->name }}</span>
                    untuk Anda. Buka salah satu invoice untuk melihat rincian atau mengunduh PDF.
                </p>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Ringkasan invoice">
                <x-card>
                    <p class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Total invoice</p>
                    <p class="mt-1 font-display text-2xl font-extrabold text-ink">{{ $invoices->count() }}</p>
                </x-card>

                <x-card>
                    <p class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Belum lunas</p>
                    <p class="mt-1 font-display text-2xl font-extrabold text-ink">{{ $openCount }}</p>
                </x-card>

                <x-card>
                    <p class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Sisa tagihan</p>
                    <p class="mt-1 font-display text-2xl font-extrabold text-ink">{{ \App\Support\Formatter::rupiah($outstanding) }}</p>
                </x-card>
            </section>

            <x-card title="Daftar invoice" description="Invoice terbaru muncul lebih dulu." padding="p-0">
                @if ($invoices->isEmpty())
                    <div class="px-5 py-12 text-center sm:px-6">
                        <p class="text-sm font-semibold text-ink">Belum ada invoice</p>
                        <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted">
                            Invoice yang diterbitkan untuk Anda akan muncul di halaman ini.
                        </p>
                    </div>
                @else
                    <ul class="divide-y divide-line/80">
                        @foreach ($invoices as $invoice)
                            <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold text-ink">{{ $invoice->invoice_number }}</p>
                                        <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                                    </div>

                                    <p class="mt-1 text-xs text-muted">
                                        Diterbitkan {{ $invoice->issue_date?->translatedFormat('d M Y') ?? '—' }}
                                        @if ($invoice->due_date)
                                            · Jatuh tempo {{ $invoice->due_date->translatedFormat('d M Y') }}
                                            @if ($invoice->status->isPayable() && $invoice->due_date->lt(today()))
                                                <span class="font-semibold text-danger">(telah jatuh tempo)</span>
                                            @endif
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                                    <div class="text-left sm:text-right">
                                        <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->total) }}</p>
                                        <p class="text-[0.6875rem] text-muted">
                                            Sisa {{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}
                                        </p>
                                    </div>

                                    <x-button :href="route('invoices.public.show', ['token' => $invoice->public_token])" variant="secondary" size="sm" icon="external-link" iconPosition="right">
                                        Lihat invoice
                                    </x-button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <footer class="border-t border-line pt-6 text-center text-xs leading-relaxed text-muted">
                <p>
                    Portal ini hanya menampilkan invoice untuk {{ $client->name }}.
                    Tautan bersifat rahasia dan hanya ditujukan untuk penerima.
                </p>
                <p class="mt-1">
                    Dikelola oleh {{ $client->workspace->name }} melalui UsahaFlow.
                </p>
            </footer>
        </main>
    </body>
</html>
