<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Kebijakan privasi UsahaFlow — data apa yang dikumpulkan, cara dipakai, dan hak Anda.">

        <title>Kebijakan Privasi · {{ config('app.name', 'UsahaFlow') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        {{-- Resolve the stored theme before first paint to prevent a flash of the wrong palette. --}}
        <script>
            (function () {
                try {
                    var stored = window.localStorage.getItem('usahaflow.theme');
                    var preference = ['system', 'light', 'dark'].indexOf(stored) !== -1 ? stored : 'system';
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var isDark = preference === 'dark' || (preference === 'system' && prefersDark);

                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
                    document.documentElement.dataset.themePreference = preference;
                } catch (error) {
                    document.documentElement.dataset.themePreference = 'system';
                }
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-dvh bg-canvas text-ink antialiased">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-ink"
        >
            Lompat ke konten
        </a>

        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <x-logo :href="auth()->check() ? route('dashboard') : route('login')" />

                <a
                    href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="text-xs font-semibold text-brand transition hover:underline"
                >
                    {{ auth()->check() ? 'Kembali ke dashboard' : 'Masuk' }}
                </a>
            </div>
        </header>

        <main id="konten" class="mx-auto w-full max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
            <p class="text-[0.625rem] font-semibold uppercase tracking-[0.18em] text-brand">Legal</p>

            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Kebijakan Privasi
            </h1>

            <p class="mt-3 text-sm leading-relaxed text-muted">
                Terakhir diperbarui: 20 November 2026. Kebijakan ini menjelaskan data apa yang diproses
                UsahaFlow, mengapa data tersebut diproses, dan hak Anda sebagai pengguna.
            </p>

            <div class="mt-6">
                <x-alert variant="info">
                    Dokumen ini adalah draf operasional untuk MVP. Sebelum peluncuran komersial, tinjau kembali
                    bersama penasihat hukum agar sesuai peraturan perlindungan data yang berlaku di wilayah Anda.
                </x-alert>
            </div>

            <article class="mt-8 space-y-8 text-sm leading-relaxed text-ink-soft">
                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">1. Data yang kami kumpulkan</h2>
                    <ul class="list-disc space-y-1.5 pl-5">
                        <li><span class="font-semibold text-ink">Data akun:</span> nama, alamat email, dan kata sandi yang disimpan sebagai hash.</li>
                        <li><span class="font-semibold text-ink">Data workspace:</span> nama usaha serta data klien, proyek, tugas, invoice, dan pembayaran yang Anda masukkan.</li>
                        <li><span class="font-semibold text-ink">Data teknis:</span> log akses, alamat IP, waktu permintaan, dan cookie sesi yang diperlukan untuk autentikasi.</li>
                    </ul>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">2. Tujuan pemrosesan</h2>
                    <p>
                        Data dipakai untuk menyediakan dan mengamankan layanan: membuat akun, memisahkan data
                        antar workspace, menampilkan laporan keuangan, mengirim email verifikasi atau reset kata
                        sandi, serta mendeteksi penyalahgunaan.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">3. Penyimpanan dan retensi</h2>
                    <p>
                        Data disimpan selama akun dan workspace aktif. Setelah akun dihapus, data dapat disimpan
                        sementara dalam cadangan operasional hingga siklus retensi cadangan berakhir, lalu dihapus
                        atau dianonimkan. Catatan audit keuangan dapat dipertahankan lebih lama untuk kewajiban
                        pembukuan.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">4. Berbagi data</h2>
                    <p>
                        Kami tidak menjual data pengguna. Data hanya dibagikan kepada penyedia layanan yang
                        diperlukan untuk menjalankan aplikasi (misalnya hosting, basis data, dan pengiriman email),
                        atau bila diwajibkan oleh hukum yang berlaku.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">5. Keamanan</h2>
                    <p>
                        Kata sandi di-hash, akses data dibatasi per workspace melalui scope aplikasi dan kebijakan
                        otorisasi, sesi memakai cookie <span class="font-semibold text-ink">HttpOnly</span>, dan
                        koneksi produksi wajib memakai HTTPS. Meski demikian, tidak ada sistem yang sepenuhnya
                        bebas risiko; laporkan insiden ke kontak di bawah.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">6. Hak Anda</h2>
                    <p>
                        Anda dapat meminta akses, koreksi, ekspor, atau penghapusan data akun dan workspace dengan
                        menghubungi pemilik workspace atau kontak kami. Permintaan akan ditindaklanjuti sesuai
                        kewajiban hukum yang berlaku.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">7. Cookie dan penyimpanan lokal</h2>
                    <p>
                        Kami memakai cookie sesi untuk menjaga status login dan token CSRF. Preferensi tema
                        (terang, gelap, atau sistem) disimpan di penyimpanan lokal browser dan tidak dikirim ke
                        server.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">8. Perubahan kebijakan</h2>
                    <p>
                        Kebijakan ini dapat diperbarui seiring perkembangan layanan. Perubahan penting akan
                        diumumkan melalui aplikasi atau email terdaftar.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="font-display text-lg font-bold text-ink">9. Kontak</h2>
                    <p>
                        Pertanyaan tentang privasi dapat dikirim ke
                        <a href="mailto:privasi@usahaflow.id" class="font-semibold text-brand hover:underline">privasi@usahaflow.id</a>.
                    </p>
                </section>
            </article>

            <div class="mt-10 border-t border-line pt-6">
                <a
                    href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-brand"
                >
                    <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                    {{ auth()->check() ? 'Kembali ke dashboard' : 'Kembali ke halaman masuk' }}
                </a>
            </div>
        </main>
    </body>
</html>
