<x-layouts.guest
    :title="'Buat akun'"
    :heading="'Buat akun dan workspace'"
    :subheading="'Workspace pertama Anda dibuat otomatis agar bisa langsung mengelola pelanggan.'"
>
    @if (session('status'))
        <x-alert variant="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input
                name="name"
                label="Nama lengkap"
                icon="user"
                :value="old('name')"
                :error="$errors->first('name')"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama Anda"
            />

            <x-input
                name="business_name"
                label="Nama usaha"
                icon="building"
                :value="old('business_name')"
                :error="$errors->first('business_name')"
                required
                autocomplete="organization"
                placeholder="Contoh: Kopi Senja"
            />
        </div>

        <x-input
            name="email"
            type="email"
            label="Email"
            icon="mail"
            :value="old('email')"
            :error="$errors->first('email')"
            required
            autocomplete="email"
            placeholder="nama@usaha.id"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input
                name="password"
                type="password"
                label="Kata sandi"
                icon="lock"
                :error="$errors->first('password')"
                hint="Minimal 8 karakter, berisi huruf dan angka."
                required
                autocomplete="new-password"
                placeholder="Buat kata sandi"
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

        <x-button type="submit" full size="lg" icon="arrow-right" icon-position="right">
            Buat akun dan workspace
        </x-button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">Masuk ke workspace</a>
    </p>

    <p class="mt-5 text-center text-[0.6875rem] leading-relaxed text-muted">
        Dengan mendaftar, Anda menyetujui penggunaan data untuk operasional workspace Anda.
        Tidak ada data bisnis contoh yang dibuat.
    </p>
</x-layouts.guest>
