@php
    $items = [
        ['route' => 'platform.dashboard', 'label' => 'Ringkasan', 'icon' => 'dashboard'],
        ['route' => 'platform.workspaces.index', 'label' => 'Workspace', 'icon' => 'building'],
        ['route' => 'platform.invoices.index', 'label' => 'Invoice platform', 'icon' => 'receipt'],
        ['route' => 'platform.requests.index', 'label' => 'Permintaan paket', 'icon' => 'mail'],
    ];
@endphp

<nav class="flex flex-wrap gap-1 rounded-xl border border-line bg-surface p-1" aria-label="Navigasi platform">
    @foreach ($items as $item)
        <a
            href="{{ route($item['route']) }}"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition {{ request()->routeIs($item['route']) ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-surface-muted hover:text-ink' }}"
            @if (request()->routeIs($item['route'])) aria-current="page" @endif
        >
            <x-icon :name="$item['icon']" class="size-4" />
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
