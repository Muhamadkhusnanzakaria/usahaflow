<x-layouts.guest
    :title="'Verifikasi email'"
    :heading="'Verifikasi email Anda'"
    :subheading="'Satu langkah lagi sebelum masuk ke dashboard workspace.'"
>
    @if (session('status'))
        <x-alert variant="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    <x-alert variant="info" class="mb-5">
        Kami telah mengirim tautan verifikasi ke
        <span class="font-semibold">{{ auth()->user()->email }}</span>.
        Periksa kotak masuk atau folder spam Anda.
    </x-alert>

    <div class="rounded-2xl border border-line bg-surface p-5 shadow-card">
        <div class="flex items-start gap-3">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                <x-icon name="mail" class="size-5" />
            </span>

            <div>
                <p class="text-sm font-semibold text-ink">Belum menerima email?</p>
                <p class="mt-1 text-xs leading-relaxed text-muted">
                    Kirim ulang tautan verifikasi. Tautan lama tetap berlaku hingga kedaluwarsa.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
            @csrf

            <x-button type="submit" variant="secondary" full icon="refresh">
                Kirim ulang email verifikasi
            </x-button>
        </form>
    </div>

    <div class="mt-5 flex flex-col items-center gap-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink">
                <x-icon name="logout" class="size-3.5" />
                Keluar dari akun ini
            </button>
        </form>

        <p class="text-center text-[0.6875rem] text-muted">
            Email: {{ auth()->user()->email }} · Workspace dibuat otomatis saat pendaftaran.
        </p>
    </div>
</x-layouts.guest>
