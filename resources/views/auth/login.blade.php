<x-layouts.guest
    :title="'Masuk'"
    :heading="'Masuk ke workspace Anda'"
    :subheading="'Gunakan email dan kata sandi akun UsahaFlow untuk melanjutkan.'"
>
    @if (session('status'))
        <x-alert variant="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <x-input
            name="email"
            type="email"
            label="Email"
            icon="mail"
            :value="old('email')"
            :error="$errors->first('email')"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@usaha.id"
        />

        <x-input
            name="password"
            type="password"
            label="Kata sandi"
            icon="lock"
            :error="$errors->first('password')"
            required
            autocomplete="current-password"
            placeholder="Masukkan kata sandi"
        />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-soft">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                    class="size-4 rounded border-line bg-surface text-brand focus:ring-2 focus:ring-ring/40"
                >
                Ingat saya
            </label>

            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand hover:underline">
                Lupa kata sandi?
            </a>
        </div>

        <x-button type="submit" full size="lg" icon="arrow-right" icon-position="right">
            Masuk ke workspace
        </x-button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-brand hover:underline">Buat akun dan workspace</a>
    </p>

    <x-alert variant="info" class="mt-6">
        Email verifikasi dikirim saat pendaftaran. Periksa kotak masuk sebelum membuka dashboard.
    </x-alert>
</x-layouts.guest>
