@php
    $total = count($checklist);
    $passed = collect($checklist)->where('ok', true)->count();
    $progress = $total > 0 ? (int) round(($passed / $total) * 100) : 0;
@endphp

<x-layouts.app :title="'Ringkasan Fondasi'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-3xl border border-line bg-surface p-6 shadow-card sm:p-8">
            <div class="pointer-events-none absolute inset-0 app-backdrop" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 app-grid" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="brand" dot>Fase 1 · Fondasi</x-badge>
                        <x-badge variant="outline" icon="server">{{ $status['environment'] }}</x-badge>
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-extrabold leading-[1.15] text-ink sm:text-4xl">
                        Fondasi UsahaFlow<br class="hidden sm:block">
                        siap dikembangkan.
                    </h1>

                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                        Ruang kerja operasional untuk penjualan, keuangan, dan inventori. Fase 1 menyiapkan struktur
                        aplikasi, basis data MySQL, serta sistem desain terang/gelap sebelum modul bisnis dibangun.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <x-button :href="route('design-system')" icon="arrow-right" icon-position="right">
                            Jelajahi design system
                        </x-button>

                        <x-button href="#checklist" variant="secondary" icon="check-circle">
                            Lihat checklist
                        </x-button>
                    </div>
                </div>

                <div class="w-full max-w-xs rounded-2xl border border-line bg-surface/85 p-4 backdrop-blur">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Kesiapan fondasi</p>
                        <x-badge :variant="$passed === $total ? 'success' : 'warning'" dot>
                            {{ $passed === $total ? 'Lengkap' : 'Sebagian' }}
                        </x-badge>
                    </div>

                    <div class="mt-3 flex items-end gap-2">
                        <p class="font-display text-4xl font-extrabold leading-none text-ink">{{ $passed }}</p>
                        <p class="pb-1 text-sm font-medium text-muted">/ {{ $total }} pemeriksaan</p>
                    </div>

                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface-muted">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand to-accent" style="width: {{ $progress }}%"></div>
                    </div>

                    <p class="mt-3 text-[0.6875rem] leading-relaxed text-muted">
                        Diperiksa langsung dari runtime aplikasi — bukan metrik contoh.
                    </p>
                </div>
            </div>
        </section>

        {{-- Runtime facts --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Informasi runtime">
            <x-stat-card
                label="Laravel"
                :value="$status['laravel']"
                hint="Framework inti aplikasi"
                icon="server"
                tone="brand"
            />

            <x-stat-card
                label="PHP"
                :value="$status['php']"
                hint="Runtime CLI terpasang"
                icon="code"
                tone="accent"
            />

            <x-stat-card
                label="MySQL"
                :value="$status['database']"
                :hint="$status['database_connected'] ? 'Koneksi database aktif' : 'Koneksi gagal — periksa .env'"
                icon="database"
                :tone="$status['database_connected'] ? 'success' : 'warning'"
            />

            <x-stat-card
                label="Tabel database"
                :value="$status['tables'].' tabel'"
                :hint="$status['migrations'].' migrasi tercatat'"
                icon="layers"
                tone="neutral"
            />
        </section>

        {{-- Checklist + visual identity --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <x-card
                id="checklist"
                class="scroll-mt-24 lg:col-span-3"
                title="Checklist fondasi"
                description="Status diambil dari koneksi database, skema, dan berkas aplikasi saat halaman dimuat."
            >
                <x-slot:header>
                    <x-badge :variant="$passed === $total ? 'success' : 'warning'">{{ $passed }}/{{ $total }} siap</x-badge>
                </x-slot:header>

                <ul class="divide-y divide-line/80">
                    @foreach ($checklist as $item)
                        <li class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                            <span @class([
                                'mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-lg',
                                'bg-success-soft text-success' => $item['ok'],
                                'bg-danger-soft text-danger' => ! $item['ok'],
                            ])>
                                <x-icon :name="$item['ok'] ? 'check-circle' : 'alert'" class="size-4" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-ink">{{ $item['label'] }}</p>
                                    <x-badge :variant="$item['ok'] ? 'success' : 'danger'">
                                        {{ $item['ok'] ? 'Siap' : 'Periksa' }}
                                    </x-badge>
                                </div>

                                <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ $item['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card
                class="lg:col-span-2"
                title="Identitas visual"
                description="Palet inti, tipografi, dan kontrol tema yang menjadi dasar seluruh antarmuka."
            >
                <div class="grid grid-cols-5 gap-2">
                    @foreach ([
                        ['Brand', '#4F46E5'],
                        ['Accent', '#8B5CF6'],
                        ['Ink', '#111827'],
                        ['Success', '#16A34A'],
                        ['Danger', '#DC2626'],
                    ] as [$name, $hex])
                        <div>
                            <span class="block h-12 rounded-xl ring-1 ring-black/5 dark:ring-white/10" style="background-color: {{ $hex }}"></span>
                            <p class="mt-1.5 truncate text-[0.625rem] font-semibold text-ink">{{ $name }}</p>
                            <p class="truncate text-[0.5625rem] uppercase tracking-wide text-muted">{{ $hex }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-line bg-surface-muted/60 p-3">
                        <p class="font-display text-base font-bold text-ink">Plus Jakarta</p>
                        <p class="mt-0.5 text-[0.625rem] uppercase tracking-[0.14em] text-muted">Heading</p>
                    </div>

                    <div class="rounded-xl border border-line bg-surface-muted/60 p-3">
                        <p class="text-base font-medium text-ink">Inter</p>
                        <p class="mt-0.5 text-[0.625rem] uppercase tracking-[0.14em] text-muted">Body</p>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface-muted/60 p-3">
                    <div>
                        <p class="text-sm font-semibold text-ink">Tema tampilan</p>
                        <p class="text-[0.6875rem] text-muted">Sistem, terang, atau gelap.</p>
                    </div>

                    <x-theme-toggle />
                </div>

                <x-button :href="route('design-system')" variant="secondary" size="sm" class="mt-4 w-full" icon="palette">
                    Buka referensi lengkap
                </x-button>
            </x-card>
        </div>

        {{-- Architecture + phase scope --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card title="Struktur aplikasi" description="Keputusan arsitektur yang sudah ditetapkan untuk pengembangan berikutnya.">
                <ul class="space-y-4">
                    @foreach ([
                        ['icon' => 'layers', 'title' => 'Modular monolith', 'body' => 'Satu aplikasi Laravel dengan pemisahan domain internal, bukan kumpulan microservice.'],
                        ['icon' => 'globe', 'title' => 'Isolasi per workspace', 'body' => 'Setiap data bisnis akan terikat ke workspace dan dijaga oleh kebijakan akses.'],
                        ['icon' => 'database', 'title' => 'Satu skema bersama', 'body' => 'MySQL dengan database bersama; isolasi tenant dilakukan di lapisan aplikasi.'],
                    ] as $item)
                        <li class="flex gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <x-icon :name="$item['icon']" class="size-4" />
                            </span>

                            <div>
                                <p class="text-sm font-semibold text-ink">{{ $item['title'] }}</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ $item['body'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card title="Belum aktif pada fase ini" description="Sengaja ditunda agar fondasi diuji lebih dulu.">
                <ul class="space-y-2.5">
                    @foreach ([
                        'Autentikasi, registrasi, dan profil akun',
                        'Workspace, undangan anggota, dan perpindahan workspace',
                        'Modul penjualan, keuangan, dan inventori',
                        'Peran, izin granular, dan audit log',
                        'Integrasi pembayaran serta laporan',
                    ] as $item)
                        <li class="flex items-start gap-2.5 rounded-xl border border-line bg-surface-muted/50 px-3 py-2.5">
                            <x-icon name="lock" class="mt-0.5 size-3.5 shrink-0 text-muted" />
                            <span class="text-xs leading-relaxed text-ink-soft">{{ $item }}</span>
                            <x-badge variant="outline" class="ml-auto shrink-0">Fase 2+</x-badge>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>

        <p class="pb-2 text-center text-[0.6875rem] text-muted">
            Halaman ini hanya menampilkan status fondasi nyata dari runtime aplikasi — tidak ada metrik bisnis contoh.
        </p>
    </div>
</x-layouts.app>
