@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
    'icon' => null,
])

@php
    $id = $attributes->get('id') ?? $name;
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
    $hasError = filled($error);

    $control = 'block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition placeholder:text-muted/80 focus:outline-none focus:ring-2 focus:ring-ring/40';

    $state = $hasError
        ? 'border-danger focus:border-danger focus:ring-danger/30'
        : 'border-line hover:border-line-strong focus:border-brand';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-semibold text-ink-soft">{{ $label }}</label>
    @endif

    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
        @endif

        <input
            type="{{ $type }}"
            @if ($id) id="{{ $id }}" @endif
            @if ($name) name="{{ $name }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id', 'name'])->merge(['class' => $control.' '.$state.($icon ? ' pl-9' : '')]) }}
        />
    </div>

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1 text-xs font-medium text-danger">
            <x-icon name="alert" class="size-3.5 shrink-0" />
            {{ $error }}
        </p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-relaxed text-muted">{{ $hint }}</p>
    @endif
</div>
