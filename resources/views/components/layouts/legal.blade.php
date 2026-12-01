@props([
    'title',
    'description',
    'heading',
    'updated' => '1 Desember 2026',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="{{ $description }}">

        <title>{{ $title }} · {{ config('app.name', 'UsahaFlow') }}</title>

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
            <div class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <x-logo :href="auth()->check() ? route('dashboard') : route('login')" />

                <div class="flex items-center gap-4 text-xs font-semibold">
                    <a href="{{ route('privacy') }}" class="text-muted transition hover:text-brand">Privasi</a>
                    <a href="{{ route('terms') }}" class="text-muted transition hover:text-brand">Syarat</a>
                    <a href="{{ route('refund') }}" class="text-muted transition hover:text-brand">Pengembalian</a>

                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="text-brand transition hover:underline">
                        {{ auth()->check() ? 'Dashboard' : 'Masuk' }}
                    </a>
                </div>
            </div>
        </header>

        <main id="konten" class="mx-auto w-full max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
            <p class="text-[0.625rem] font-semibold uppercase tracking-[0.18em] text-brand">Legal</p>

            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $heading }}</h1>

            <p class="mt-3 text-sm leading-relaxed text-muted">Terakhir diperbarui: {{ $updated }}.</p>

            <div class="mt-6">
                <x-alert variant="info">
                    Dokumen ini adalah draf operasional. Sebelum peluncuran komersial, tinjau kembali bersama
                    penasihat hukum agar sesuai peraturan yang berlaku di wilayah operasi Anda.
                </x-alert>
            </div>

            <article class="mt-8 space-y-8 text-sm leading-relaxed text-ink-soft">
                {{ $slot }}
            </article>

            <footer class="mt-12 border-t border-line pt-6 text-xs text-muted">
                <p>
                    UsahaFlow — platform operasional usaha.
                    <a href="{{ route('privacy') }}" class="font-semibold text-brand hover:underline">Kebijakan privasi</a>
                    ·
                    <a href="{{ route('refund') }}" class="font-semibold text-brand hover:underline">Kebijakan pengembalian</a>
                </p>
            </footer>
        </main>
    </body>
</html>
