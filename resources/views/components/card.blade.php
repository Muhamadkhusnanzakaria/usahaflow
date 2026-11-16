@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-5 sm:p-6',
    'tone' => 'default',
])

@php
    $tones = [
        'default' => 'border-line bg-surface',
        'muted' => 'border-line bg-surface-muted',
        'brand' => 'border-brand/25 bg-brand-soft',
    ];
@endphp

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border shadow-card '.($tones[$tone] ?? $tones['default'])]) }}>
    @if ($title || $description || isset($header))
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-semibold tracking-tight text-ink">{{ $title }}</h2>
                @endif

                @if ($description)
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ $description }}</p>
                @endif
            </div>

            @isset($header)
                <div class="shrink-0">{{ $header }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="border-t border-line/80 bg-surface-muted/60 px-5 py-3.5 sm:px-6">
            {{ $footer }}
        </footer>
    @endisset
</section>
