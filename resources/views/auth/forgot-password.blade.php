<x-layouts.guest
    :title="'Lupa kata sandi'"
    :heading="'Atur ulang kata sandi'"
    :subheading="'Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.'"
>
    @if (session('status'))
        <x-alert variant="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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

        <x-button type="submit" full size="lg" icon="arrow-right" icon-position="right">
            Kirim tautan reset
        </x-button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        Ingat kata sandi Anda?
        <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">Kembali ke halaman masuk</a>
    </p>
</x-layouts.guest>
