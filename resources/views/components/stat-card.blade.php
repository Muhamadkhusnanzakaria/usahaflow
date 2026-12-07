@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'brand',
])

@php
    $tones = [
        'brand' => 'bg-brand-soft text-brand',
        'accent' => 'bg-accent-soft text-accent',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'neutral' => 'bg-surface-muted text-muted',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-surface p-5 shadow-card']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}</p>

        @if ($icon)
            <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $tones[$tone] ?? $tones['brand'] }}">
                <x-icon :name="$icon" class="size-4" />
            </span>
        @endif
    </div>

    <p class="mt-3 font-display text-xl font-bold tracking-tight text-ink">{{ $value }}</p>

    @if ($hint)
        <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ $hint }}</p>
    @endif
</div>
