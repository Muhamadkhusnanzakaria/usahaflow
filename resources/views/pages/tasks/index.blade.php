<x-layouts.app :title="'Tugas'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Workspace</x-badge>
                    <x-badge variant="outline" icon="building">{{ $currentWorkspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Tugas</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Semua tugas dari seluruh proyek di workspace aktif. Saring berdasarkan status, prioritas,
                    penanggung jawab, proyek, atau tenggat, lalu buka tugas untuk mengubah detailnya.
                </p>
            </div>

            <x-button :href="route('projects.index')" variant="secondary" icon="folder" class="shrink-0">
                Pilih proyek
            </x-button>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                label="Belum selesai"
                :value="$counts['open']"
                hint="Seluruh tugas aktif di workspace"
                icon="clipboard"
                tone="brand"
            />

            <x-stat-card
                label="Lewat tenggat"
                :value="$counts['overdue']"
                hint="Tugas aktif dengan tenggat terlewat"
                icon="calendar"
                tone="danger"
            />

            <x-stat-card
                label="Jatuh tempo hari ini"
                :value="$counts['today']"
                hint="Tugas aktif yang harus selesai hari ini"
                icon="flag"
                tone="warning"
            />

            <x-stat-card
                label="Selesai"
                :value="$counts['done']"
                hint="Tugas yang sudah tuntas"
                icon="check-circle"
                tone="success"
            />
        </div>

        <x-card padding="p-0">
            @php
                $hasFilter = $search !== ''
                    || $status !== null
                    || $priority !== null
                    || $assigneeId !== null
                    || $projectId !== null
                    || $due !== null;
            @endphp

            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-col gap-2">
                    <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                                <x-icon name="search" class="size-4" />
                            </span>

                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari judul atau deskripsi tugas..."
                                aria-label="Cari tugas"
                                class="block h-10 w-full rounded-xl border border-line bg-surface pl-9 pr-3.5 text-sm text-ink transition placeholder:text-muted/80 focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                            >
                        </div>

                        <select
                            name="status"
                            aria-label="Filter status tugas"
                            class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Semua status</option>
                            @foreach (\App\Enums\TaskStatus::cases() as $option)
                                <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>

                        <select
                            name="priority"
                            aria-label="Filter prioritas tugas"
                            class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Semua prioritas</option>
                            @foreach (\App\Enums\TaskPriority::cases() as $option)
                                <option value="{{ $option->value }}" @selected($priority === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                        <select
                            name="assignee_id"
                            aria-label="Filter penanggung jawab"
                            class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Semua penanggung jawab</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected($assigneeId === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </select>

                        <select
                            name="project_id"
                            aria-label="Filter proyek"
                            class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Semua proyek</option>
                            @foreach ($projects as $option)
                                <option value="{{ $option->id }}" @selected($projectId === $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>

                        <select
                            name="due"
                            aria-label="Filter tenggat"
                            class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                        >
                            <option value="">Semua tenggat</option>
                            <option value="overdue" @selected($due === 'overdue')>Lewat tenggat</option>
                            <option value="today" @selected($due === 'today')>Hari ini</option>
                            <option value="upcoming" @selected($due === 'upcoming')>Akan datang</option>
                            <option value="none" @selected($due === 'none')>Tanpa tenggat</option>
                        </select>

                        <x-button type="submit" variant="secondary" size="sm" icon="check">
                            Terapkan
                        </x-button>

                        @if ($hasFilter)
                            <x-button :href="route('tasks.index')" variant="ghost" size="sm" icon="x">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>

                <div class="flex items-center justify-between gap-3">
                    <x-badge variant="neutral">{{ $tasks->total() }} tugas</x-badge>
                </div>
            </div>

            @if ($tasks->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="clipboard" class="size-6" />
                    </span>

                    @if ($hasFilter)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada tugas yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tidak ada tugas yang cocok dengan filter saat ini. Coba kombinasi filter lain atau reset.
                        </p>

                        <x-button :href="route('tasks.index')" class="mt-5" variant="secondary" icon="refresh">
                            Reset filter
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada tugas</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Buka salah satu proyek untuk memecah pekerjaan menjadi tugas dan menetapkan penanggung jawab.
                        </p>

                        <x-button :href="route('projects.index')" class="mt-5" icon="folder">
                            Buka daftar proyek
                        </x-button>
                    @endif
                </div>
            @else
                <ul class="divide-y divide-line/80">
                    @foreach ($tasks as $task)
                        @php
                            $taskOverdue = $task->due_date !== null
                                && $task->due_date->lt(today())
                                && ! $task->status->isDone();
                        @endphp

                        <li class="flex flex-col gap-3 px-5 py-4 sm:px-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">
                                        <a href="{{ route('tasks.edit', $task) }}" class="transition hover:text-brand">
                                            {{ $task->title }}
                                        </a>
                                    </p>

                                    @if ($task->description)
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-muted">{{ $task->description }}</p>
                                    @endif

                                    <p class="mt-1.5 text-[0.6875rem] text-muted">
                                        @if ($task->project)
                                            <a href="{{ route('projects.show', $task->project) }}" class="inline-flex items-center gap-1 font-semibold text-ink-soft transition hover:text-brand">
                                                <x-icon name="folder" class="size-3" />
                                                {{ $task->project->name }}
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 font-semibold text-muted">
                                                <x-icon name="folder" class="size-3" />
                                                Proyek dihapus
                                            </span>
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge :variant="$task->priority->tone()" icon="flag">{{ $task->priority->label() }}</x-badge>
                                    <x-badge :variant="$task->status->tone()" dot>{{ $task->status->label() }}</x-badge>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line/60 pt-3 text-xs text-muted">
                                <span class="inline-flex items-center gap-1.5 {{ $taskOverdue ? 'font-semibold text-danger' : '' }}">
                                    <x-icon name="calendar" class="size-3.5" />
                                    {{ $task->due_date?->translatedFormat('d M Y') ?? 'Tanpa tenggat' }}
                                    @if ($taskOverdue)
                                        · lewat tenggat
                                    @endif
                                </span>

                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="user" class="size-3.5" />
                                    {{ $task->assignee?->name ?? 'Belum ditugaskan' }}
                                </span>

                                <x-button :href="route('tasks.edit', $task)" variant="ghost" size="sm" icon="pencil" class="ml-auto">
                                    Edit
                                </x-button>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($tasks->hasPages())
                    <div class="border-t border-line/80 px-5 py-4 sm:px-6">
                        {{ $tasks->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
