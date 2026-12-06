@props(['title' => 'UsahaFlow'])

@php
    $user = auth()->user();
    $workspace = $currentWorkspace ?? null;
    $role = $currentWorkspaceRole ?? null;
    $initials = $user
        ? collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('')
        : '';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="UsahaFlow — ruang kerja operasional usaha: penjualan, keuangan, dan inventori dalam satu platform.">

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

        <div
            class="min-h-dvh lg:grid lg:grid-cols-[17.5rem_minmax(0,1fr)]"
            x-data="{
                openSidebar() {
                    $store.ui.openSidebar();
                    this.$nextTick(() => this.$refs.drawerPanel?.querySelector('[data-sidebar-close]')?.focus());
                },
                closeSidebar() {
                    $store.ui.closeSidebar();
                    this.$nextTick(() => this.$refs.sidebarToggle?.focus());
                },
            }"
            x-on:resize.window.debounce.200ms="if (window.innerWidth >= 1024) closeSidebar()"
            x-on:sidebar-close.window="closeSidebar()"
        >
            <aside
                class="sticky top-0 hidden h-dvh border-r border-line bg-surface/70 backdrop-blur-xl lg:block"
                x-bind:inert="$store.ui.sidebarOpen ? '' : null"
            >
                <x-sidebar />
            </aside>

            {{-- Mobile navigation drawer --}}
            <div
                id="mobile-navigation"
                x-cloak
                x-ref="drawerPanel"
                x-show="$store.ui.sidebarOpen"
                class="fixed inset-0 z-50 lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Navigasi utama"
                x-on:keydown.escape.window="closeSidebar()"
            >
                <div
                    class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"
                    x-show="$store.ui.sidebarOpen"
                    x-transition.opacity.duration.200ms
                    x-on:click="closeSidebar()"
                ></div>

                <aside
                    class="absolute inset-y-0 left-0 w-72 max-w-[85%] border-r border-line bg-surface shadow-pop"
                    x-show="$store.ui.sidebarOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                >
                    <x-sidebar />
                </aside>
            </div>

            <div class="flex min-h-dvh flex-col" x-bind:inert="$store.ui.sidebarOpen ? '' : null">
                <header class="sticky top-0 z-30 border-b border-line bg-canvas/85 backdrop-blur-xl">
                    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <button
                            type="button"
                            x-ref="sidebarToggle"
                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-line bg-surface text-ink-soft transition hover:bg-surface-muted hover:text-ink lg:hidden"
                            x-on:click="openSidebar()"
                            aria-label="Buka navigasi"
                            aria-controls="mobile-navigation"
                            x-bind:aria-expanded="$store.ui.sidebarOpen ? 'true' : 'false'"
                        >
                            <x-icon name="menu" class="size-5" />
                        </button>

                        <div class="min-w-0 flex-1">
                            <p class="hidden text-[0.625rem] font-semibold uppercase tracking-[0.18em] text-muted sm:block">
                                UsahaFlow / {{ $workspace?->name ?? 'Workspace' }}
                            </p>
                            <p class="truncate text-sm font-semibold text-ink">{{ $title }}</p>
                        </div>

                        @if ($user && $user->hasVerifiedEmail())
                            <span class="hidden md:inline-flex">
                                <x-badge variant="success" dot>Terverifikasi</x-badge>
                            </span>
                        @elseif ($user)
                            <a href="{{ route('verification.notice') }}" class="hidden md:inline-flex">
                                <x-badge variant="warning" dot>Verifikasi email</x-badge>
                            </a>
                        @endif

                        <x-theme-toggle />

                        <a
                            href="{{ route('account.security.show') }}"
                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-line bg-surface text-ink-soft transition hover:bg-surface-muted hover:text-ink"
                            aria-label="Keamanan akun"
                            title="Keamanan akun"
                        >
                            <x-icon name="shield" class="size-5" />
                        </a>

                        <div class="hidden items-center gap-2.5 border-l border-line pl-3 xl:flex">
                            <span class="inline-flex size-8 items-center justify-center rounded-full bg-brand-soft text-xs font-bold text-brand">
                                {{ $initials }}
                            </span>
                            <div class="leading-tight">
                                <p class="max-w-[10rem] truncate text-xs font-semibold text-ink">{{ $user?->name }}</p>
                                <p class="text-[0.6875rem] text-muted">{{ $role?->label() ?? 'Anggota' }}</p>
                            </div>
                        </div>
                    </div>
                </header>

                <main id="konten" class="flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    @if (session('status'))
                        <div class="mx-auto mb-5 w-full max-w-6xl">
                            <x-alert variant="success">{{ session('status') }}</x-alert>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mx-auto mb-5 w-full max-w-6xl">
                            <x-alert variant="danger">{{ $errors->first() }}</x-alert>
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                <footer class="border-t border-line px-4 py-5 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-2 text-[0.6875rem] text-muted sm:flex-row sm:items-center sm:justify-between">
                        <p>UsahaFlow — platform operasional usaha.</p>
                        <p class="flex flex-wrap items-center gap-3 font-medium">
                            <a href="{{ route('privacy') }}" class="transition hover:text-brand">Kebijakan privasi</a>
                            <a href="{{ route('terms') }}" class="transition hover:text-brand">Syarat &amp; ketentuan</a>
                            <a href="{{ route('refund') }}" class="transition hover:text-brand">Pengembalian</a>
                        </p>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
