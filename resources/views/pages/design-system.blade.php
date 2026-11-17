<x-layouts.app :title="'Design System'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        {{-- Header --}}
        <section class="relative overflow-hidden rounded-3xl border border-line bg-surface p-6 shadow-card sm:p-8">
            <div class="pointer-events-none absolute inset-0 app-backdrop" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <x-badge variant="accent" icon="palette">Design System</x-badge>

                    <h1 class="mt-4 font-display text-3xl font-extrabold leading-tight text-ink sm:text-4xl">
                        Satu bahasa visual<br class="hidden sm:block"> untuk seluruh produk.
                    </h1>

                    <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                        Token warna, tipografi, komponen, dan perilaku tema yang dipakai halaman UsahaFlow. Semua
                        komponen mengikuti palet terang dan gelap tanpa duplikasi kelas.
                    </p>
                </div>

                <x-theme-toggle label="Tema" />
            </div>

            <nav class="relative mt-6 flex flex-wrap gap-2" aria-label="Bagian design system">
                @foreach ([
                    ['#warna', 'Warna'],
                    ['#tipografi', 'Tipografi'],
                    ['#tombol', 'Tombol'],
                    ['#badge', 'Badge'],
                    ['#form', 'Form'],
                    ['#permukaan', 'Permukaan'],
                    ['#tema', 'Tema'],
                ] as [$anchor, $label])
                    <a
                        href="{{ $anchor }}"
                        class="rounded-full border border-line bg-surface/70 px-3 py-1 text-[0.6875rem] font-semibold text-ink-soft backdrop-blur transition hover:border-line-strong hover:text-ink"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- Palette --}}
        <x-card
            id="warna"
            class="scroll-mt-24"
            title="Palet inti"
            description="Delapan warna merek yang menjadi sumber seluruh token semantik."
        >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    ['Primary', '#4F46E5', 'Aksi utama & tautan'],
                    ['Violet', '#8B5CF6', 'Aksen & gradien'],
                    ['Ink', '#111827', 'Teks pada tema terang'],
                    ['Canvas', '#F8FAFC', 'Latar tema terang'],
                    ['Night', '#0B1020', 'Latar tema gelap'],
                    ['Success', '#16A34A', 'Status berhasil'],
                    ['Warning', '#D97706', 'Perlu perhatian'],
                    ['Danger', '#DC2626', 'Kesalahan & hapus'],
                ] as [$name, $hex, $usage])
                    <div class="overflow-hidden rounded-xl border border-line bg-surface">
                        <div class="h-16 w-full" style="background-color: {{ $hex }}"></div>
                        <div class="p-2.5">
                            <p class="text-xs font-semibold text-ink">{{ $name }}</p>
                            <p class="mt-0.5 font-mono text-[0.625rem] uppercase tracking-wide text-muted">{{ $hex }}</p>
                            <p class="mt-1 text-[0.625rem] leading-snug text-muted">{{ $usage }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['--ui-brand', 'bg-brand', 'Aksi utama, fokus, tautan aktif'],
                    ['--ui-accent', 'bg-accent', 'Aksen sekunder dan gradien'],
                    ['--ui-success', 'bg-success', 'Status siap dan konfirmasi'],
                    ['--ui-warning', 'bg-warning', 'Peringatan yang tidak memblokir'],
                    ['--ui-danger', 'bg-danger', 'Kesalahan validasi dan aksi destruktif'],
                ] as [$token, $swatch, $usage])
                    <div class="flex items-center gap-3 rounded-xl border border-line bg-surface-muted/50 p-2.5">
                        <span class="size-8 shrink-0 rounded-lg ring-1 ring-black/5 dark:ring-white/10 {{ $swatch }}"></span>
                        <div class="min-w-0">
                            <p class="font-mono text-[0.6875rem] font-semibold text-ink">{{ $token }}</p>
                            <p class="truncate text-[0.625rem] text-muted">{{ $usage }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        {{-- Typography --}}
        <x-card
            id="tipografi"
            class="scroll-mt-24"
            title="Tipografi"
            description="Plus Jakarta Sans untuk judul, Inter untuk teks antarmuka. Dimuat lokal melalui paket fontsource."
        >
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="space-y-4">
                    <div>
                        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Display · Plus Jakarta Sans</p>
                        <p class="mt-2 font-display text-3xl font-extrabold leading-tight text-ink sm:text-4xl">
                            Operasional usaha, dalam satu alur.
                        </p>
                    </div>

                    <div>
                        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Heading</p>
                        <div class="mt-2 space-y-1">
                            <p class="font-display text-2xl font-bold text-ink">Judul halaman</p>
                            <p class="font-display text-lg font-semibold text-ink">Judul bagian</p>
                            <p class="font-display text-base font-semibold text-ink">Judul kartu</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Body · Inter</p>
                        <p class="mt-2 text-sm leading-relaxed text-ink-soft">
                            Teks utama memakai ukuran 14–16 px dengan tinggi baris longgar agar mudah dipindai.
                            Angka dan label pendek tetap tegas, sementara paragraf panjang mendapat ruang napas.
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-muted">
                            Teks sekunder menggunakan warna muted untuk hierarki yang jelas tanpa mengurangi kontras
                            di bawah ambang aksesibilitas.
                        </p>
                    </div>

                    <div class="rounded-xl border border-line bg-surface-muted/50 p-3">
                        <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Skala</p>
                        <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-[0.6875rem] text-ink-soft">
                            <dt class="text-muted">Display</dt><dd class="text-right font-mono">30–36 px</dd>
                            <dt class="text-muted">Halaman</dt><dd class="text-right font-mono">30 px</dd>
                            <dt class="text-muted">Bagian</dt><dd class="text-right font-mono">18 px</dd>
                            <dt class="text-muted">Body</dt><dd class="text-right font-mono">14 px</dd>
                            <dt class="text-muted">Kecil</dt><dd class="text-right font-mono">12 px</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Buttons --}}
        <x-card
            id="tombol"
            class="scroll-mt-24"
            title="Tombol"
            description="Empat varian utama dengan tiga ukuran. Fokus selalu terlihat dan status nonaktif tidak dapat diklik."
        >
            <div class="space-y-5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-button>Simpan perubahan</x-button>
                    <x-button variant="secondary">Batalkan</x-button>
                    <x-button variant="soft" icon="sparkles">Buat otomatis</x-button>
                    <x-button variant="ghost">Lewati</x-button>
                    <x-button variant="danger" icon="x">Hapus</x-button>
                    <x-button disabled>Nonaktif</x-button>
                </div>

                <div class="flex flex-wrap items-end gap-2.5 border-t border-line pt-5">
                    <x-button size="sm">Ukuran sm</x-button>
                    <x-button size="md">Ukuran md</x-button>
                    <x-button size="lg" icon="arrow-right" icon-position="right">Ukuran lg</x-button>
                    <x-button variant="secondary" icon="copy">Dengan ikon kiri</x-button>
                </div>
            </div>
        </x-card>

        {{-- Badges --}}
        <x-card
            id="badge"
            class="scroll-mt-24"
            title="Badge"
            description="Penanda status ringkas dengan titik indikator opsional."
        >
            <div class="flex flex-wrap items-center gap-2">
                <x-badge dot>Netral</x-badge>
                <x-badge variant="brand" dot>Aktif</x-badge>
                <x-badge variant="accent" icon="sparkles">Baru</x-badge>
                <x-badge variant="success" dot>Siap</x-badge>
                <x-badge variant="warning" dot>Ditunda</x-badge>
                <x-badge variant="danger" dot>Gagal</x-badge>
                <x-badge variant="outline">Fase 3</x-badge>
            </div>
        </x-card>

        {{-- Forms --}}
        <x-card
            id="form"
            class="scroll-mt-24"
            title="Kontrol form"
            description="Label, petunjuk, dan pesan kesalahan terhubung ke input melalui atribut aksesibilitas."
        >
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    label="Nama usaha"
                    name="business_name"
                    placeholder="Contoh: Kopi Senja"
                    hint="Nama ini akan tampil pada dokumen dan laporan."
                />

                <x-input
                    label="Email pemilik"
                    name="owner_email"
                    type="email"
                    icon="globe"
                    placeholder="nama@usaha.id"
                    hint="Digunakan untuk masuk ke workspace."
                />

                <x-input
                    label="Kata sandi"
                    name="password_demo"
                    type="password"
                    error="Kata sandi minimal 12 karakter."
                    placeholder="••••••••••••"
                />

                <x-input
                    label="Kolom nonaktif"
                    name="disabled_demo"
                    value="Belum tersedia pada Fase 1"
                    disabled
                />

                <label class="flex items-start gap-2.5 rounded-xl border border-line bg-surface-muted/50 p-3 sm:col-span-2">
                    <input type="checkbox" checked class="mt-0.5 size-4 rounded border-line text-brand accent-[var(--ui-brand)] focus:ring-2 focus:ring-ring/40">
                    <span>
                        <span class="block text-xs font-semibold text-ink">Preferensi tersimpan lokal</span>
                        <span class="mt-0.5 block text-[0.6875rem] leading-relaxed text-muted">
                            Tema disimpan di <code class="font-mono text-brand">localStorage</code> dengan kunci
                            <code class="font-mono text-brand">usahaflow.theme</code>.
                        </span>
                    </span>
                </label>
            </div>
        </x-card>

        {{-- Surfaces --}}
        <x-card
            id="permukaan"
            class="scroll-mt-24"
            title="Permukaan & elevasi"
            description="Latar, garis, dan bayangan mengikuti tema aktif melalui variabel CSS."
        >
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="space-y-2.5">
                    @foreach ([
                        ['bg-canvas', 'Canvas', 'Latar halaman'],
                        ['bg-surface', 'Surface', 'Kartu dan panel'],
                        ['bg-surface-muted', 'Surface muted', 'Area sekunder dan kontrol'],
                        ['bg-surface-inset', 'Surface inset', 'Blok kode dan sumur'],
                    ] as [$swatch, $name, $usage])
                        <div class="flex items-center gap-3 rounded-xl border border-line p-2.5">
                            <span class="size-9 shrink-0 rounded-lg border border-line {{ $swatch }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-ink">{{ $name }}</p>
                                <p class="text-[0.625rem] text-muted">{{ $usage }}</p>
                            </div>
                            <code class="shrink-0 font-mono text-[0.625rem] text-muted">{{ $swatch }}</code>
                        </div>
                    @endforeach
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-line bg-surface p-4 shadow-card">
                        <p class="text-xs font-semibold text-ink">Elevasi kartu</p>
                        <p class="mt-1 text-[0.6875rem] text-muted">shadow-card</p>
                    </div>

                    <div class="rounded-2xl border border-line bg-surface p-4 shadow-pop">
                        <p class="text-xs font-semibold text-ink">Elevasi popover</p>
                        <p class="mt-1 text-[0.6875rem] text-muted">shadow-pop</p>
                    </div>

                    <div class="rounded-xl border border-line bg-surface p-4">
                        <p class="text-xs font-semibold text-ink">Radius kecil</p>
                        <p class="mt-1 text-[0.6875rem] text-muted">rounded-xl · 14 px</p>
                    </div>

                    <div class="rounded-3xl border border-line bg-surface p-4">
                        <p class="text-xs font-semibold text-ink">Radius besar</p>
                        <p class="mt-1 text-[0.6875rem] text-muted">rounded-3xl · 24 px</p>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Theme behaviour --}}
        <x-card
            id="tema"
            class="scroll-mt-24"
            title="Perilaku tema"
            description="Preferensi dipilih pengguna, diterapkan sebelum paint pertama, dan mengikuti sistem bila diminta."
        >
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'monitor', 'title' => 'Sistem', 'body' => 'Mengikuti prefers-color-scheme dan berubah otomatis saat pengaturan OS berganti.'],
                    ['icon' => 'sun', 'title' => 'Terang', 'body' => 'Memaksa palet terang dengan latar #F8FAFC dan teks #111827.'],
                    ['icon' => 'moon', 'title' => 'Gelap', 'body' => 'Memaksa palet gelap dengan latar #0B1020 dan permukaan bernuansa biru malam.'],
                ] as $option)
                    <div class="rounded-2xl border border-line bg-surface-muted/50 p-4">
                        <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-soft text-brand">
                            <x-icon :name="$option['icon']" class="size-4" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-ink">{{ $option['title'] }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ $option['body'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 rounded-xl border border-line bg-surface-inset p-4">
                <p class="text-[0.625rem] font-semibold uppercase tracking-[0.16em] text-muted">Kontrak implementasi</p>
                <pre class="mt-2 overflow-x-auto font-mono text-[0.6875rem] leading-relaxed text-ink-soft"><code>html.dark                    // kelas tema pada elemen root
data-theme-preference        // system | light | dark
usahaflow.theme              // kunci localStorage
--ui-canvas, --ui-surface    // token mentah, dioverride di .dark</code></pre>
            </div>
        </x-card>
    </div>
</x-layouts.app>
