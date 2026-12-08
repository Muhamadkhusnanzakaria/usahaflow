@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'full' => false,
    'type' => 'button',
])

@php
    $base = 'inline-flex select-none items-center justify-center gap-2 whitespace-nowrap rounded-xl font-semibold transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-55';

    $variants = [
        'primary' => 'bg-brand text-brand-ink shadow-[0_12px_28px_-16px_var(--ui-brand)] hover:bg-brand-hover active:translate-y-px',
        'secondary' => 'border border-line bg-surface text-ink hover:border-line-strong hover:bg-surface-muted active:translate-y-px',
        'soft' => 'bg-brand-soft text-brand hover:brightness-[0.97] dark:hover:brightness-125',
        'ghost' => 'text-ink-soft hover:bg-surface-muted hover:text-ink',
        'danger' => 'bg-danger-solid text-white shadow-[0_12px_28px_-16px_var(--ui-danger-solid)] hover:brightness-95 active:translate-y-px',
    ];

    $sizes = [
        'sm' => 'h-9 px-3.5 text-xs',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-11 px-5 text-sm',
    ];

    $classes = trim(($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($full ? ' w-full' : ''));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$classes]) }}>
        @if ($icon && $iconPosition === 'left')
            <x-icon :name="$icon" class="size-4 shrink-0" />
        @endif

        {{ $slot }}

        @if ($icon && $iconPosition === 'right')
            <x-icon :name="$icon" class="size-4 shrink-0" />
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $base.' '.$classes]) }}>
        @if ($icon && $iconPosition === 'left')
            <x-icon :name="$icon" class="size-4 shrink-0" />
        @endif

        {{ $slot }}

        @if ($icon && $iconPosition === 'right')
            <x-icon :name="$icon" class="size-4 shrink-0" />
        @endif
    </button>
@endif
