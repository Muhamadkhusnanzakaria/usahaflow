<x-layouts.app :title="'Keamanan akun'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand" dot>Keamanan akun</x-badge>
                    <x-badge variant="outline" icon="building">{{ $workspace->name }}</x-badge>
                </div>

                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Autentikasi dua faktor
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Tambahkan lapisan kedua saat masuk. Setelah kata sandi benar, UsahaFlow meminta kode
                    6 digit dari aplikasi autentikator Anda.
                </p>
            </div>

            <x-badge :variant="$enabled ? 'success' : 'neutral'" :dot="$enabled">
                {{ $enabled ? 'Aktif' : 'Tidak aktif' }}
            </x-badge>
        </section>

        @if ($errors->has('two_factor'))
            <x-alert variant="danger">{{ $errors->first('two_factor') }}</x-alert>
        @endif

        @if (count($recoveryCodes) > 0)
            <x-card title="Kode pemulihan baru" description="Kode ini hanya ditampilkan sekali. Simpan di tempat aman.">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($recoveryCodes as $code)
                        <code class="rounded-lg border border-line bg-surface-muted px-3 py-2 text-center font-mono text-sm tracking-wider text-ink">
                            {{ $code }}
                        </code>
                    @endforeach
                </div>

                <x-alert variant="warning" class="mt-4">
                    Setiap kode hanya dapat dipakai sekali. Jika kehilangan akses ke aplikasi autentikator,
                    gunakan satu kode ini untuk masuk lalu buat kode baru.
                </x-alert>
            </x-card>
        @endif

        @if ($enabled)
            <x-card title="2FA aktif" description="Akun ini meminta kode autentikator setiap kali masuk.">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Diaktifkan</dt>
                        <dd class="mt-1 font-semibold text-ink">
                            {{ $user->two_factor_confirmed_at?->translatedFormat('d M Y H:i') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">Kode pemulihan tersisa</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $recoveryCodesRemaining }} dari 8</dd>
                    </div>
                </dl>

                @if ($recoveryCodesRemaining <= 2)
                    <x-alert variant="warning" class="mt-4">
                        Kode pemulihan hampir habis. Buat kode baru agar akses darurat tetap tersedia.
                    </x-alert>
                @endif
            </x-card>

            <x-card title="Buat ulang kode pemulihan" description="Kode lama langsung tidak berlaku setelah kode baru dibuat.">
                <form method="POST" action="{{ route('account.security.recovery-codes') }}" class="space-y-4">
                    @csrf

                    <x-input
                        name="password"
                        type="password"
                        label="Kata sandi saat ini"
                        icon="lock"
                        :error="$errors->first('password')"
                        required
                        autocomplete="current-password"
                    />

                    <div class="flex justify-end">
                        <x-button type="submit" variant="secondary" icon="refresh">Buat kode baru</x-button>
                    </div>
                </form>
            </x-card>

            <x-card title="Nonaktifkan 2FA" description="Setelah nonaktif, masuk hanya memerlukan kata sandi.">
                <form
                    method="POST"
                    action="{{ route('account.security.disable') }}"
                    class="space-y-4"
                    onsubmit="return confirm(@js('Nonaktifkan autentikasi dua faktor untuk akun ini?'))"
                >
                    @csrf
                    @method('DELETE')

                    <x-input
                        name="password"
                        type="password"
                        label="Kata sandi saat ini"
                        icon="lock"
                        :error="$errors->first('password')"
                        required
                        autocomplete="current-password"
                    />

                    <div class="flex justify-end">
                        <x-button type="submit" variant="danger" icon="shield">Nonaktifkan 2FA</x-button>
                    </div>
                </form>
            </x-card>
        @elseif ($setupSecret !== null)
            <x-card title="Pindai kode QR" description="Gunakan Google Authenticator, Microsoft Authenticator, 1Password, atau aplikasi TOTP lain.">
                <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                    <div class="shrink-0 rounded-2xl border border-line bg-white p-3" role="img" aria-label="Kode QR untuk autentikasi dua faktor">
                        {!! $qrCodeSvg !!}
                    </div>

                    <div class="min-w-0 flex-1 space-y-3 text-sm leading-relaxed text-muted">
                        <p>Pindai kode QR, lalu masukkan kode 6 digit yang muncul di aplikasi.</p>

                        <div>
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.14em] text-muted">
                                Tidak bisa memindai?
                            </p>
                            <code class="mt-1 block break-all rounded-lg border border-line bg-surface-muted px-3 py-2 font-mono text-xs text-ink">
                                {{ $setupSecret }}
                            </code>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('account.security.confirm') }}" class="mt-5 space-y-4">
                    @csrf

                    <x-input
                        name="code"
                        label="Kode autentikator"
                        icon="shield"
                        :error="$errors->first('code')"
                        required
                        autofocus
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        placeholder="000000"
                    />

                    <div class="flex flex-wrap justify-end gap-2">
                        <x-button :href="route('account.security.show')" variant="ghost">Batal</x-button>
                        <x-button type="submit" icon="check">Aktifkan 2FA</x-button>
                    </div>
                </form>

                <form method="POST" action="{{ route('account.security.cancel') }}" class="mt-3 text-center">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-muted hover:text-ink hover:underline">
                        Batalkan pengaturan
                    </button>
                </form>
            </x-card>
        @else
            <x-card title="2FA belum aktif" description="Aktifkan untuk mengurangi risiko akses tidak sah bila kata sandi bocor.">
                <ul class="space-y-2 text-sm leading-relaxed text-muted">
                    <li class="flex gap-2">
                        <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                        Kode 6 digit berubah setiap 30 detik dan dibuat di perangkat Anda.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                        Delapan kode pemulihan disediakan untuk akses darurat.
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                        Secret dan kode pemulihan disimpan terenkripsi.
                    </li>
                </ul>

                <form method="POST" action="{{ route('account.security.enable') }}" class="mt-5">
                    @csrf
                    <x-button type="submit" icon="shield">Aktifkan autentikasi dua faktor</x-button>
                </form>
            </x-card>
        @endif

        <p class="text-xs leading-relaxed text-muted">
            Kehilangan perangkat dan kode pemulihan berarti Anda tidak dapat masuk. Hubungi pemilik
            workspace atau dukungan sebelum menonaktifkan akses darurat.
        </p>
    </div>
</x-layouts.app>
