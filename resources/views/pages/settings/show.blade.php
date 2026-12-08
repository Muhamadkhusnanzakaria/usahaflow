@php
    $seatLimit = $entitlements?->limit('members');
    $occupiedSeats = $members->count() + $pendingInvitationsCount;
    $canInvite = $seatLimit === null || $occupiedSeats < $seatLimit;
    $initials = fn (string $name): string => collect(explode(' ', $name))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<x-layouts.app :title="'Pengaturan'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Pengaturan</x-badge>
                    <x-badge variant="outline" icon="building">{{ $workspace->name }}</x-badge>
                    <x-badge :variant="$entitlements?->isFree() ? 'neutral' : 'brand'">{{ $entitlements?->plan()->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Workspace &amp; anggota</h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Perbarui identitas workspace, atur peran anggota, dan undang rekan tim. Undangan dikirim lewat
                    email dan hanya berlaku untuk alamat yang diundang.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('billing.show')" variant="secondary" icon="wallet">Langganan</x-button>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card title="Identitas workspace" description="Nama ini tampil di sidebar, invoice, dan email tim.">
                    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <x-input
                            name="name"
                            label="Nama workspace"
                            icon="building"
                            :value="old('name', $workspace->name)"
                            :error="$errors->first('name')"
                            required
                            maxlength="120"
                        />

                        <x-input
                            type="email"
                            name="billing_email"
                            label="Email penagihan"
                            icon="mail"
                            :value="old('billing_email', $workspace->billing_email)"
                            :error="$errors->first('billing_email')"
                            hint="Dipakai admin platform saat mengirim invoice langganan. Boleh berbeda dari email akun."
                            placeholder="keuangan@usaha.id"
                        />

                        <div class="flex justify-end">
                            <x-button type="submit" icon="check">Simpan pengaturan</x-button>
                        </div>
                    </form>
                </x-card>

                <x-card title="Anggota workspace" description="Pemilik dapat mengubah peran admin/anggota dan mengeluarkan anggota." padding="p-0">
                    <x-slot:header>
                        <x-badge variant="neutral">{{ $members->count() }} anggota</x-badge>
                    </x-slot:header>

                    <ul class="divide-y divide-line/80">
                        @foreach ($members as $member)
                            @php
                                $isWorkspaceOwner = $workspace->isOwnedBy($member);
                                $memberRole = \App\Enums\WorkspaceRole::tryFrom((string) $member->pivot->role);
                            @endphp

                            <li class="px-5 py-4 sm:px-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-soft text-xs font-bold text-brand">
                                        {{ $initials($member->name) }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ink">
                                            {{ $member->name }}
                                            @if ((int) $member->getKey() === (int) auth()->id())
                                                <span class="text-[0.6875rem] font-normal text-muted">(Anda)</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-[0.6875rem] text-muted">{{ $member->email }}</p>
                                    </div>

                                    @if ($isWorkspaceOwner)
                                        <x-badge variant="brand">Pemilik</x-badge>
                                    @elseif ($isOwner)
                                        <form method="POST" action="{{ route('settings.members.update', $member) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')

                                            <select
                                                name="role"
                                                aria-label="Peran {{ $member->name }}"
                                                class="block h-9 rounded-xl border border-line bg-surface px-2.5 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                            >
                                                <option value="admin" @selected($memberRole === \App\Enums\WorkspaceRole::Admin)>Admin</option>
                                                <option value="member" @selected($memberRole === \App\Enums\WorkspaceRole::Member)>Anggota</option>
                                            </select>

                                            <x-button type="submit" variant="secondary" size="sm">Simpan</x-button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('settings.members.destroy', $member) }}"
                                            onsubmit="return confirm(@js('Keluarkan '.$member->name.' dari workspace?'))"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <x-button type="submit" variant="ghost" size="sm" icon="trash">
                                                <span class="sr-only">Keluarkan {{ $member->name }}</span>
                                            </x-button>
                                        </form>
                                    @else
                                        <x-badge variant="neutral">{{ $memberRole?->label() ?? 'Anggota' }}</x-badge>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>

                @if ($isOwner && $members->count() > 1)
                    @php
                        $transferCandidates = $members->reject(fn ($member) => $workspace->isOwnedBy($member));
                    @endphp

                    <x-card title="Transfer kepemilikan" description="Pindahkan status pemilik ke anggota lain. Anda akan menjadi admin setelah transfer.">
                        <x-alert variant="warning" class="mb-4">
                            Tindakan ini langsung berlaku dan tidak dapat dibatalkan sendiri. Pemilik baru dapat
                            mengembalikan kepemilikan kepada Anda nanti.
                        </x-alert>

                        <form
                            method="POST"
                            action="{{ route('settings.ownership.transfer') }}"
                            class="space-y-4"
                            onsubmit="return confirm(@js('Transfer kepemilikan workspace '.$workspace->name.'? Anda akan menjadi admin.'))"
                        >
                            @csrf

                            <div class="space-y-1.5">
                                <label for="member_id" class="block text-xs font-semibold text-ink-soft">Pemilik baru</label>

                                <select
                                    id="member_id"
                                    name="member_id"
                                    required
                                    class="block h-10 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-ink transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                >
                                    <option value="">Pilih anggota...</option>
                                    @foreach ($transferCandidates as $candidate)
                                        <option value="{{ $candidate->id }}" @selected(old('member_id') === (string) $candidate->id)>
                                            {{ $candidate->name }} — {{ $candidate->email }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('member_id')
                                    <p class="flex items-center gap-1 text-xs font-medium text-danger">
                                        <x-icon name="alert" class="size-3.5 shrink-0" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <x-input
                                name="current_password"
                                type="password"
                                label="Kata sandi saat ini"
                                :error="$errors->first('current_password')"
                                autocomplete="current-password"
                                required
                            />

                            <x-button type="submit" variant="danger" icon="shield">
                                Transfer kepemilikan
                            </x-button>
                        </form>
                    </x-card>
                @endif

                <x-card title="Undang anggota" description="Kirim undangan lewat email. Undangan aktif memakai satu kursi sampai diterima atau dibatalkan.">
                    @if (! $canInvite)
                        <x-alert variant="warning" class="mb-4">
                            Paket {{ $entitlements?->plan()->name }} hanya mendukung {{ $seatLimit }} anggota.
                            <a href="{{ route('billing.show') }}">Ajukan upgrade paket</a> untuk menambah kursi.
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('settings.invitations.store') }}" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_10rem]">
                            <x-input
                                type="email"
                                name="email"
                                label="Email calon anggota"
                                icon="mail"
                                :value="old('email')"
                                :error="$errors->first('email')"
                                placeholder="rekan@usaha.id"
                                :disabled="! $canInvite"
                            />

                            <div class="space-y-1.5">
                                <label for="role" class="block text-xs font-semibold text-ink-soft">Peran</label>
                                <select
                                    id="role"
                                    name="role"
                                    class="block h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-ring/40"
                                    @disabled(! $canInvite)
                                >
                                    <option value="member" @selected(old('role', 'member') === 'member')>Anggota</option>
                                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                                </select>
                                @error('role')<p class="text-xs font-medium text-danger">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-[0.6875rem] text-muted">
                                Kursi terpakai {{ $occupiedSeats }} / {{ $seatLimit ?? 'tanpa batas' }}.
                                Undangan kedaluwarsa setelah 7 hari.
                            </p>

                            <x-button type="submit" icon="mail" :disabled="! $canInvite">
                                Kirim undangan
                            </x-button>
                        </div>
                    </form>
                </x-card>

                <x-card title="Undangan" description="Bagikan tautan secara manual jika email belum terkirim." padding="p-0">
                    @if ($invitations->isEmpty())
                        <p class="px-5 py-8 text-center text-xs text-muted sm:px-6">Belum ada undangan.</p>
                    @else
                        <ul class="divide-y divide-line/80">
                            @foreach ($invitations as $invitation)
                                <li class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $invitation->email }}</p>
                                            <p class="text-[0.6875rem] text-muted">
                                                {{ $invitation->role?->label() }}
                                                · dikirim {{ $invitation->created_at?->translatedFormat('d M Y H:i') }}
                                                @if ($invitation->inviter)
                                                    oleh {{ $invitation->inviter->name }}
                                                @endif
                                            </p>
                                        </div>

                                        @if ($invitation->accepted_at)
                                            <x-badge variant="success">Diterima</x-badge>
                                        @elseif ($invitation->revoked_at)
                                            <x-badge variant="neutral">Dibatalkan</x-badge>
                                        @elseif ($invitation->expires_at->isPast())
                                            <x-badge variant="danger">Kedaluwarsa</x-badge>
                                        @else
                                            <x-badge variant="warning">Menunggu</x-badge>
                                        @endif
                                    </div>

                                    @if ($invitation->isPending())
                                        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                                            <input
                                                type="text"
                                                readonly
                                                value="{{ $invitation->inviteUrl() }}"
                                                aria-label="Tautan undangan {{ $invitation->email }}"
                                                onclick="this.select()"
                                                class="block h-9 min-w-0 flex-1 rounded-xl border border-line bg-surface-muted px-3 text-[0.6875rem] text-ink-soft"
                                            >

                                            <form
                                                method="POST"
                                                action="{{ route('settings.invitations.destroy', $invitation) }}"
                                                onsubmit="return confirm(@js('Batalkan undangan untuk '.$invitation->email.'?'))"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <x-button type="submit" variant="ghost" size="sm" icon="x">Batalkan</x-button>
                                            </form>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card title="Kursi tim" description="Kapasitas anggota mengikuti paket aktif.">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="font-display text-2xl font-extrabold text-ink">{{ $occupiedSeats }}</p>
                            <p class="text-[0.6875rem] text-muted">kursi terpakai dari {{ $seatLimit ?? 'tanpa batas' }}</p>
                        </div>

                        <x-badge :variant="$canInvite ? 'success' : 'warning'">
                            {{ $canInvite ? 'Tersedia' : 'Penuh' }}
                        </x-badge>
                    </div>

                    @if ($seatLimit !== null)
                        <div class="mt-3">
                            <x-progress
                                :value="$seatLimit > 0 ? min(100, (int) round(($occupiedSeats / $seatLimit) * 100)) : 100"
                                :tone="$canInvite ? 'brand' : 'warning'"
                                label="Pemakaian kursi anggota"
                            />
                        </div>
                    @endif

                    <p class="mt-3 text-[0.6875rem] leading-relaxed text-muted">
                        Kursi dihitung dari anggota aktif dan undangan yang masih menunggu. Batalkan undangan untuk
                        mengosongkan kursi.
                    </p>
                </x-card>

                <x-card title="Keamanan akses" description="Peran menentukan tindakan yang diizinkan.">
                    <ul class="space-y-3 text-xs leading-relaxed text-muted">
                        <li>
                            <span class="font-semibold text-ink">Pemilik</span> — mengelola langganan, anggota, dan seluruh data.
                        </li>
                        <li>
                            <span class="font-semibold text-ink">Admin</span> — mengelola operasional dan dapat mengundang anggota.
                        </li>
                        <li>
                            <span class="font-semibold text-ink">Anggota</span> — bekerja dengan klien, proyek, dan tugas sesuai izin.
                        </li>
                    </ul>
                </x-card>

                <x-card title="Ekspor data" description="Unduh salinan data workspace aktif dalam format CSV.">
                    <div class="space-y-2">
                        <x-button :href="route('exports.clients')" variant="secondary" size="sm" icon="users" full>
                            Ekspor klien (CSV)
                        </x-button>

                        <x-button :href="route('exports.projects')" variant="secondary" size="sm" icon="folder" full>
                            Ekspor proyek (CSV)
                        </x-button>

                        <x-button :href="route('exports.invoices')" variant="secondary" size="sm" icon="receipt" full>
                            Ekspor invoice (CSV)
                        </x-button>
                    </div>

                    <p class="mt-3 text-[0.6875rem] leading-relaxed text-muted">
                        Setiap ekspor dicatat di audit trail. File hanya berisi data workspace aktif.
                    </p>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
