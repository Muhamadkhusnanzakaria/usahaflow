@php
    $initials = collect(explode(' ', $client->name))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<x-layouts.app :title="'Detail Klien'">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <div>
            <a
                href="{{ route('clients.index', $client->status->isArchived() ? ['status' => 'archived'] : []) }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink"
            >
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke klien
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge variant="brand" dot>{{ $currentWorkspace->name }}</x-badge>
                <x-badge variant="outline" icon="{{ $client->client_type === \App\Enums\ClientType::Company ? 'building' : 'user' }}">
                    {{ $client->client_type->label() }}
                </x-badge>
                <x-badge variant="{{ $client->status->isArchived() ? 'warning' : 'success' }}" dot>
                    {{ $client->status->label() }}
                </x-badge>
            </div>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-accent-soft text-lg font-bold text-accent">
                        {{ $initials }}
                    </span>

                    <div class="min-w-0">
                        <h1 class="truncate font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $client->name }}</h1>
                        <p class="truncate text-sm text-muted">{{ $client->company_name ?? 'Klien individu' }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button :href="route('clients.edit', $client)" variant="secondary" size="sm" icon="pencil">
                        Ubah
                    </x-button>

                    @if ($client->status->isArchived())
                        <form method="POST" action="{{ route('clients.restore', $client) }}">
                            @csrf

                            <x-button type="submit" size="sm" icon="refresh">
                                Pulihkan
                            </x-button>
                        </form>
                    @else
                        <form
                            method="POST"
                            action="{{ route('clients.archive', $client) }}"
                            onsubmit="return confirm(@js('Arsipkan '.$client->name.'? Data tetap tersimpan dan dapat dipulihkan.'))"
                        >
                            @csrf

                            <x-button type="submit" size="sm" variant="secondary" icon="archive">
                                Arsipkan
                            </x-button>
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

                            <x-button type="submit" size="sm" variant="ghost" icon="trash">
                                Hapus
                            </x-button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <x-card
                class="lg:col-span-3"
                title="Informasi klien"
                description="Data kontak dan profil klien di workspace ini."
            >
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Nama klien</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $client->name }}</dd>
                    </div>

                    <div>
                        <dt class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Perusahaan</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $client->company_name ?? '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Email</dt>
                        <dd class="mt-1 text-sm text-ink-soft">{{ $client->email ?? '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Telepon</dt>
                        <dd class="mt-1 text-sm text-ink-soft">{{ $client->phone ?? '—' }}</dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-[0.625rem] font-semibold uppercase tracking-[0.14em] text-muted">Alamat</dt>
                        <dd class="mt-1 text-sm text-ink-soft">
                            {{ collect([$client->address, $client->city, $client->country])->filter()->implode(', ') ?: '—' }}
                        </dd>
                    </div>
                </dl>
            </x-card>

            <div class="space-y-6 lg:col-span-2">
                <x-card title="Riwayat data" description="Jejak perubahan klien ini.">
                    <dl class="space-y-3 text-[0.6875rem]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Ditambahkan</dt>
                            <dd class="font-semibold text-ink">{{ $client->created_at?->translatedFormat('d M Y') }}</dd>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Terakhir diubah</dt>
                            <dd class="font-semibold text-ink">{{ $client->updated_at?->translatedFormat('d M Y') }}</dd>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Dibuat oleh</dt>
                            <dd class="truncate font-semibold text-ink">{{ $client->creator?->name ?? 'Sistem' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Catatan" description="Informasi penting tentang klien ini.">
                    @if ($client->notes)
                        <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $client->notes }}</p>
                    @else
                        <p class="rounded-xl border border-dashed border-line bg-surface-muted/40 px-4 py-5 text-center text-xs leading-relaxed text-muted">
                            Belum ada catatan. Tambahkan melalui tombol <span class="font-semibold text-ink">Ubah</span>.
                        </p>
                    @endif
                </x-card>
            </div>
        </div>

        @can('sharePortal', $client)
            <x-card
                title="Portal klien"
                description="Satu tautan rahasia untuk melihat seluruh invoice klien ini tanpa login."
            >
                @if ($client->portal_token)
                    <div class="space-y-4" x-data="{ copied: false, link: @js($client->portalUrl()) }">
                        <div>
                            <label for="client-portal-link" class="block text-xs font-semibold text-ink-soft">Tautan portal</label>

                            <div class="mt-1.5 flex items-center gap-2">
                                <input
                                    id="client-portal-link"
                                    type="text"
                                    readonly
                                    value="{{ $client->portalUrl() }}"
                                    class="h-9 w-full min-w-0 rounded-xl border border-line bg-surface-muted px-3 text-xs text-ink-soft"
                                >

                                <button
                                    type="button"
                                    class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                    @click="navigator.clipboard.writeText(link).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => {})"
                                >
                                    <x-icon name="copy" class="size-3.5" />
                                    <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <x-button :href="$client->portalUrl()" target="_blank" rel="noopener" variant="secondary" size="sm" icon="external-link" iconPosition="right">
                                Buka portal
                            </x-button>

                            <form
                                method="POST"
                                action="{{ route('clients.portal.rotate', $client) }}"
                                onsubmit="return confirm(@js('Perbarui tautan portal? Tautan lama tidak akan bisa dibuka lagi.'))"
                            >
                                @csrf

                                <x-button type="submit" variant="ghost" size="sm" icon="refresh">
                                    Perbarui tautan
                                </x-button>
                            </form>
                        </div>

                        <p class="text-[0.6875rem] leading-relaxed text-muted">
                            Portal hanya menampilkan invoice yang sudah diterbitkan. Draf dan invoice terhapus tidak pernah muncul.
                        </p>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-line bg-surface-muted/40 px-4 py-5 text-center">
                        <p class="text-xs leading-relaxed text-muted">
                            Portal belum aktif. Aktifkan untuk membuat tautan rahasia yang bisa dibagikan ke klien.
                        </p>

                        <form method="POST" action="{{ route('clients.portal.enable', $client) }}" class="mt-3">
                            @csrf

                            <x-button type="submit" size="sm" icon="globe">
                                Aktifkan portal klien
                            </x-button>
                        </form>
                    </div>
                @endif
            </x-card>
        @endcan
    </div>
</x-layouts.app>
