@php
    $initials = fn (string $name): string => collect(explode(' ', $name))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $hasFilters = $search !== '' || $type !== null;
@endphp

<x-layouts.app :title="'Klien'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Klien</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Semua klien di bawah ini terikat ke workspace aktif. Workspace lain tidak dapat melihat,
                    mengubah, atau menghapus datanya.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @can('import', \App\Models\Client::class)
                    <x-button :href="route('clients.import.create')" variant="secondary" icon="archive">
                        Impor
                    </x-button>
                @endcan

                <x-button :href="route('clients.create')" icon="plus">
                    Tambah klien
                </x-button>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Klien aktif"
                :value="$activeCount"
                :hint="'Di '.$currentWorkspace->name"
                icon="users"
                tone="brand"
            />

            <x-stat-card
                label="Diarsipkan"
                :value="$archivedCount"
                hint="Tetap tersimpan, tidak hilang"
                icon="layers"
                tone="accent"
            />

            <x-stat-card
                label="Peran Anda"
                :value="$currentWorkspaceRole?->label() ?? 'Anggota'"
                :hint="$currentWorkspaceRole?->canDeleteClients() ? 'Dapat menghapus klien' : 'Tidak dapat menghapus klien'"
                icon="shield"
                tone="neutral"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-1 rounded-xl bg-surface-muted/70 p-1">
                        <a
                            href="{{ route('clients.index', array_filter(['q' => $search, 'type' => $type?->value])) }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\ClientStatus::Active ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink' }}"
                            aria-current="{{ $status === \App\Enums\ClientStatus::Active ? 'page' : 'false' }}"
                        >
                            Aktif
                            <span class="ml-1 text-[0.625rem] text-muted">{{ $activeCount }}</span>
                        </a>

                        <a
                            href="{{ route('clients.index', ['status' => 'archived', ...array_filter(['q' => $search, 'type' => $type?->value])]) }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === \App\Enums\ClientStatus::Archived ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink' }}"
                            aria-current="{{ $status === \App\Enums\ClientStatus::Archived ? 'page' : 'false' }}"
                        >
                            Diarsipkan
                            <span class="ml-1 text-[0.625rem] text-muted">{{ $archivedCount }}</span>
                        </a>
                    </div>

                    <x-badge variant="neutral">{{ $clients->total() }} klien</x-badge>
                </div>

                <form method="GET" action="{{ route('clients.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    @if ($status === \App\Enums\ClientStatus::Archived)
                        <input type="hidden" name="status" value="archived">
                    @endif

                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama, email, atau perusahaan..."
                            aria-label="Cari klien"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="type"
                        aria-label="Filter tipe klien"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua tipe</option>
                        <option value="individual" @selected($type === \App\Enums\ClientType::Individual)>Individu</option>
                        <option value="company" @selected($type === \App\Enums\ClientType::Company)>Perusahaan</option>
                    </select>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($hasFilters)
                        <x-button
                            :href="route('clients.index', $status === \App\Enums\ClientStatus::Archived ? ['status' => 'archived'] : [])"
                            variant="ghost" size="sm" icon="x"
                        >
                            Reset
                        </x-button>
                    @endif
                </form>
            </div>

            @if ($clients->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="users" class="size-6" />
                    </span>

                    @if ($hasFilters)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada klien yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tidak ada klien yang cocok dengan pencarian atau filter saat ini. Coba kata kunci lain
                            atau reset filter.
                        </p>

                        <x-button :href="route('clients.index', $status === \App\Enums\ClientStatus::Archived ? ['status' => 'archived'] : [])" class="mt-5" variant="secondary" icon="refresh">
                            Reset pencarian
                        </x-button>
                    @elseif ($status === \App\Enums\ClientStatus::Archived)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada klien yang diarsipkan</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Klien yang diarsipkan tetap tersimpan di sini beserta riwayatnya, dan dapat dipulihkan
                            kapan saja.
                        </p>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada klien</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tambahkan klien pertama untuk workspace ini. Data langsung tersimpan dan tetap terisolasi
                            dari workspace lain.
                        </p>

                        <x-button :href="route('clients.create')" class="mt-5" icon="plus">
                            Tambah klien pertama
                        </x-button>
                    @endif
                </div>
            @else
                <div class="relative hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-line text-left">
                        <caption class="sr-only">Daftar klien</caption>
                        <thead class="bg-surface-muted/60">
                            <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                <th scope="col" class="px-5 py-3 sm:px-6">Klien</th>
                                <th scope="col" class="px-5 py-3">Kontak</th>
                                <th scope="col" class="px-5 py-3">Tipe</th>
                                <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($clients as $client)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <div class="flex items-center gap-2.5">
                                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                                {{ $initials($client->name) }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="max-w-[16rem] truncate text-sm font-semibold text-ink">
                                                    <a href="{{ route('clients.show', $client) }}" class="transition hover:text-brand">
                                                        {{ $client->name }}
                                                    </a>
                                                </p>
                                                <p class="max-w-[16rem] truncate text-[0.6875rem] text-muted">
                                                    {{ $client->company_name ?? ($client->notes ? str($client->notes)->limit(48) : 'Tanpa catatan') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-3.5">
                                        <p class="max-w-[15rem] truncate text-xs text-ink-soft">{{ $client->email ?? '—' }}</p>
                                        <p class="text-[0.6875rem] text-muted">{{ $client->phone ?? 'Tanpa telepon' }}</p>
                                    </td>

                                    <td class="px-5 py-3.5">
                                        <x-badge variant="outline" icon="{{ $client->client_type === \App\Enums\ClientType::Company ? 'building' : 'user' }}">
                                            {{ $client->client_type->label() }}
                                        </x-badge>
                                    </td>

                                    <td class="px-5 py-3.5 sm:px-6">
                                        <div class="flex items-center justify-end gap-1">
                                            <x-button :href="route('clients.show', $client)" variant="ghost" size="sm" icon="chevron-right">
                                                <span class="sr-only">Detail {{ $client->name }}</span>
                                            </x-button>

                                            <x-button :href="route('clients.edit', $client)" variant="ghost" size="sm" icon="pencil">
                                                <span class="sr-only">Ubah {{ $client->name }}</span>
                                            </x-button>

                                            @if ($status === \App\Enums\ClientStatus::Active)
                                                <form
                                                    method="POST"
                                                    action="{{ route('clients.archive', $client) }}"
                                                    onsubmit="return confirm(@js('Arsipkan '.$client->name.'? Data tetap tersimpan dan dapat dipulihkan.'))"
                                                >
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="inline-flex size-9 items-center justify-center rounded-xl text-muted transition hover:bg-warning-soft hover:text-warning"
                                                        title="Arsipkan {{ $client->name }}"
                                                    >
                                                        <x-icon name="archive" class="size-4" />
                                                        <span class="sr-only">Arsipkan {{ $client->name }}</span>
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('clients.restore', $client) }}">
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="inline-flex size-9 items-center justify-center rounded-xl text-muted transition hover:bg-success-soft hover:text-success"
                                                        title="Pulihkan {{ $client->name }}"
                                                    >
                                                        <x-icon name="refresh" class="size-4" />
                                                        <span class="sr-only">Pulihkan {{ $client->name }}</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @can('delete', $client)
                                                <form
                                                    method="POST"
                                                    action="{{ route('clients.destroy', $client) }}"
                                                    onsubmit="return confirm(@js('Hapus klien '.$client->name.'? Tindakan ini tidak dapat dibatalkan.'))"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="inline-flex size-9 items-center justify-center rounded-xl text-muted transition hover:bg-danger-soft hover:text-danger"
                                                        title="Hapus {{ $client->name }}"
                                                    >
                                                        <x-icon name="trash" class="size-4" />
                                                        <span class="sr-only">Hapus {{ $client->name }}</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile cards --}}
                <ul class="divide-y divide-line/80 md:hidden">
                    @foreach ($clients as $client)
                        <li class="space-y-3 p-4">
                            <div class="flex items-start gap-2.5">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                    {{ $initials($client->name) }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('clients.show', $client) }}" class="block truncate text-sm font-semibold text-ink transition hover:text-brand">
                                        {{ $client->name }}
                                    </a>
                                    <p class="truncate text-[0.6875rem] text-muted">{{ $client->email ?? $client->phone ?? 'Tanpa kontak' }}</p>
                                </div>

                                <x-badge variant="outline">{{ $client->client_type->label() }}</x-badge>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <x-button :href="route('clients.edit', $client)" variant="secondary" size="sm" icon="pencil">
                                    Ubah
                                </x-button>

                                @if ($status === \App\Enums\ClientStatus::Active)
                                    <form
                                        method="POST"
                                        action="{{ route('clients.archive', $client) }}"
                                        onsubmit="return confirm(@js('Arsipkan '.$client->name.'?'))"
                                    >
                                        @csrf

                                        <x-button type="submit" variant="ghost" size="sm" icon="archive">
                                            Arsipkan
                                        </x-button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('clients.restore', $client) }}">
                                        @csrf

                                        <x-button type="submit" variant="ghost" size="sm" icon="refresh">
                                            Pulihkan
                                        </x-button>
                                    </form>
                                @endif

                                @can('delete', $client)
                                    <form
                                        method="POST"
                                        action="{{ route('clients.destroy', $client) }}"
                                        onsubmit="return confirm(@js('Hapus klien '.$client->name.'?'))"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <x-button type="submit" variant="ghost" size="sm" icon="trash">
                                            Hapus
                                        </x-button>
                                    </form>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($clients->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $clients->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
