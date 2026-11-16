@props(['href' => null, 'showWordmark' => true, 'size' => 'md'])

@php
    $gradientId = 'uf-mark-'.uniqid();
    $markSize = ['sm' => 'size-8', 'md' => 'size-9', 'lg' => 'size-11'][$size] ?? 'size-9';
@endphp

<a href="{{ $href ?? route('dashboard') }}" {{ $attributes->merge(['class' => 'group inline-flex items-center gap-2.5']) }}>
    <span class="inline-flex {{ $markSize }} items-center justify-center rounded-xl shadow-[0_10px_24px_-14px_var(--ui-brand)] ring-1 ring-black/5 transition group-hover:scale-[1.03] dark:ring-white/10">
        <svg class="h-full w-full" viewBox="0 0 40 40" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#4F46E5" />
                    <stop offset="1" stop-color="#8B5CF6" />
                </linearGradient>
            </defs>
            <rect width="40" height="40" rx="11" fill="url(#{{ $gradientId }})" />
            <path d="M12 27.25V16.5a3.25 3.25 0 0 1 5.63-2.22L22.5 19.5" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M28 12.75V23.5a3.25 3.25 0 0 1-5.63 2.22L17.5 20.5" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" opacity=".72" />
        </svg>
    </span>

    @if ($showWordmark)
        <span class="font-display text-[1.05rem] font-extrabold tracking-tight text-ink">
            Usaha<span class="text-brand">Flow</span>
        </span>
    @endif
</a>
