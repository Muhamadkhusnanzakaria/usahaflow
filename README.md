# UsahaFlow

Platform operasional usaha untuk penjualan, keuangan, dan inventori — dibangun sebagai
modular monolith Laravel dengan isolasi data per workspace.

> **Status: Fase 4 selesai.** Fase 2 (registrasi, login, verifikasi email, reset kata sandi,
> workspace otomatis, perpindahan workspace, isolasi data antar workspace), Fase 3 (modul
> manajemen klien: CRUD, pencarian, filter, detail, catatan, arsip/pulihkan, soft delete), dan
> Fase 4 (modul manajemen proyek & tugas: CRUD, pencarian, filter, penugasan, progres terhitung,
> soft delete) sudah berjalan dan diuji. Fase 5 (penjualan, keuangan, inventori) belum dimulai.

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
| Klien (daftar) | `http://127.0.0.1:8000/clients` | Login + terverifikasi |
| Klien (tambah) | `http://127.0.0.1:8000/clients/create` | Login + terverifikasi |
| Klien (detail) | `http://127.0.0.1:8000/clients/{id}` | Login + terverifikasi |
| Proyek (daftar) | `http://127.0.0.1:8000/projects` | Login + terverifikasi |
| Proyek (tambah) | `http://127.0.0.1:8000/projects/create` | Login + terverifikasi |
| Proyek (detail) | `http://127.0.0.1:8000/projects/{id}` | Login + terverifikasi |
| Tugas (tambah) | `http://127.0.0.1:8000/projects/{id}/tasks/create` | Login + terverifikasi |
| Tugas (edit) | `http://127.0.0.1:8000/tasks/{id}/edit` | Login + terverifikasi |
| Design system | `http://127.0.0.1:8000/design` | Login + terverifikasi |
| Health check | `http://127.0.0.1:8000/up` | Publik |

Dashboard dan halaman klien/proyek hanya menampilkan data dari workspace aktif. Tidak ada data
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

Hasil Fase 4: **138 test, 574 assertion, semuanya lolos.** Cakupan kumulatifnya meliputi registrasi,
login/logout, rate limit, verifikasi email, reset kata sandi, pembuatan workspace otomatis,
resolusi dan perpindahan workspace, manajemen klien (CRUD, pencarian, filter tipe, tab arsip,
detail, archive/restore, soft delete), manajemen proyek (CRUD, pencarian, filter status/klien,
relasi klien, validasi tanggal, progres dari tugas, soft delete), manajemen tugas (CRUD,
penugasan anggota, perubahan status cepat, prioritas, tenggat, filter status/prioritas/penanggung
jawab, soft delete), kebijakan peran, serta penolakan akses lintas workspace (detail, edit,
update, hapus, archive, restore, daftar, dashboard, tambah tugas di proyek asing) dengan respons
`404`.

## Struktur singkat

```text
app/
  Actions/ProvisionUserWorkspace.php   # workspace + membership owner dalam transaksi
  Enums/                               # WorkspaceRole, ClientType, ClientStatus,
                                       # ProjectStatus, TaskStatus, TaskPriority
  Http/Controllers/Auth/               # registrasi, login, verifikasi, reset sandi
  Http/Controllers/ClientController.php
  Http/Controllers/ProjectController.php
  Http/Controllers/TaskController.php
  Http/Middleware/ResolveWorkspaceContext.php
  Http/Requests/                       # validasi registrasi, login, klien, proyek, tugas
  Models/                              # User, Workspace, Client, Project, Task, scope workspace
  Policies/                            # WorkspacePolicy, ClientPolicy, ProjectPolicy, TaskPolicy
  Support/                             # SystemStatus, WorkspaceContext
resources/
  css/app.css                          # token desain + Tailwind 4
  js/app.js                            # Alpine + store tema/UI
  views/
    auth/                              # login, register, lupa/reset, verifikasi
    components/                        # button, card, badge, input, alert, layout
    pages/                             # dashboard, klien, proyek, tugas, design system
routes/web.php                         # rute auth, workspace, klien, proyek, tugas
tests/Feature/                         # 138 test termasuk isolasi tenant
docs/                                  # dokumentasi proyek
```

## Cakupan Fase 2–4

Sudah ada:

- Registrasi dengan pembuatan user, workspace, dan keanggotaan owner secara transaksional.
- Login dengan rate limit 5 percobaan per menit, logout yang menginvalidasi sesi.
- Verifikasi email wajib sebelum dashboard; tautan bertanda tangan dan bisa dikirim ulang.
- Lupa kata sandi dan reset kata sandi memakai password broker Laravel.
- Kebijakan kata sandi minimal 8 karakter, mengandung huruf dan angka.
- Workspace aktif disimpan di sesi dan `users.current_workspace_id`, dengan fallback ke
  keanggotaan tertua dan pembuatan workspace otomatis bila belum ada.
- Perpindahan workspace dengan otorisasi keanggotaan.
- Peran `owner`, `admin`, `member` beserta policy workspace dan klien.
- Modul klien: CRUD, tipe individu/perusahaan, nama perusahaan, alamat, kota, negara,
  pencarian (nama/email/perusahaan), filter tipe, tab aktif/arsip, detail, catatan.
- Arsip dan pulihkan klien (status berubah, data tidak hilang) serta soft delete untuk
  owner/admin.
- Modul proyek: CRUD, klien opsional (wajib satu workspace), status
  perencanaan/berjalan/ditunda/selesai/dibatalkan, tanggal mulai dan tenggat yang tervalidasi,
  pencarian nama/deskripsi, filter status dan klien, halaman detail dengan daftar tugas, serta
  soft delete untuk owner/admin.
- Modul tugas: CRUD di dalam proyek, status todo/berjalan/review/selesai, prioritas
  rendah/sedang/tinggi/mendesak, penugasan ke anggota workspace, tenggat yang tidak boleh
  melewati tenggat proyek, perubahan status cepat dari halaman detail, filter status/prioritas/
  penanggung jawab, dan soft delete.
- Progres proyek selalu dihitung dari proporsi tugas berstatus selesai (tidak ada kolom angka
  manual) dan ditampilkan di dashboard, daftar proyek, dan detail proyek.
- Global scope fail-closed, policy, validasi unique per workspace, dan route model binding
  yang mengembalikan `404` untuk data workspace lain.
- Pengujian isolasi tenant untuk detail, ubah, hapus, archive, restore, daftar, dashboard,
  tambah tugas di proyek asing, dan policy.

Belum ada (Fase 5+):

- Undangan anggota, pengelolaan peran lewat UI, dan transfer kepemilikan.
- Modul penjualan, keuangan, inventori, laporan, dan integrasi pembayaran.
- Tugas lintas proyek (daftar tugas global) dan dependensi antar tugas.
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
dokumentasi atau commit. Detail kebijakan dan batas Fase 3 ada di [docs/SECURITY.md](docs/SECURITY.md).
