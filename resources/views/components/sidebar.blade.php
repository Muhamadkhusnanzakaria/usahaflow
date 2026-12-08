@php
    $workspace = $currentWorkspace ?? null;
    $role = $currentWorkspaceRole ?? null;
    $workspaces = $userWorkspaces ?? collect();
    $user = auth()->user();

    $groups = [
        [
            'label' => 'Ruang kerja',
            'items' => [
                ['route' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'dashboard', 'active' => request()->routeIs('dashboard')],
                ['route' => 'clients.index', 'label' => 'Klien', 'icon' => 'users', 'active' => request()->routeIs('clients.*')],
                ['route' => 'projects.index', 'label' => 'Proyek', 'icon' => 'folder', 'active' => request()->routeIs('projects.*') || request()->routeIs('projects.tasks.*')],
                ['route' => 'tasks.index', 'label' => 'Tugas', 'icon' => 'clipboard', 'active' => request()->routeIs('tasks.*')],
            ],
        ],
        [
            'label' => 'Modul bisnis',
            'items' => [
                ['route' => 'sales.index', 'label' => 'Penjualan', 'icon' => 'receipt', 'active' => request()->routeIs('sales.*')],
                ['route' => 'invoices.index', 'label' => 'Invoice', 'icon' => 'receipt', 'active' => request()->routeIs('invoices.*') || request()->routeIs('payments.*')],
                ['route' => 'products.index', 'label' => 'Produk & stok', 'icon' => 'box', 'active' => request()->routeIs('products.*')],
                ['route' => 'expenses.index', 'label' => 'Pengeluaran', 'icon' => 'wallet', 'active' => request()->routeIs('expenses.*')],
                ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'chart', 'active' => request()->routeIs('reports.*')],
            ],
        ],
        [
            'label' => 'Sistem',
            'items' => [
                ['route' => 'billing.show', 'label' => 'Langganan', 'icon' => 'wallet', 'active' => request()->routeIs('billing.*')],
                ['route' => 'design-system', 'label' => 'Design System', 'icon' => 'palette', 'active' => request()->routeIs('design-system')],
                ['route' => 'settings.show', 'label' => 'Pengaturan', 'icon' => 'settings', 'active' => request()->routeIs('settings.*')],
                ['route' => 'account.security.show', 'label' => 'Keamanan akun', 'icon' => 'shield', 'active' => request()->routeIs('account.security.*')],
            ],
        ],
    ];

    if ($role !== null && ! $role->canManageWorkspace()) {
        $groups[2]['items'] = array_values(array_filter(
            $groups[2]['items'],
            fn (array $item): bool => $item['route'] !== 'settings.show',
        ));
    }

    if ($user?->isPlatformAdmin()) {
        $groups[2]['items'][] = [
            'route' => 'platform.dashboard',
            'label' => 'Platform',
            'icon' => 'shield',
            'active' => request()->routeIs('platform.*'),
        ];
    }
@endphp

<div class="flex h-full flex-col gap-5 overflow-y-auto p-4">
    <div class="flex items-center justify-between gap-2 px-1 pt-1">
        <x-logo />

        <button
            type="button"
            data-sidebar-close
            class="inline-flex size-8 items-center justify-center rounded-lg text-muted transition hover:bg-surface-muted hover:text-ink lg:hidden"
            x-on:click="$dispatch('sidebar-close')"
            aria-label="Tutup navigasi"
        >
            <x-icon name="x" class="size-4.5" />
        </button>
    </div>

    <div class="rounded-2xl border border-line bg-surface-muted/60 p-3">
        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Workspace aktif</p>

        <div class="mt-2.5 flex items-center gap-2.5">
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                <x-icon name="layers" class="size-4" />
            </span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-ink">{{ $workspace?->name ?? 'Belum ada workspace' }}</p>
                <p class="text-[0.6875rem] text-muted">{{ $role?->label() ?? 'Menunggu konteks' }}</p>
            </div>

            @if (isset($currentPlan))
                <x-badge :variant="$currentPlan->isFree() ? 'neutral' : 'brand'">{{ $currentPlan->name }}</x-badge>
            @endif
        </div>

        @if ($workspaces->count() > 1)
            <details class="group mt-3 border-t border-line/80 pt-2.5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-lg px-1 py-1 text-[0.6875rem] font-semibold text-ink-soft transition hover:text-brand">
                    Ganti workspace
                    <x-icon name="chevron-down" class="size-3.5 transition group-open:rotate-180" />
                </summary>

                <div class="mt-1.5 space-y-1">
                    @foreach ($workspaces as $item)
                        @if ($item->getKey() !== $workspace?->getKey())
                            <form method="POST" action="{{ route('workspaces.switch', $item) }}">
                                @csrf

                                <button
                                    type="submit"
                                    class="flex w-full items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left text-xs text-ink-soft transition hover:bg-surface hover:text-ink"
                                >
                                    <span class="truncate">{{ $item->name }}</span>
                                    <span class="shrink-0 text-[0.625rem] text-muted">
                                        {{ \App\Enums\WorkspaceRole::tryFrom($item->pivot->role)?->label() }}
                                    </span>
                                </button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </details>
        @endif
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
                            :active="$item['active']"
                        >
                            {{ $item['label'] }}
                        </x-nav-link>
                    @else
                        <x-nav-link :icon="$item['icon']" :badge="$item['badge']" locked>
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
            <p class="text-xs font-semibold text-ink">MVP — Aktif</p>
        </div>

        <p class="mt-1.5 text-[0.6875rem] leading-relaxed text-muted">
            Dashboard dan laporan langsung: pendapatan, piutang, jatuh tempo, proyek aktif, dan tugas
            mendatang dihitung dari data nyata workspace.
        </p>

        <a href="{{ route('design-system') }}" class="mt-2.5 inline-flex items-center gap-1 text-[0.6875rem] font-semibold text-brand hover:underline">
            Lihat design system
            <x-icon name="arrow-right" class="size-3" />
        </a>
    </div>

    @if ($user)
        <div class="rounded-2xl border border-line bg-surface p-3.5">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-soft text-xs font-bold text-brand">
                    {{ collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-ink">{{ $user->name }}</p>
                    <p class="truncate text-[0.6875rem] text-muted">{{ $user->email }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-between gap-2 border-t border-line/80 pt-2.5">
                <x-badge variant="brand">{{ $role?->label() ?? 'Anggota' }}</x-badge>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="inline-flex items-center gap-1 text-[0.6875rem] font-semibold text-muted transition hover:text-danger">
                        <x-icon name="logout" class="size-3.5" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
