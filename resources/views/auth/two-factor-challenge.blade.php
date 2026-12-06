<x-layouts.guest
    :title="'Verifikasi dua faktor'"
    :heading="'Verifikasi dua faktor'"
    :subheading="$recovery
        ? 'Masukkan salah satu kode pemulihan yang Anda simpan saat mengaktifkan 2FA.'
        : 'Masukkan kode 6 digit dari aplikasi autentikator Anda.'"
>
    @if ($errors->has('code'))
        <x-alert variant="danger" class="mb-5">{{ $errors->first('code') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf

        @if ($recovery)
            <x-input
                name="recovery_code"
                label="Kode pemulihan"
                icon="key"
                :error="$errors->first('recovery_code')"
                required
                autofocus
                autocomplete="one-time-code"
                placeholder="Contoh: A1B2C3D4E5"
            />
        @else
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
        @endif

        <x-button type="submit" full size="lg" icon="arrow-right" icon-position="right">
            Verifikasi dan masuk
        </x-button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        @if ($recovery)
            <a href="{{ route('two-factor.login') }}" class="font-semibold text-brand hover:underline">
                Gunakan kode autentikator
            </a>
        @else
            <a href="{{ route('two-factor.login', ['recovery' => 1]) }}" class="font-semibold text-brand hover:underline">
                Gunakan kode pemulihan
            </a>
        @endif
    </p>

    <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-xs font-semibold text-muted hover:text-ink hover:underline">
            Batalkan dan kembali ke halaman masuk
        </button>
    </form>
</x-layouts.guest>
