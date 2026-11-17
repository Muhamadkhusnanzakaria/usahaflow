@props([
    'href' => '#',
    'icon' => null,
    'active' => false,
    'locked' => false,
    'badge' => null,
])

@php
    $classes = 'group flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition duration-150';

    $state = $active
        ? 'bg-brand-soft text-brand shadow-[inset_0_0_0_1px_color-mix(in_srgb,var(--ui-brand)_22%,transparent)]'
        : 'text-ink-soft hover:bg-surface-muted hover:text-ink';
@endphp

@if ($locked)
    <span
        {{ $attributes->merge(['class' => $classes.' cursor-not-allowed text-muted/80', 'aria-disabled' => 'true']) }}
        title="Tersedia pada fase berikutnya"
    >
        @if ($icon)
            <x-icon :name="$icon" class="size-4.5 shrink-0 opacity-70" />
        @endif

        <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>

        <x-badge variant="outline" class="!px-1.5 !py-0.5 !text-[0.625rem]">{{ $badge ?? 'Fase 4' }}</x-badge>
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes.' '.$state]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="size-4.5 shrink-0" />
        @endif

        <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>

        @if ($badge)
            <x-badge variant="outline" class="!px-1.5 !py-0.5 !text-[0.625rem]">{{ $badge }}</x-badge>
        @endif
    </a>
@endif
