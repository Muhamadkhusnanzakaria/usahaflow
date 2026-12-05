@php
    $firstName = str(auth()->user()->name)->explode(' ')->first();
    $passed = collect($checklist)->where('ok', true)->count();
    $total = count($checklist);
@endphp

<x-layouts.app :title="'Ringkasan Workspace'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-3xl border border-line bg-surface p-6 shadow-card sm:p-8">
            <div class="pointer-events-none absolute inset-0 app-backdrop" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 app-grid" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="brand" dot>Data langsung</x-badge>
                        <x-badge variant="outline" icon="shield">{{ $role?->label() ?? 'Anggota' }}</x-badge>
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-extrabold leading-[1.15] text-ink sm:text-4xl">
                        Selamat datang, {{ $firstName }}.
                    </h1>

                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                        Anda bekerja di <span class="font-semibold text-ink">{{ $workspace->name }}</span>.
                        Pantau klien, proyek, tugas, dan arus kas dari data nyata workspace ini.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <x-button :href="route('reports.index')" icon="chart">
                            Buka laporan
                        </x-button>

                        <x-button :href="route('projects.create')" variant="secondary" icon="plus">
                            Tambah proyek
                        </x-button>

                        <x-button :href="route('projects.index')" variant="ghost" icon="arrow-right" icon-position="right">
                            Lihat semua proyek
                        </x-button>
                    </div>
                </div>

                <div class="w-full max-w-xs rounded-2xl border border-line bg-surface/85 p-4 backdrop-blur">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Workspace</p>
                        <x-badge variant="success" dot>Aktif</x-badge>
                    </div>

                    <p class="mt-2 truncate font-display text-lg font-bold text-ink">{{ $workspace->name }}</p>
                    <p class="truncate text-[0.6875rem] text-muted">usahaflow.id/{{ $workspace->slug }}</p>

                    <dl class="mt-4 space-y-2 border-t border-line/80 pt-3 text-[0.6875rem]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Pemilik</dt>
                            <dd class="truncate font-semibold text-ink">{{ $workspace->owner?->name ?? auth()->user()->name }}</dd>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Anggota</dt>
                            <dd class="font-semibold text-ink">{{ $membersCount }} orang</dd>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Dibuat</dt>
                            <dd class="font-semibold text-ink">{{ $workspace->created_at?->translatedFormat('d M Y') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <x-period-filter :period="$period" :action="route('dashboard')" />

        {{-- Workspace metrics --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan workspace">
            <x-stat-card
                label="Total klien"
                :value="$clientsCount"
                hint="Seluruh klien di workspace ini"
                icon="users"
                tone="accent"
            />

            <x-stat-card
                label="Proyek aktif"
                :value="$activeProjectsCount"
                :hint="$projectsCount.' proyek total'"
                icon="folder"
                tone="brand"
            />

            <x-stat-card
                label="Pendapatan"
                :value="\App\Support\Formatter::rupiah($revenueAmount)"
                :hint="$paymentsCount.' pembayaran · '.$period->label()"
                icon="wallet"
                tone="success"
            />

            <x-stat-card
                label="Piutang"
                :value="\App\Support\Formatter::rupiah($outstandingAmount)"
                :hint="$unpaidInvoicesCount.' invoice belum lunas'"
                icon="receipt"
                tone="warning"
            />

            <x-stat-card
                label="Jatuh tempo"
                :value="$overdueInvoicesCount"
                :hint="\App\Support\Formatter::rupiah($overdueAmount).' melewati tenggat'"
                icon="clock"
                :tone="$overdueInvoicesCount > 0 ? 'warning' : 'success'"
            />
        </section>

        {{-- Cash-basis profitability --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Laba berbasis kas">
            <x-stat-card
                label="Pendapatan bersih"
                :value="\App\Support\Formatter::rupiah($profit['revenue'])"
                :hint="'Lunas '.\App\Support\Formatter::rupiah($profit['paid_revenue']).' − retur '.\App\Support\Formatter::rupiah($profit['returns'])"
                icon="wallet"
                tone="success"
            />

            <x-stat-card
                label="Retur"
                :value="\App\Support\Formatter::rupiah($profit['returns'])"
                hint="Retur pada invoice lunas"
                icon="refresh"
                tone="warning"
            />

            <x-stat-card
                label="Pengeluaran"
                :value="\App\Support\Formatter::rupiah($profit['expenses'])"
                :hint="'Biaya · '.$period->label()"
                icon="receipt"
                tone="warning"
            />

            <x-stat-card
                label="Laba bersih"
                :value="\App\Support\Formatter::rupiah($profit['net_profit'])"
                hint="Pendapatan bersih − pengeluaran"
                icon="chart"
                :tone="\App\Support\Money::isNegative($profit['net_profit']) ? 'warning' : 'brand'"
            />
        </section>

        {{-- Clients + members --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <x-card
                class="lg:col-span-3"
                title="Klien terbaru"
                description="Lima klien yang paling baru ditambahkan ke workspace ini."
            >
                <x-slot:header>
                    <x-button :href="route('clients.index')" variant="ghost" size="sm" icon="arrow-right" icon-position="right">
                        Semua
                    </x-button>
                </x-slot:header>

                @if ($recentClients->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="users" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Belum ada klien</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Mulai dengan menambahkan klien pertama. Data ini hanya terlihat di workspace aktif.
                        </p>

                        <x-button :href="route('clients.create')" size="sm" class="mt-4" icon="plus">
                            Tambah klien
                        </x-button>
                    </div>
                @else
                    <ul class="divide-y divide-line/80">
                        @foreach ($recentClients as $client)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                    {{ collect(explode(' ', $client->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $client->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $client->email ?? $client->phone ?? 'Tanpa kontak' }}</p>
                                </div>

                                <x-button :href="route('clients.show', $client)" variant="ghost" size="sm" icon="chevron-right">
                                    <span class="sr-only">Lihat {{ $client->name }}</span>
                                </x-button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card
                class="lg:col-span-2"
                title="Anggota workspace"
                description="Siapa saja yang dapat mengakses data workspace ini."
            >
                <ul class="space-y-3">
                    @foreach ($members as $member)
                        @php
                            $memberRole = \App\Enums\WorkspaceRole::tryFrom($member->pivot->role);
                        @endphp

                        <li class="flex items-center gap-2.5">
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-muted text-xs font-bold text-ink-soft">
                                {{ collect(explode(' ', $member->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-ink">
                                    {{ $member->name }}
                                    @if ($member->is(auth()->user()))
                                        <span class="font-normal text-muted">(Anda)</span>
                                    @endif
                                </p>
                                <p class="truncate text-[0.6875rem] text-muted">{{ $member->email }}</p>
                            </div>

                            <x-badge :variant="$memberRole === \App\Enums\WorkspaceRole::Owner ? 'brand' : 'neutral'">
                                {{ $memberRole?->label() ?? 'Anggota' }}
                            </x-badge>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 rounded-xl border border-line bg-surface-muted/50 p-3">
                    <p class="text-[0.6875rem] leading-relaxed text-muted">
                        Undangan anggota baru tersedia pada fase berikutnya. Untuk saat ini, hanya pemilik yang tercatat
                        saat pendaftaran yang menjadi anggota workspace.
                    </p>
                </div>
            </x-card>
        </div>

        {{-- Projects + upcoming tasks --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <x-card
                class="lg:col-span-3"
                title="Proyek terbaru"
                description="Proyek paling baru di workspace ini beserta progres terhitung dari tugas selesai."
            >
                <x-slot:header>
                    <x-button :href="route('projects.index')" variant="ghost" size="sm" icon="arrow-right" icon-position="right">
                        Semua
                    </x-button>
                </x-slot:header>

                @if ($recentProjects->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="folder" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Belum ada proyek</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Buat proyek pertama untuk mulai mengelola tugas tim di workspace ini.
                        </p>

                        <x-button :href="route('projects.create')" size="sm" class="mt-4" icon="plus">
                            Tambah proyek
                        </x-button>
                    </div>
                @else
                    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($recentProjects as $project)
                            @php
                                $percent = $project->tasks_count > 0
                                    ? (int) floor(($project->tasks_done_count / $project->tasks_count) * 100)
                                    : 0;
                            @endphp

                            <li class="rounded-xl border border-line bg-surface-muted/40 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">
                                            <a href="{{ route('projects.show', $project) }}" class="transition hover:text-brand">
                                                {{ $project->name }}
                                            </a>
                                        </p>
                                        <p class="truncate text-[0.6875rem] text-muted">{{ $project->client?->name ?? 'Tanpa klien' }}</p>
                                    </div>

                                    <x-badge :variant="$project->status->tone()">{{ $project->status->label() }}</x-badge>
                                </div>

                                <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-line/80">
                                    <div class="h-full rounded-full bg-brand transition-all" style="width: {{ $percent }}%"></div>
                                </div>

                                <p class="mt-1.5 text-[0.6875rem] text-muted">
                                    {{ $percent }}% · {{ $project->tasks_done_count }}/{{ $project->tasks_count }} tugas selesai
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card
                class="lg:col-span-2"
                title="Tugas mendatang"
                description="Tugas terbuka dengan tenggat hari ini atau setelahnya, diurutkan dari yang paling dekat."
            >
                <x-slot:header>
                    @if ($overdueTasksCount > 0)
                        <x-badge variant="warning" dot>{{ $overdueTasksCount }} lewat tenggat</x-badge>
                    @else
                        <x-badge variant="success" dot>Tidak ada keterlambatan</x-badge>
                    @endif
                </x-slot:header>

                @if ($upcomingTasks->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="calendar" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Tidak ada tugas mendatang</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Semua tugas terbuka sudah selesai atau belum memiliki tenggat.
                        </p>
                    </div>
                @else
                    <ul class="space-y-2.5">
                        @foreach ($upcomingTasks as $task)
                            <li class="rounded-xl border border-line bg-surface-muted/40 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-ink">{{ $task->title }}</p>
                                        <p class="truncate text-[0.6875rem] text-muted">
                                            {{ $task->project?->name ?? 'Tanpa proyek' }}
                                        </p>
                                    </div>

                                    <x-badge :variant="$task->priority->tone()" class="!px-2 !py-0.5 !text-[0.625rem]">
                                        {{ $task->priority->label() }}
                                    </x-badge>
                                </div>

                                <p class="mt-1.5 flex items-center gap-1 text-[0.625rem] font-semibold text-muted">
                                    <x-icon name="calendar" class="size-3" />
                                    {{ \App\Support\Formatter::date($task->due_date?->toDateString()) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- Recent invoices --}}
        <x-card
            title="Invoice terbaru"
            description="Tagihan terakhir di workspace ini. Nominal memakai format rupiah dan aritmetika desimal presisi."
        >
            <x-slot:header>
                <div class="flex items-center gap-2">
                    <x-badge variant="success" dot>{{ $paidInvoicesCount }} lunas</x-badge>

                    <x-button :href="route('reports.index')" variant="ghost" size="sm" icon="arrow-right" icon-position="right">
                        Laporan
                    </x-button>
                </div>
            </x-slot:header>

            @if ($recentInvoices->isEmpty())
                <div class="mt-4 flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <x-icon name="receipt" class="size-5" />
                    </span>

                    <p class="mt-3 text-sm font-semibold text-ink">Belum ada invoice</p>
                    <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                        Buat invoice pertama sebagai draf, lengkapi item tagihan, lalu terbitkan untuk mulai mencatat pembayaran.
                    </p>

                    @can('create', \App\Models\Invoice::class)
                        <x-button :href="route('invoices.create')" size="sm" class="mt-4" icon="plus">
                            Tambah invoice
                        </x-button>
                    @endcan
                </div>
            @else
                <ul class="mt-4 divide-y divide-line/80">
                    @foreach ($recentInvoices as $invoice)
                        <li class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <a href="{{ route('invoices.show', $invoice) }}" class="truncate text-sm font-semibold text-ink transition hover:text-brand">
                                    {{ $invoice->invoice_number }}
                                    <span class="font-normal text-muted">· {{ $invoice->client_name }}</span>
                                </a>
                                <p class="text-[0.6875rem] text-muted">
                                    Jatuh tempo {{ \App\Support\Formatter::date($invoice->due_date?->toDateString()) }}
                                    @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft)
                                        · Sisa {{ \App\Support\Formatter::rupiah($invoice->balanceDue()) }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                <p class="text-sm font-semibold text-ink">{{ \App\Support\Formatter::rupiah($invoice->total) }}</p>
                                <x-badge :variant="$invoice->status->tone()" dot>{{ $invoice->status->label() }}</x-badge>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        {{-- Platform health: internal diagnostics, limited to workspace admins. --}}
        @if ($role?->canManageWorkspace())
            <x-card
                title="Kesehatan platform"
                description="Fakta runtime yang diambil langsung dari aplikasi dan database saat halaman dimuat."
            >
            <x-slot:header>
                <x-badge :variant="$passed === $total ? 'success' : 'warning'" dot>
                    {{ $passed }}/{{ $total }} siap
                </x-badge>
            </x-slot:header>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    ['label' => 'Laravel', 'value' => $status['laravel'], 'icon' => 'server'],
                    ['label' => 'PHP', 'value' => $status['php'], 'icon' => 'code'],
                    ['label' => 'MySQL', 'value' => $status['database'], 'icon' => 'database'],
                    ['label' => 'Tabel', 'value' => $status['tables'].' tabel', 'icon' => 'layers'],
                ] as $fact)
                    <div class="rounded-xl border border-line bg-surface-muted/50 p-3">
                        <div class="flex items-center gap-1.5 text-muted">
                            <x-icon :name="$fact['icon']" class="size-3.5" />
                            <p class="text-[0.625rem] font-semibold uppercase tracking-[0.12em]">{{ $fact['label'] }}</p>
                        </div>
                        <p class="mt-1.5 truncate text-xs font-semibold text-ink">{{ $fact['value'] }}</p>
                    </div>
                @endforeach
            </div>

            <details class="group mt-4 rounded-xl border border-line bg-surface-muted/40">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-semibold text-ink-soft">
                    Checklist fondasi runtime
                    <x-icon name="chevron-down" class="size-3.5 transition group-open:rotate-180" />
                </summary>

                <ul class="grid grid-cols-1 gap-2 border-t border-line/80 px-3.5 py-3 sm:grid-cols-2">
                    @foreach ($checklist as $item)
                        <li class="flex items-start gap-2">
                            <span @class([
                                'mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-md',
                                'bg-success-soft text-success' => $item['ok'],
                                'bg-danger-soft text-danger' => ! $item['ok'],
                            ])>
                                <x-icon :name="$item['ok'] ? 'check' : 'alert'" class="size-3" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[0.6875rem] font-semibold text-ink">{{ $item['label'] }}</p>
                                <p class="text-[0.625rem] leading-relaxed text-muted">{{ $item['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
            </x-card>
        @endif

        <p class="pb-2 text-center text-[0.6875rem] text-muted">
            Semua angka berasal dari workspace aktif dan database nyata — bukan data contoh.
            Filter periode memengaruhi pendapatan; piutang, jatuh tempo, klien, dan proyek adalah kondisi saat ini.
        </p>
    </div>
</x-layouts.app>
