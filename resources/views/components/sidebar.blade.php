@php
    $groups = [
        [
            'label' => 'Ruang kerja',
            'items' => [
                ['route' => 'dashboard', 'label' => 'Ringkasan Fondasi', 'icon' => 'dashboard'],
                ['route' => 'design-system', 'label' => 'Design System', 'icon' => 'palette'],
            ],
        ],
        [
            'label' => 'Modul bisnis',
            'items' => [
                ['label' => 'Penjualan', 'icon' => 'box'],
                ['label' => 'Keuangan', 'icon' => 'zap'],
                ['label' => 'Inventori', 'icon' => 'layers'],
                ['label' => 'Pelanggan', 'icon' => 'users'],
            ],
        ],
        [
            'label' => 'Sistem',
            'items' => [
                ['label' => 'Pengaturan', 'icon' => 'settings'],
                ['label' => 'Keamanan & peran', 'icon' => 'shield'],
            ],
        ],
    ];
@endphp

<div class="flex h-full flex-col gap-5 overflow-y-auto p-4">
    <div class="flex items-center justify-between gap-2 px-1 pt-1">
        <x-logo />

        <button
            type="button"
            class="inline-flex size-8 items-center justify-center rounded-lg text-muted transition hover:bg-surface-muted hover:text-ink lg:hidden"
            x-on:click="$store.ui.closeSidebar()"
            aria-label="Tutup navigasi"
        >
            <x-icon name="x" class="size-4.5" />
        </button>
    </div>

    <div class="rounded-2xl border border-line bg-surface-muted/60 p-3">
        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Workspace</p>

        <div class="mt-2.5 flex items-center gap-2.5">
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                <x-icon name="layers" class="size-4" />
            </span>

            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-ink">Belum ada workspace</p>
                <p class="text-[0.6875rem] text-muted">Aktif pada Fase 2</p>
            </div>
        </div>
    </div>

    <nav class="flex-1 space-y-5" x-on:click="$store.ui.closeSidebar()" aria-label="Navigasi utama">
        @foreach ($groups as $group)
            <div class="space-y-1">
                <p class="px-3 pb-1 text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">{{ $group['label'] }}</p>

                @foreach ($group['items'] as $item)
                    @if (isset($item['route']))
                        <x-nav-link
                            :href="route($item['route'])"
                            :icon="$item['icon']"
                            :active="request()->routeIs($item['route'])"
                        >
                            {{ $item['label'] }}
                        </x-nav-link>
                    @else
                        <x-nav-link :icon="$item['icon']" locked>
                            {{ $item['label'] }}
                        </x-nav-link>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="rounded-2xl border border-line bg-surface p-3.5">
        <div class="flex items-center gap-2">
            <span class="size-2 rounded-full bg-success"></span>
            <p class="text-xs font-semibold text-ink">Fase 1 — Fondasi</p>
        </div>

        <p class="mt-1.5 text-[0.6875rem] leading-relaxed text-muted">
            Struktur aplikasi, database, dan design system. Modul bisnis menyusul setelah pengujian fase ini lolos.
        </p>

        <a href="{{ route('design-system') }}" class="mt-2.5 inline-flex items-center gap-1 text-[0.6875rem] font-semibold text-brand hover:underline">
            Lihat design system
            <x-icon name="arrow-right" class="size-3" />
        </a>
    </div>
</div>
