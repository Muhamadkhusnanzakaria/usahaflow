@props(['variant' => 'info'])

@php
    $tones = [
        'info' => ['border-brand/20 bg-brand-soft text-brand', 'info'],
        'success' => ['border-success/25 bg-success-soft text-success', 'check-circle'],
        'warning' => ['border-warning/25 bg-warning-soft text-warning', 'alert'],
        'danger' => ['border-danger/25 bg-danger-soft text-danger', 'alert'],
    ];

    [$tone, $icon] = $tones[$variant] ?? $tones['info'];

    $role = in_array($variant, ['warning', 'danger'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" aria-live="{{ $role === 'alert' ? 'assertive' : 'polite' }}" {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-xl border px-3.5 py-3 text-xs font-medium leading-relaxed '.$tone]) }}>
    <x-icon :name="$icon" class="mt-0.5 size-4 shrink-0" />

    <div class="min-w-0 flex-1 [&_a]:font-semibold [&_a]:underline">
        {{ $slot }}
    </div>
</div>
