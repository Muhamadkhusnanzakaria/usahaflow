@props(['label' => null])

@php
    $options = [
        ['value' => 'system', 'icon' => 'monitor', 'label' => 'Sistem'],
        ['value' => 'light', 'icon' => 'sun', 'label' => 'Terang'],
        ['value' => 'dark', 'icon' => 'moon', 'label' => 'Gelap'],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-1.5']) }}>
    @if ($label)
        <span class="hidden text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted xl:inline">{{ $label }}</span>
    @endif

    {{-- Segmented control: visible from small screens up. --}}
    <div class="hidden items-center gap-0.5 rounded-xl border border-line bg-surface-muted p-1 sm:inline-flex" role="group" aria-label="Pilih tema tampilan">
        @foreach ($options as $option)
            <button
                type="button"
                class="theme-option inline-flex size-7 items-center justify-center rounded-lg text-muted transition hover:text-ink"
                data-pref="{{ $option['value'] }}"
                x-on:click="$store.theme.set('{{ $option['value'] }}')"
                x-bind:aria-pressed="$store.theme.preference === '{{ $option['value'] }}' ? 'true' : 'false'"
                title="Tema {{ strtolower($option['label']) }}"
            >
                <x-icon :name="$option['icon']" class="size-4" />
                <span class="sr-only">Tema {{ $option['label'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Compact cycle button below the sm breakpoint. --}}
    <button
        type="button"
        class="inline-flex size-9 items-center justify-center rounded-xl border border-line bg-surface text-ink-soft transition hover:bg-surface-muted hover:text-ink sm:hidden"
        x-on:click="$store.theme.cycle()"
        x-bind:title="'Tema: ' + $store.theme.labels[$store.theme.preference] + ' (klik untuk ganti)'"
        aria-label="Ganti tema tampilan"
    >
        @foreach ($options as $option)
            <span class="theme-pref-icon" data-pref="{{ $option['value'] }}">
                <x-icon :name="$option['icon']" class="size-4.5" />
            </span>
        @endforeach
    </button>
</div>
