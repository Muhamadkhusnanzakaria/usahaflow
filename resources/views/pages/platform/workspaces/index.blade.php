<x-layouts.app :title="'Workspace platform'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="danger" dot>Platform admin</x-badge>
                <x-badge variant="outline">{{ $workspaces->total() }} workspace</x-badge>
            </div>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Workspace</h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Cari workspace, lihat paket aktif, dan buka detail untuk mengubah langganan atau menerbitkan invoice.
            </p>
        </section>

        @include('pages.platform._nav')

        <x-card padding="p-0">
            <div class="border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('platform.workspaces.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama atau slug workspace..."
                            aria-label="Cari workspace"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="plan"
                        aria-label="Filter paket"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua paket</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->code }}" @selected($planCode === $plan->code)>{{ $plan->name }}</option>
                        @endforeach
                    </select>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">Terapkan</x-button>

                    @if ($search !== '' || $planCode !== '')
                        <x-button :href="route('platform.workspaces.index')" variant="ghost" size="sm" icon="x">Reset</x-button>
                    @endif
                </form>
            </div>

            @if ($workspaces->isEmpty())
                <p class="px-5 py-12 text-center text-sm text-muted sm:px-6">Tidak ada workspace yang cocok.</p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <caption class="sr-only">Daftar workspace</caption>
                        <thead class="bg-surface-muted/60">
                            <tr class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                <th scope="col" class="px-5 py-3 sm:px-6">Workspace</th>
                                <th scope="col" class="px-5 py-3">Pemilik</th>
                                <th scope="col" class="px-5 py-3">Paket</th>
                                <th scope="col" class="px-5 py-3">Data</th>
                                <th scope="col" class="px-5 py-3 sm:px-6"></th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line/80">
                            @foreach ($workspaces as $workspace)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-5 py-3.5 sm:px-6">
                                        <a href="{{ route('platform.workspaces.show', $workspace) }}" class="block text-sm font-semibold text-ink transition hover:text-brand">
                                            {{ $workspace->name }}
                                        </a>
                                        <p class="text-[0.6875rem] text-muted">{{ $workspace->slug }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-xs text-ink-soft">{{ $workspace->owner?->name }}</p>
                                        <p class="text-[0.6875rem] text-muted">{{ $workspace->owner?->email }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if ($workspace->subscription?->plan)
                                            <x-badge :variant="$workspace->subscription->plan->isFree() ? 'neutral' : 'brand'">
                                                {{ $workspace->subscription->plan->name }}
                                            </x-badge>
                                            <p class="mt-1 text-[0.6875rem] text-muted">{{ $workspace->subscription->status->label() }}</p>
                                        @else
                                            <x-badge variant="danger">Tanpa langganan</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-[0.6875rem] text-muted">
                                        {{ $workspace->clients_count }} klien · {{ $workspace->projects_count }} proyek
                                    </td>
                                    <td class="px-5 py-3.5 text-right sm:px-6">
                                        <x-button :href="route('platform.workspaces.show', $workspace)" variant="ghost" size="sm" icon="chevron-right">
                                            <span class="sr-only">Detail {{ $workspace->name }}</span>
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($workspaces->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $workspaces->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
