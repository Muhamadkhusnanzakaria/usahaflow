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
                        <x-badge variant="brand" dot>Fase 2 · Workspace aktif</x-badge>
                        <x-badge variant="outline" icon="shield">{{ $role?->label() ?? 'Anggota' }}</x-badge>
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-extrabold leading-[1.15] text-ink sm:text-4xl">
                        Selamat datang, {{ $firstName }}.
                    </h1>

                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                        Anda bekerja di <span class="font-semibold text-ink">{{ $workspace->name }}</span>.
                        Kelola pelanggan dan pantau kesehatan platform dari satu ruang kerja yang terisolasi.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <x-button :href="route('customers.create')" icon="plus">
                            Tambah pelanggan
                        </x-button>

                        <x-button :href="route('customers.index')" variant="secondary" icon="users">
                            Lihat semua pelanggan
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

        {{-- Workspace metrics --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan workspace">
            <x-stat-card
                label="Pelanggan"
                :value="$customersCount"
                hint="Total pelanggan di workspace ini"
                icon="users"
                tone="brand"
            />

            <x-stat-card
                label="Anggota"
                :value="$membersCount"
                hint="Termasuk pemilik workspace"
                icon="user"
                tone="accent"
            />

            <x-stat-card
                label="Peran Anda"
                :value="$role?->label() ?? 'Anggota'"
                hint="Menentukan kewenangan Anda"
                icon="shield"
                tone="neutral"
            />

            <x-stat-card
                label="Status akun"
                :value="auth()->user()->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum verifikasi'"
                :hint="auth()->user()->hasVerifiedEmail() ? 'Email aktif dan terlindungi' : 'Verifikasi email untuk keamanan'"
                icon="check-circle"
                :tone="auth()->user()->hasVerifiedEmail() ? 'success' : 'warning'"
            />
        </section>

        {{-- Customers + members --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <x-card
                class="lg:col-span-3"
                title="Pelanggan terbaru"
                description="Lima pelanggan yang paling baru ditambahkan ke workspace ini."
            >
                <x-slot:header>
                    <x-button :href="route('customers.index')" variant="ghost" size="sm" icon="arrow-right" icon-position="right">
                        Semua
                    </x-button>
                </x-slot:header>

                @if ($recentCustomers->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-surface-muted/40 px-5 py-8 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <x-icon name="users" class="size-5" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-ink">Belum ada pelanggan</p>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-muted">
                            Mulai dengan menambahkan pelanggan pertama. Data ini hanya terlihat di workspace aktif.
                        </p>

                        <x-button :href="route('customers.create')" size="sm" class="mt-4" icon="plus">
                            Tambah pelanggan
                        </x-button>
                    </div>
                @else
                    <ul class="divide-y divide-line/80">
                        @foreach ($recentCustomers as $customer)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-bold text-accent">
                                    {{ collect(explode(' ', $customer->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $customer->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $customer->email ?? $customer->phone ?? 'Tanpa kontak' }}</p>
                                </div>

                                <x-button :href="route('customers.edit', $customer)" variant="ghost" size="sm" icon="pencil">
                                    <span class="sr-only">Ubah {{ $customer->name }}</span>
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

        {{-- Platform health --}}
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

        <p class="pb-2 text-center text-[0.6875rem] text-muted">
            Semua angka di halaman ini berasal dari workspace aktif dan database nyata — bukan data contoh.
        </p>
    </div>
</x-layouts.app>
