@php
    $pending = $state === 'pending';
    $headings = [
        'pending' => 'Undangan workspace',
        'accepted' => 'Undangan sudah diterima',
        'revoked' => 'Undangan dibatalkan',
        'expired' => 'Undangan kedaluwarsa',
    ];
@endphp

<x-layouts.guest
    :title="$headings[$state] ?? 'Undangan workspace'"
    :heading="$headings[$state] ?? 'Undangan workspace'"
    subheading="Undangan ini terhubung ke workspace tertentu dan hanya berlaku untuk alamat email yang diundang."
>
    @if (! $pending)
        <x-alert :variant="$state === 'accepted' ? 'success' : 'warning'">
            @if ($state === 'accepted')
                Undangan ini sudah diterima. Masuk ke akun Anda untuk membuka workspace {{ $invitation->workspace->name }}.
            @elseif ($state === 'revoked')
                Undangan ini telah dibatalkan oleh pengirimnya. Minta pemilik workspace mengirim undangan baru.
            @else
                Undangan ini sudah melewati masa berlaku. Minta pemilik workspace mengirim undangan baru.
            @endif
        </x-alert>

        <div class="mt-5 flex flex-col gap-2 sm:flex-row">
            <x-button :href="route('login', ['redirect' => route('invitations.show', ['token' => $invitation->token], absolute: false)])" full icon="arrow-right" icon-position="right">
                Masuk
            </x-button>

            <x-button :href="route('register')" variant="secondary" full>
                Buat akun
            </x-button>
        </div>
    @else
        <div class="rounded-2xl border border-line bg-surface p-5 shadow-card">
            <div class="flex items-center gap-3">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                    <x-icon name="building" class="size-5" />
                </span>

                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-ink">{{ $invitation->workspace->name }}</p>
                    <p class="text-[0.6875rem] text-muted">
                        Diundang oleh {{ $invitation->inviter?->name ?? 'Admin workspace' }}
                    </p>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-line/80 pt-4 text-xs">
                <div>
                    <dt class="text-muted">Peran</dt>
                    <dd class="mt-0.5 font-semibold text-ink">{{ $invitation->role?->label() }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Berlaku sampai</dt>
                    <dd class="mt-0.5 font-semibold text-ink">{{ $invitation->expires_at->translatedFormat('d M Y H:i') }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-muted">Email yang diundang</dt>
                    <dd class="mt-0.5 break-all font-semibold text-ink">{{ $invitation->email }}</dd>
                </div>
            </dl>
        </div>

        @if ($user)
            @if ($emailMatches)
                <form method="POST" action="{{ route('invitations.accept', ['token' => $invitation->token]) }}" class="mt-5 space-y-3">
                    @csrf

                    <x-button type="submit" full size="lg" icon="check">
                        Terima undangan
                    </x-button>
                </form>
            @else
                <x-alert variant="danger" class="mt-5">
                    Anda masuk sebagai <strong>{{ $user->email }}</strong>, tetapi undangan ini ditujukan untuk
                    <strong>{{ $invitation->email }}</strong>. Keluar lalu masuk dengan akun yang sesuai.
                </x-alert>

                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <x-button type="submit" variant="secondary" full icon="logout">Keluar</x-button>
                    </form>

                    <x-button :href="route('dashboard')" variant="ghost" full>
                        Ke dashboard
                    </x-button>
                </div>
            @endif
        @else
            <x-alert variant="info" class="mt-5">
                Masuk dengan email <strong>{{ $invitation->email }}</strong> untuk menerima undangan ini. Belum punya akun?
                Daftar dulu, lalu buka kembali tautan undangan ini.
            </x-alert>

            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                <x-button :href="$loginUrl" full icon="arrow-right" icon-position="right">
                    Masuk untuk menerima
                </x-button>

                <x-button :href="route('register')" variant="secondary" full>
                    Buat akun
                </x-button>
            </div>
        @endif
    @endif
</x-layouts.guest>
