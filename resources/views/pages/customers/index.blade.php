@php
    $initials = fn (string $name): string => collect(explode(' ', $name))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<x-layouts.app :title="'Pelanggan'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Pelanggan</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Semua pelanggan di bawah ini terikat ke workspace aktif. Workspace lain tidak dapat melihat,
                    mengubah, atau menghapus datanya.
                </p>
            </div>

            <x-button :href="route('customers.create')" icon="plus" class="shrink-0">
                Tambah pelanggan
            </x-button>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Total pelanggan"
                :value="$customers->total()"
                :hint="'Di '.$currentWorkspace->name"
                icon="users"
                tone="brand"
            />

            <x-stat-card
                label="Halaman ini"
                :value="$customers->count()"
                hint="Dari total {{ $customers->total() }} pelanggan"
                icon="layers"
                tone="accent"
            />

            <x-stat-card
                label="Peran Anda"
                :value="$currentWorkspaceRole?->label() ?? 'Anggota'"
                :hint="$currentWorkspaceRole?->canDeleteCustomers() ? 'Dapat menghapus pelanggan' : 'Tidak dapat menghapus pelanggan'"
                icon="shield"
                tone="neutral"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Daftar pelanggan</h2>
                    <p class="mt-0.5 text-xs text-muted">Diurutkan berdasarkan nama.</p>
                </div>

                <x-badge variant="neutral">{{ $customers->total() }} pelanggan</x-badge>
            </div>

            @if ($customers->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="users" class="size-6" />
                    </span>

                    <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada pelanggan</h3>
                    <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                        Tambahkan pelanggan pertama untuk workspace ini. Data langsung tersimpan dan tetap terisolasi
                        dari workspace lain.
                    </p>

                    <x-button :href="route('customers.create')" class="mt-5" icon="plus">
                        Tambah pelanggan pertama
                    </x-button>
                </div>
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-surface-muted/60">
                            <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                <th scope="col" class="px-5 py-3 sm:px-6">Pelanggan</th>
                                <th scope="col" class="px-5 py-3">Kontak</th>
                                <th scope="col" class="px-5 py-3">Ditambahkan</th>
                                <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($customers as $customer)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <div class="flex items-center gap-2.5">
                                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                                {{ $initials($customer->name) }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="max-w-[16rem] truncate text-sm font-semibold text-ink">{{ $customer->name }}</p>
                                                <p class="max-w-[16rem] truncate text-[0.6875rem] text-muted">
                                                    {{ $customer->notes ? str($customer->notes)->limit(48) : 'Tanpa catatan' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-3.5">
                                        <p class="max-w-[15rem] truncate text-xs text-ink-soft">{{ $customer->email ?? '—' }}</p>
                                        <p class="text-[0.6875rem] text-muted">{{ $customer->phone ?? 'Tanpa telepon' }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs text-muted">
                                        {{ $customer->created_at?->translatedFormat('d M Y') }}
                                    </td>

                                    <td class="px-5 py-3.5 sm:px-6">
                                        <div class="flex items-center justify-end gap-1">
                                            <x-button :href="route('customers.edit', $customer)" variant="ghost" size="sm" icon="pencil">
                                                <span class="sr-only">Ubah {{ $customer->name }}</span>
                                            </x-button>

                                            @can('delete', $customer)
                                                <form
                                                    method="POST"
                                                    action="{{ route('customers.destroy', $customer) }}"
                                                    onsubmit="return confirm(@js('Hapus pelanggan '.$customer->name.'? Tindakan ini tidak dapat dibatalkan.'))"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="inline-flex size-9 items-center justify-center rounded-xl text-muted transition hover:bg-danger-soft hover:text-danger"
                                                        title="Hapus {{ $customer->name }}"
                                                    >
                                                        <x-icon name="trash" class="size-4" />
                                                        <span class="sr-only">Hapus {{ $customer->name }}</span>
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
                    @foreach ($customers as $customer)
                        <li class="space-y-3 p-4">
                            <div class="flex items-start gap-2.5">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                    {{ $initials($customer->name) }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $customer->name }}</p>
                                    <p class="truncate text-[0.6875rem] text-muted">{{ $customer->email ?? $customer->phone ?? 'Tanpa kontak' }}</p>
                                </div>

                                <x-badge variant="outline">{{ $customer->created_at?->translatedFormat('d M') }}</x-badge>
                            </div>

                            <div class="flex items-center justify-end gap-2">
                                <x-button :href="route('customers.edit', $customer)" variant="secondary" size="sm" icon="pencil">
                                    Ubah
                                </x-button>

                                @can('delete', $customer)
                                    <form
                                        method="POST"
                                        action="{{ route('customers.destroy', $customer) }}"
                                        onsubmit="return confirm(@js('Hapus pelanggan '.$customer->name.'?'))"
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

                @if ($customers->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $customers->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
