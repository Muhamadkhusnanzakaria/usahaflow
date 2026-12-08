@props([
    'title' => 'Masuk',
    'heading' => null,
    'subheading' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Masuk ke UsahaFlow — ruang kerja operasional untuk penjualan, keuangan, dan inventori.">

        <title>{{ $title }} · {{ config('app.name', 'UsahaFlow') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        {{-- Resolve the stored theme before first paint to prevent a flash of the wrong palette. --}}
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

        <div class="min-h-dvh lg:grid lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
            {{-- Brand panel --}}
            <section class="relative hidden overflow-hidden bg-[#0B1020] p-10 text-white lg:flex lg:flex-col xl:p-14">
                <div class="pointer-events-none absolute inset-0 app-backdrop opacity-80" aria-hidden="true"></div>
                <div class="pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" style="background-image: linear-gradient(to right, rgba(148,163,184,0.08) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,0.08) 1px, transparent 1px); background-size: 2.5rem 2.5rem;"></div>

                <div class="relative flex items-center gap-2.5">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl shadow-[0_10px_24px_-14px_var(--ui-brand)] ring-1 ring-white/10">
                        <svg class="h-full w-full" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="uf-auth-mark" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#4F46E5" />
                                    <stop offset="1" stop-color="#8B5CF6" />
                                </linearGradient>
                            </defs>
                            <rect width="40" height="40" rx="11" fill="url(#uf-auth-mark)" />
                            <path d="M12 27.25V16.5a3.25 3.25 0 0 1 5.63-2.22L22.5 19.5" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M28 12.75V23.5a3.25 3.25 0 0 1-5.63 2.22L17.5 20.5" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" opacity=".72" />
                        </svg>
                    </span>
                    <span class="font-display text-lg font-extrabold tracking-tight">
                        Usaha<span class="text-accent-on-dark">Flow</span>
                    </span>
                </div>

                <div class="relative my-auto max-w-lg py-12">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[0.6875rem] font-semibold tracking-wide text-white/75">
                        <span class="size-1.5 rounded-full bg-success"></span>
                        MVP · Klien, proyek &amp; invoice
                    </span>

                    <h2 class="mt-5 font-display text-4xl font-extrabold leading-[1.12] tracking-tight xl:text-[2.75rem]">
                        Satu ruang kerja untuk seluruh alur usaha.
                    </h2>

                    <p class="mt-4 max-w-md text-sm leading-relaxed text-white/65">
                        Kelola pelanggan, penjualan, keuangan, dan inventori dalam satu platform yang tenang,
                        aman, dan terisolasi per workspace.
                    </p>

                    <ul class="mt-8 space-y-4">
                        @foreach ([
                            ['icon' => 'users', 'title' => 'Data pelanggan per workspace', 'body' => 'Setiap workspace hanya melihat datanya sendiri.'],
                            ['icon' => 'shield', 'title' => 'Akses berbasis peran', 'body' => 'Pemilik, admin, dan anggota bekerja sesuai kewenangannya.'],
                            ['icon' => 'layers', 'title' => 'Siap tumbuh bersama tim', 'body' => 'Undang anggota dan berpindah workspace tanpa kebocoran data.'],
                        ] as $feature)
                            <li class="flex gap-3">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-accent-on-dark">
                                    <x-icon :name="$feature['icon']" class="size-4.5" />
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-white">{{ $feature['title'] }}</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-white/55">{{ $feature['body'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative flex items-center justify-between border-t border-white/10 pt-5 text-[0.6875rem] text-white/45">
                    <p>Dirancang untuk UMKM Indonesia.</p>
                    <p class="font-medium">Ruang kerja operasional UMKM</p>
                </div>
            </section>

            {{-- Form panel --}}
            <main class="flex min-h-dvh flex-col">
                <header class="flex items-center justify-between gap-3 px-5 py-5 sm:px-8">
                    <x-logo :href="route('login')" />

                    <x-theme-toggle />
                </header>

                <div id="konten" class="flex flex-1 items-center justify-center px-5 py-8 sm:px-8">
                    <div class="w-full max-w-md">
                        <div class="mb-6">
                            <p class="text-[0.625rem] font-semibold uppercase tracking-[0.18em] text-brand">UsahaFlow</p>

                            <h1 class="mt-2 font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                                {{ $heading ?? $title }}
                            </h1>

                            @if ($subheading)
                                <p class="mt-2 text-sm leading-relaxed text-muted">{{ $subheading }}</p>
                            @endif
                        </div>

                        {{ $slot }}
                    </div>
                </div>

                <footer class="px-5 py-5 text-center text-[0.6875rem] text-muted sm:px-8">
                    <p class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                        <span>UsahaFlow · Platform operasional usaha</span>
                        <a href="{{ route('privacy') }}" class="font-semibold text-brand transition hover:underline">Kebijakan privasi</a>
                        <a href="{{ route('terms') }}" class="font-semibold text-brand transition hover:underline">Syarat &amp; ketentuan</a>
                        <a href="{{ route('refund') }}" class="font-semibold text-brand transition hover:underline">Pengembalian</a>
                    </p>
                </footer>
            </main>
        </div>
    </body>
</html>
