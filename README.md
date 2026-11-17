# UsahaFlow

Platform operasional usaha untuk penjualan, keuangan, dan inventori — dibangun sebagai
modular monolith Laravel dengan isolasi data per workspace.

> **Status: Fase 2 selesai.** Registrasi, login, verifikasi email, reset kata sandi, workspace
> otomatis, perpindahan workspace, dan isolasi data antar workspace sudah berjalan dan diuji.
> Fase 3 (modul penjualan) belum dimulai.

## Stack

| Lapisan | Teknologi | Versi terpasang |
| --- | --- | --- |
| Framework | Laravel | 13.42.0 |
| Bahasa | PHP | 8.4.27 |
| Database | MySQL | 8.4.7 |
| Tampilan | Blade + Tailwind CSS | Tailwind 4, Vite 8 |
| Interaksi | Alpine.js | 3.17 |
| Font | Inter Variable, Plus Jakarta Sans Variable | fontsource (lokal) |
| Pengujian | PHPUnit | 12.5 |

## URL lokal

| Halaman | URL | Akses |
| --- | --- | --- |
| Masuk | `http://127.0.0.1:8000/login` | Tamu |
| Daftar | `http://127.0.0.1:8000/register` | Tamu |
| Lupa kata sandi | `http://127.0.0.1:8000/forgot-password` | Tamu |
| Verifikasi email | `http://127.0.0.1:8000/email/verify` | Login |
| Ringkasan workspace | `http://127.0.0.1:8000/` | Login + terverifikasi |
| Pelanggan | `http://127.0.0.1:8000/customers` | Login + terverifikasi |
| Design system | `http://127.0.0.1:8000/design` | Login + terverifikasi |
| Health check | `http://127.0.0.1:8000/up` | Publik |

Dashboard dan halaman pelanggan hanya menampilkan data dari workspace aktif. Tidak ada data
bisnis contoh yang dibuat otomatis.

## Mulai cepat

Toolchain proyek ini bersifat portable di `D:\tools`; PHP 8.2 dari XAMPP masih menempati
`PATH`, jadi **selalu panggil PHP 8.4 secara eksplisit**.

```bat
:: 1. Jalankan MySQL lokal (argumen --defaults-file harus pertama)
D:\tools\mysql84\bin\mysqld.exe --defaults-file=D:\tools\mysql84\my.ini

:: 2. Siapkan environment
copy .env.example .env
D:\tools\php84\php.exe artisan key:generate

:: 3. Pasang dependency
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
npm install

:: 4. Migrasi dan build asset
D:\tools\php84\php.exe artisan migrate
npm run build

:: 5. Jalankan server
D:\tools\php84\php.exe artisan serve
```

Buka `/register`, buat akun beserta nama usaha, lalu verifikasi email. Pada lingkungan lokal,
email verifikasi dan reset kata sandi ditulis ke `storage/logs/laravel.log` (driver `log`).

Untuk pengembangan harian, `composer dev` menjalankan server Laravel, queue listener, dan Vite
sekaligus:

```bat
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar dev
```

## Pengujian

```bat
D:\tools\php84\php.exe artisan test --compact
```

Test berjalan pada database MySQL terpisah `usahaflow_test` (lihat `phpunit.xml`) dan memakai
`RefreshDatabase`, sehingga skema selalu dibangun ulang dari migrasi.

Hasil Fase 2: **64 test, 262 assertion, semuanya lolos.** Cakupannya meliputi registrasi,
login/logout, rate limit, verifikasi email, reset kata sandi, pembuatan workspace otomatis,
resolusi dan perpindahan workspace, CRUD pelanggan, kebijakan peran, serta penolakan akses
lintas workspace (baca, ubah, hapus) dengan respons `404`.

## Struktur singkat

```text
app/
  Actions/ProvisionUserWorkspace.php   # workspace + membership owner dalam transaksi
  Enums/WorkspaceRole.php              # owner, admin, member
  Http/Controllers/Auth/               # registrasi, login, verifikasi, reset sandi
  Http/Controllers/CustomerController.php
  Http/Middleware/ResolveWorkspaceContext.php
  Http/Requests/                       # validasi registrasi, login, pelanggan
  Models/                              # User, Workspace, Customer, scope workspace
  Policies/                            # WorkspacePolicy, CustomerPolicy
  Support/                             # SystemStatus, WorkspaceContext
resources/
  css/app.css                          # token desain + Tailwind 4
  js/app.js                            # Alpine + store tema/UI
  views/
    auth/                              # login, register, lupa/reset, verifikasi
    components/                        # button, card, badge, input, alert, layout
    pages/                             # dashboard, pelanggan, design system
routes/web.php                         # rute auth, workspace, pelanggan
tests/Feature/                         # 64 test termasuk isolasi tenant
docs/                                  # dokumentasi proyek
```

## Cakupan Fase 2

Sudah ada:

- Registrasi dengan pembuatan user, workspace, dan keanggotaan owner secara transaksional.
- Login dengan rate limit 5 percobaan per menit, logout yang menginvalidasi sesi.
- Verifikasi email wajib sebelum dashboard; tautan bertanda tangan dan bisa dikirim ulang.
- Lupa kata sandi dan reset kata sandi memakai password broker Laravel.
- Kebijakan kata sandi minimal 8 karakter, mengandung huruf dan angka.
- Workspace aktif disimpan di sesi dan `users.current_workspace_id`, dengan fallback ke
  keanggotaan tertua dan pembuatan workspace otomatis bila belum ada.
- Perpindahan workspace dengan otorisasi keanggotaan.
- Peran `owner`, `admin`, `member` beserta policy workspace dan pelanggan.
- CRUD pelanggan yang ter-scope ke workspace aktif.
- Global scope fail-closed, policy, validasi unique per workspace, dan route model binding
  yang mengembalikan `404` untuk data workspace lain.
- Pengujian isolasi tenant untuk baca, ubah, hapus, daftar, dashboard, dan policy.

Belum ada (Fase 3+):

- Undangan anggota, pengelolaan peran lewat UI, dan transfer kepemilikan.
- Modul penjualan, keuangan, inventori, laporan, dan integrasi pembayaran.
- 2FA, audit log, dan pembatasan sesi per perangkat.
- CI/CD, remote GitHub, dan environment staging/produksi.

## Dokumentasi

- [Arsitektur](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Keamanan](docs/SECURITY.md)
- [Pengembangan](docs/DEVELOPMENT.md)
- [Changelog](docs/CHANGELOG.md)
- [Progres](docs/PROGRESS.md)

## Catatan keamanan

`.env` tidak di-commit dan berisi kredensial lokal. Jangan menyalin kata sandi database ke
dokumentasi atau commit. Detail kebijakan dan batas Fase 2 ada di [docs/SECURITY.md](docs/SECURITY.md).
