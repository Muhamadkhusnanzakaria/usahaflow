@props(['period', 'action'])

@php
    $presets = \App\Support\ReportPeriod::presetOptions();
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-surface p-3.5 shadow-card']) }}>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-start gap-2.5">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                <x-icon name="calendar" class="size-4" />
            </span>

            <div>
                <p class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Periode laporan</p>
                <p class="text-sm font-semibold text-ink">{{ $period->label() }}</p>
                <p class="text-[0.6875rem] text-muted">{{ $period->rangeLabel() }}</p>
            </div>
        </div>

        <nav class="flex flex-wrap gap-1.5" aria-label="Filter periode">
            @foreach ($presets as $key => $label)
                <a
                    href="{{ $action.'?'.http_build_query(['period' => $key]) }}"
                    @class([
                        'inline-flex items-center rounded-lg border px-2.5 py-1.5 text-[0.6875rem] font-semibold transition',
                        'border-transparent bg-brand-soft text-brand' => $period->key === $key,
                        'border-line text-muted hover:border-brand/40 hover:text-ink' => $period->key !== $key,
                    ])
                    @if ($period->key === $key) aria-current="true" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    <details class="group mt-3 border-t border-line/80 pt-2.5" @if ($period->isCustom()) open @endif>
        <summary class="flex w-fit cursor-pointer list-none items-center gap-1.5 text-[0.6875rem] font-semibold text-muted transition hover:text-ink">
            Rentang khusus
            <x-icon name="chevron-down" class="size-3.5 transition group-open:rotate-180" />
        </summary>

        <form method="GET" action="{{ $action }}" class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:items-end">
            <input type="hidden" name="period" value="custom">

            <label class="flex flex-col gap-1 text-[0.625rem] font-semibold uppercase tracking-[0.12em] text-muted">
                Dari
                <input
                    type="date"
                    name="from"
                    value="{{ $period->isCustom() ? $period->from?->toDateString() : '' }}"
                    required
                    class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-ring/40"
                >
            </label>

            <label class="flex flex-col gap-1 text-[0.625rem] font-semibold uppercase tracking-[0.12em] text-muted">
                Sampai
                <input
                    type="date"
                    name="to"
                    value="{{ $period->isCustom() ? $period->to?->toDateString() : '' }}"
                    required
                    class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-ring/40"
                >
            </label>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand px-3 py-2 text-[0.6875rem] font-semibold text-brand-ink transition hover:bg-brand-hover"
            >
                Terapkan
            </button>
        </form>
    </details>

    <p class="mt-2.5 text-[0.625rem] leading-relaxed text-muted">
        Filter tanggal berlaku untuk pendapatan, jumlah pembayaran, tren, dan peringkat klien.
        Piutang, jatuh tempo, klien, dan proyek ditampilkan sebagai kondisi saat ini.
    </p>
</div>
