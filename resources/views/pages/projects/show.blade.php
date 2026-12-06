<x-layouts.app :title="$project->name">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <div>
            <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke proyek
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="{{ $project->status->tone() }}" dot>{{ $project->status->label() }}</x-badge>
                <x-badge variant="outline" icon="building">{{ $project->client?->name ?? 'Tanpa klien' }}</x-badge>
            </div>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="truncate font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $project->name }}</h1>

                    @if ($project->description)
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">{{ $project->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <x-button :href="route('projects.tasks.create', $project)" icon="plus">
                        Tambah tugas
                    </x-button>

                    <x-button :href="route('projects.edit', $project)" variant="secondary" icon="pencil">
                        Edit
                    </x-button>

                    @can('delete', $project)
                        <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm(@js('Hapus proyek '.$project->name.'?'))">
                            @csrf
                            @method('DELETE')

                            <x-button type="submit" variant="danger" icon="trash">
                                Hapus
                            </x-button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <x-card
                title="Progres proyek"
                description="Dihitung dari proporsi tugas berstatus selesai."
                class="lg:col-span-2"
            >
                @php
                    $deadlinePassed = $project->deadline !== null
                        && $project->deadline->lt(today())
                        && \in_array($project->status, [\App\Enums\ProjectStatus::Planning, \App\Enums\ProjectStatus::Active, \App\Enums\ProjectStatus::OnHold], true);
                @endphp

                <x-progress :value="$progress" tone="{{ $progress >= 100 ? 'success' : 'brand' }}" size="h-2.5" :label="'Progres '.$project->name">
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span class="font-semibold text-ink">{{ $progress }}% selesai</span>
                        <span>{{ $taskCounts['done'] }} dari {{ $taskCounts['total'] }} tugas selesai</span>
                    </div>
                </x-progress>

                <dl class="mt-5 grid grid-cols-1 gap-4 border-t border-line/80 pt-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Tanggal mulai</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $project->start_date?->translatedFormat('d M Y') ?? '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Tenggat</dt>
                        <dd class="mt-1 flex items-center gap-1.5 text-sm font-medium {{ $deadlinePassed ? 'text-danger' : 'text-ink' }}">
                            <x-icon name="calendar" class="size-3.5" />
                            {{ $project->deadline?->translatedFormat('d M Y') ?? '—' }}

                            @if ($deadlinePassed)
                                <x-badge variant="danger" class="ml-1">Lewat tenggat</x-badge>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Terakhir diperbarui</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $project->updated_at->translatedFormat('d M Y') }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Ringkasan tugas" description="Status pekerjaan dalam proyek ini.">
                <ul class="space-y-3">
                    <li class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-muted/40 px-3.5 py-2.5">
                        <span class="text-xs font-semibold text-ink-soft">Total tugas</span>
                        <span class="font-display text-sm font-bold text-ink">{{ $taskCounts['total'] }}</span>
                    </li>

                    <li class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-muted/40 px-3.5 py-2.5">
                        <span class="text-xs font-semibold text-ink-soft">Selesai</span>
                        <span class="font-display text-sm font-bold text-success">{{ $taskCounts['done'] }}</span>
                    </li>

                    <li class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-muted/40 px-3.5 py-2.5">
                        <span class="text-xs font-semibold text-ink-soft">Belum selesai</span>
                        <span class="font-display text-sm font-bold text-ink">{{ $taskCounts['total'] - $taskCounts['done'] }}</span>
                    </li>
                </ul>
            </x-card>
        </div>

        <x-card padding="p-0">
            @php
                $hasTaskFilter = $taskStatus !== null || $taskPriority !== null || $assigneeId !== null;
            @endphp

            <div class="flex flex-col gap-4 border-b border-line/80 px-5 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-ink">Daftar tugas</h2>
                        <p class="mt-1 text-xs text-muted">Ubah status langsung dari daftar, atau buka tugas untuk mengedit detailnya.</p>
                    </div>

                    <x-badge variant="neutral">{{ $tasks->count() }} tugas</x-badge>
                </div>

                <form method="GET" action="{{ route('projects.show', $project) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select
                        name="task_status"
                        aria-label="Filter status tugas"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\TaskStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($taskStatus === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

                    <select
                        name="priority"
                        aria-label="Filter prioritas tugas"
                        class="block h-10 rounded-xl border border-line bg-surface px-3 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                    >
                        <option value="">Semua prioritas</option>
                        @foreach (\App\Enums\TaskPriority::cases() as $option)
                            <option value="{{ $option->value }}" @selected($taskPriority === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>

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

                    <x-button type="submit" variant="secondary" size="sm" icon="check">
                        Terapkan
                    </x-button>

                    @if ($hasTaskFilter)
                        <x-button :href="route('projects.show', $project)" variant="ghost" size="sm" icon="x">
                            Reset
                        </x-button>
                    @endif
                </form>
            </div>

            @if ($tasks->isEmpty())
                <div class="flex flex-col items-center justify-center px-5 py-14 text-center sm:px-6">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="clipboard" class="size-6" />
                    </span>

                    @if ($hasTaskFilter)
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Tidak ada tugas yang cocok</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Tidak ada tugas yang cocok dengan filter saat ini. Coba kombinasi filter lain atau reset.
                        </p>

                        <x-button :href="route('projects.show', $project)" class="mt-5" variant="secondary" icon="refresh">
                            Reset filter
                        </x-button>
                    @else
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">Belum ada tugas</h3>
                        <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-muted">
                            Pecah proyek ini menjadi tugas-tugas kecil, tetapkan penanggung jawab, dan pantau progresnya di sini.
                        </p>

                        <x-button :href="route('projects.tasks.create', $project)" class="mt-5" icon="plus">
                            Tambah tugas pertama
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
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge :variant="$task->priority->tone()" icon="flag">{{ $task->priority->label() }}</x-badge>
                                    <x-badge :variant="$task->status->tone()" dot>{{ $task->status->label() }}</x-badge>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-muted">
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
                            </div>

                            <div class="flex flex-wrap items-center gap-2 border-t border-line/60 pt-3">
                                <form method="POST" action="{{ route('tasks.status', $task) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')

                                    <label for="status-{{ $task->id }}" class="text-[0.6875rem] font-semibold uppercase tracking-wide text-muted">Status</label>

                                    <select
                                        id="status-{{ $task->id }}"
                                        name="status"
                                        class="block h-8 rounded-lg border border-line bg-surface px-2 text-xs text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    >
                                        @foreach (\App\Enums\TaskStatus::cases() as $option)
                                            <option value="{{ $option->value }}" @selected($task->status === $option)>{{ $option->label() }}</option>
                                        @endforeach
                                    </select>

                                    <x-button type="submit" variant="ghost" size="sm" icon="check">
                                        Set
                                    </x-button>
                                </form>

                                <span class="ml-auto flex items-center gap-2">
                                    <x-button :href="route('tasks.edit', $task)" variant="ghost" size="sm" icon="pencil">
                                        Edit
                                    </x-button>

                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm(@js('Hapus tugas '.$task->title.'?'))">
                                        @csrf
                                        @method('DELETE')

                                        <x-button type="submit" variant="danger" size="sm" icon="trash">
                                            Hapus
                                        </x-button>
                                    </form>
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
