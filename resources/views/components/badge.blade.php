@props(['variant' => 'neutral', 'dot' => false, 'icon' => null])

@php
    $variants = [
        'neutral' => 'border-line bg-surface-muted text-ink-soft',
        'brand' => 'border-transparent bg-brand-soft text-brand',
        'accent' => 'border-transparent bg-accent-soft text-accent',
        'success' => 'border-transparent bg-success-soft text-success',
        'warning' => 'border-transparent bg-warning-soft text-warning',
        'danger' => 'border-transparent bg-danger-soft text-danger',
        'outline' => 'border-line bg-transparent text-muted',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[0.6875rem] font-semibold tracking-wide '.($variants[$variant] ?? $variants['neutral'])]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full bg-current"></span>
    @endif

    @if ($icon)
        <x-icon :name="$icon" class="size-3.5" />
    @endif

    {{ $slot }}
</span>
