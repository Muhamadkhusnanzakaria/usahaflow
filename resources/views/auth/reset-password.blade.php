<x-layouts.guest
    :title="'Reset kata sandi'"
    :heading="'Buat kata sandi baru'"
    :subheading="'Pilih kata sandi yang kuat untuk mengamankan akun dan workspace Anda.'"
>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        @method('POST')

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input
            name="email"
            type="email"
            label="Email"
            icon="mail"
            :value="old('email', $request->string('email'))"
            :error="$errors->first('email')"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@usaha.id"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input
                name="password"
                type="password"
                label="Kata sandi baru"
                icon="lock"
                :error="$errors->first('password')"
                hint="Minimal 8 karakter, berisi huruf dan angka."
                required
                autocomplete="new-password"
                placeholder="Kata sandi baru"
            />

            <x-input
                name="password_confirmation"
                type="password"
                label="Konfirmasi kata sandi"
                icon="lock"
                required
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
            />
        </div>

        <x-button type="submit" full size="lg" icon="key" icon-position="right">
            Simpan kata sandi baru
        </x-button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">Kembali ke halaman masuk</a>
    </p>
</x-layouts.guest>
