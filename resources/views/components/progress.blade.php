@props([
    'value' => 0,
    'tone' => 'brand',
    'size' => 'h-1.5',
])

@php
    $tones = [
        'brand' => 'bg-brand',
        'success' => 'bg-success',
        'warning' => 'bg-warning',
    ];

    $percent = max(0, min(100, (int) $value));
@endphp

<div class="w-full" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
    <div class="{{ $size }} w-full overflow-hidden rounded-full bg-line/80">
        <div class="h-full rounded-full transition-all {{ $tones[$tone] ?? 'bg-brand' }}" style="width: {{ $percent }}%"></div>
    </div>

    {{ $slot }}
</div>
