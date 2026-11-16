# UsahaFlow

Platform operasional usaha untuk penjualan, keuangan, dan inventori — dibangun sebagai
modular monolith Laravel dengan isolasi data per workspace.

> **Status: Fase 1 selesai.** Fondasi aplikasi, database, design system, dan pengujian sudah
> berjalan. Fase 2 (autentikasi + workspace) belum dimulai dan menunggu persetujuan.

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

| Halaman | URL |
| --- | --- |
| Ringkasan fondasi | `http://127.0.0.1:8000/` |
| Design system | `http://127.0.0.1:8000/design` |
| Health check | `http://127.0.0.1:8000/up` |

Halaman fondasi hanya menampilkan data runtime nyata (versi framework, koneksi MySQL, jumlah
tabel, status asset). Tidak ada metrik bisnis contoh.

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

Hasil Fase 1: **8 test, 34 assertion, semuanya lolos.**

## Struktur singkat

```text
app/
  Support/SystemStatus.php      # fakta runtime untuk halaman fondasi
resources/
  css/app.css                   # token desain + Tailwind 4
  js/app.js                     # Alpine + store tema/UI
  views/
    components/                 # button, card, badge, input, ikon, sidebar, layout
    pages/                      # dashboard, design-system
routes/web.php                  # dashboard + design system
tests/Feature/                  # pengujian halaman & database
docs/                           # dokumentasi proyek
```

## Cakupan Fase 1

Sudah ada:

- Laravel 13 + PHP 8.4 + MySQL 8.4, koneksi dan migrasi terverifikasi.
- Struktur modular monolith (satu aplikasi, domain dipisah pada fase berikutnya).
- Layout Blade responsif: sidebar desktop, drawer mobile, topbar, footer.
- Design system: token warna light/dark, tipografi lokal, tombol, badge, kartu, input.
- Tema sistem/terang/gelap dengan penyimpanan lokal dan penerapan sebelum paint pertama.
- Halaman ringkasan fondasi dan halaman referensi design system.
- Pengujian fitur untuk halaman, database, dan perilaku tema.
- Dokumentasi arsitektur, database, keamanan, pengembangan, changelog, dan progres.

Belum ada (Fase 2+):

- Autentikasi, registrasi, verifikasi email, reset kata sandi.
- Workspace, undangan anggota, perpindahan workspace.
- Modul penjualan, keuangan, inventori, pelanggan.
- Peran, izin granular, audit log, laporan, integrasi pembayaran.

## Dokumentasi

- [Arsitektur](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Keamanan](docs/SECURITY.md)
- [Pengembangan](docs/DEVELOPMENT.md)
- [Changelog](docs/CHANGELOG.md)
- [Progres](docs/PROGRESS.md)

## Catatan keamanan

`.env` tidak di-commit dan berisi kredensial lokal. Jangan menyalin kata sandi database ke
dokumentasi atau commit. Detail kebijakan ada di [docs/SECURITY.md](docs/SECURITY.md).
