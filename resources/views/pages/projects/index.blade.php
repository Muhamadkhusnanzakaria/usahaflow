<x-layouts.app :title="'Proyek'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Proyek</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Semua proyek di bawah ini terikat ke workspace aktif. Progres dihitung dari tugas selesai,
                    bukan angka manual, dan workspace lain tidak dapat melihat datanya.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @can('import', \App\Models\Project::class)
                    <x-button :href="route('projects.import.create')" variant="secondary" icon="archive">
                        Impor
                    </x-button>
                @endcan

                <x-button :href="route('projects.create')" icon="plus">
                    Tambah proyek
                </x-button>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Berjalan"
                :value="$counts['active']"
                hint="Proyek berstatus aktif"
                icon="folder"
                tone="brand"
            />

            <x-stat-card
                label="Selesai"
                :value="$counts['completed']"
                hint="Proyek tuntas dikerjakan"
                icon="check-circle"
                tone="success"
            />

            <x-stat-card
                label="Total proyek"
                :value="$counts['total']"
                :hint="$counts['planning'].' masih dalam perencanaan'"
                icon="layers"
                tone="neutral"
            />
        </div>

        <x-card padding="p-0">
            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('projects.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" class="size-4" />
                        </span>

                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama atau deskripsi proyek..."
                            aria-label="Cari proyek"
                            class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                    </div>

                    <select
                        name="status"
                        aria-label="Filter status proyek"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\ProjectStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

                    <select
                        name="client_id"
                        aria-label="Filter klien"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua klien</option>
                        @foreach ($clients as $option)
                            <option value="{{ $option->id }}" @selected($clientId === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($search !== '' || $status !== null || $clientId !== null)
                        <x-button :href="route('projects.index')" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $projects->total() }} proyek</x-badge>
                </div>
            </div>

            @if ($projects->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="folder" class="size-6" />
                    </span>

                    @if ($search !== '' || $status !== null || $clientId !== null)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada proyek yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tidak ada proyek yang cocok dengan pencarian atau filter saat ini. Coba kata kunci lain
                            atau reset filter.
                        </p>

                        <x-button :href="route('projects.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset pencarian
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada proyek</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tambahkan proyek pertama untuk workspace ini, opsional menghubungkannya ke klien,
                            lalu pecah pekerjaannya menjadi tugas.
                        </p>

                        <x-button :href="route('projects.create')" class="mt-5" icon="plus">
                            Tambah proyek pertama
                        </x-button>
                    @endif
                </div>
            @else
                <ul class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                    @foreach ($projects as $project)
                        @php
                            $percent = $project->tasks_count > 0
                                ? (int) floor(($project->tasks_done_count / $project->tasks_count) * 100)
                                : 0;

                            $isOverdue = $project->deadline !== null
                                && $project->deadline->lt(today())
                                && in_array($project->status, [\App\Enums\ProjectStatus::Planning, \App\Enums\ProjectStatus::Active, \App\Enums\ProjectStatus::OnHold], true);
                        @endphp

                        <li class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-card transition hover:border-line-strong">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">
                                        <a href="{{ route('projects.show', $project) }}" class="transition hover:text-brand">
                                            {{ $project->name }}
                                        </a>
                                    </p>
                                    <p class="mt-0.5 truncate text-[0.6875rem] text-muted">{{ $project->client?->name ?? 'Tanpa klien' }}</p>
                                </div>

                                <x-badge :variant="$project->status->tone()" dot>{{ $project->status->label() }}</x-badge>
                            </div>

                            @if ($project->description)
                                <p class="line-clamp-2 text-xs leading-relaxed text-muted">{{ $project->description }}</p>
                            @endif

                            <x-progress :value="$percent" :label="'Progres '.$project->name">
                                <p class="mt-1 flex items-center justify-between text-[0.6875rem] text-muted">
                                    <span>{{ $percent }}% · {{ $project->tasks_done_count }}/{{ $project->tasks_count }} tugas</span>

                                    <span class="inline-flex items-center gap-1 {{ $isOverdue ? 'font-semibold text-danger' : '' }}">
                                        <x-icon name="calendar" class="size-3" />
                                        {{ $project->deadline?->translatedFormat('d M Y') ?? 'Tanpa tenggat' }}
                                    </span>
                                </p>
                            </x-progress>
                        </li>
                    @endforeach
                </ul>

                @if ($projects->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $projects->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
