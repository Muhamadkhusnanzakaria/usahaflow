# UsahaFlow

Platform operasional usaha untuk penjualan, keuangan, dan inventori — dibangun sebagai
modular monolith Laravel dengan isolasi data per workspace.

> **Status: Fase 6 selesai.** Fase 2 (registrasi, login, verifikasi email, reset kata sandi,
> workspace otomatis, perpindahan workspace, isolasi data antar workspace), Fase 3 (modul
> manajemen klien), Fase 4 (modul manajemen proyek & tugas), Fase 5 (invoice, pembayaran
> manual, pajak, PDF, audit trail), dan Fase 6 (dashboard & laporan berbasis data nyata) sudah
> berjalan dan diuji. Fase 7 (penjualan, inventori, dan pengaturan) belum dimulai.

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
| PDF | barryvdh/laravel-dompdf | 3.1.2 |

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
| Invoice (daftar) | `http://127.0.0.1:8000/invoices` | Login + terverifikasi |
| Invoice (tambah) | `http://127.0.0.1:8000/invoices/create` | Login + terverifikasi |
| Invoice (detail) | `http://127.0.0.1:8000/invoices/{id}` | Login + terverifikasi |
| Invoice (PDF) | `http://127.0.0.1:8000/invoices/{id}/pdf` | Login + terverifikasi |
| Laporan | `http://127.0.0.1:8000/reports` | Login + terverifikasi |
| Design system | `http://127.0.0.1:8000/design` | Login + terverifikasi |
| Health check | `http://127.0.0.1:8000/up` | Publik |

Dashboard, laporan, klien, proyek, dan invoice hanya menampilkan data dari workspace aktif. Tidak
ada data bisnis contoh yang dibuat otomatis.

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

Hasil Fase 6: **200 test, 978 assertion, semuanya lolos.** Cakupan kumulatifnya meliputi
registrasi, login/logout, rate limit, verifikasi email, reset kata sandi, pembuatan workspace
otomatis, resolusi dan perpindahan workspace, manajemen klien, manajemen proyek, manajemen tugas,
invoice (nomor unik per workspace, snapshot billing, perhitungan pajak dan total, draf/terbit,
validasi, soft delete), pembayaran manual (parsial, penuh, kelebihan bayar ditolak, hapus dan
rekalkulasi status), ekspor PDF, audit trail, kebijakan peran, serta penolakan akses lintas
workspace untuk seluruh operasi dengan respons `404`. Fase 6 menambahkan pengujian batas periode
laporan, angka dashboard/laporan dari data aktual, filter tanggal, isolasi tenant pada laporan,
pengecualian pembayaran yang di-soft-delete, tugas mendatang, dan query agregasi tanpa N+1. Unit
test `Money` memverifikasi aritmetika desimal, persentase, dan pembulatan half-up.

## Struktur singkat

```text
app/
  Actions/ProvisionUserWorkspace.php   # workspace + membership owner dalam transaksi
  Actions/IssueInvoiceAction.php       # terbitkan draf + audit
  Actions/RecordInvoicePaymentAction.php
  Actions/DeleteInvoicePaymentAction.php
  Enums/                               # WorkspaceRole, ClientType, ClientStatus,
                                       # ProjectStatus, TaskStatus, TaskPriority,
                                       # InvoiceStatus, PaymentMethod
  Http/Controllers/Auth/               # registrasi, login, verifikasi, reset sandi
  Http/Controllers/ClientController.php
  Http/Controllers/ProjectController.php
  Http/Controllers/TaskController.php
  Http/Controllers/InvoiceController.php
  Http/Controllers/InvoicePaymentController.php
  Http/Controllers/DashboardController.php  # metrik live workspace
  Http/Controllers/ReportController.php     # laporan per periode
  Http/Middleware/ResolveWorkspaceContext.php
  Http/Requests/                       # validasi registrasi, login, klien, proyek,
                                       # tugas, invoice, pembayaran
  Models/                              # User, Workspace, Client, Project, Task,
                                       # Invoice, InvoiceItem, Payment, InvoiceSequence,
                                       # AuditLog, scope workspace
  Policies/                            # Workspace, Client, Project, Task, Invoice, Payment
  Support/                             # Money, Formatter, InvoiceNumberGenerator,
                                       # InvoiceTotals, AuditTrail, SystemStatus,
                                       # WorkspaceContext, ReportPeriod, WorkspaceMetrics
resources/
  css/app.css                          # token desain + Tailwind 4
  js/app.js                            # Alpine + store tema/UI
  views/
    auth/                              # login, register, lupa/reset, verifikasi
    components/                        # button, card, badge, input, alert, layout, period-filter
    pages/                             # dashboard, klien, proyek, tugas, invoice, laporan,
                                       # design system
    pdf/invoice.blade.php              # template dompdf mandiri
routes/web.php                         # rute auth, workspace, klien, proyek, tugas, invoice, laporan
tests/Unit/MoneyTest.php               # aritmetika desimal
tests/Unit/ReportPeriodTest.php        # batas preset dan validasi rentang tanggal
tests/Feature/                         # 200 test termasuk isolasi tenant, PDF, dan laporan
docs/                                  # dokumentasi proyek
```

## Cakupan Fase 2–6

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
- Modul invoice: item dinamis, nomor `INV/{YYYYMM}/{urutan}` unik per workspace dengan counter
  terkunci, snapshot billing beku, pajak persen, total dihitung server, alur draf/terbit, serta
  soft delete draf.
- Pembayaran manual: pembayaran parsial dan penuh, saldo, penolakan kelebihan bayar, status
  otomatis `issued` → `partially_paid` → `paid`, dan rekalkulasi saat pembayaran dihapus.
- Ekspor PDF invoice dan audit trail append-only untuk aksi keuangan sensitif.
- Dashboard dan laporan berbasis data aktual: total klien, proyek aktif, pendapatan dari
  pembayaran sah, piutang, invoice jatuh tempo, proyek terbaru, tugas mendatang, tren pendapatan
  bulanan, klien teratas, serta sebaran status invoice/proyek.
- Filter periode bersama (`bulan ini`, `bulan lalu`, `30 hari`, `kuartal ini`, `tahun ini`,
  `semua`, dan rentang khusus) dengan batas tanggal tervalidasi. Pendapatan, jumlah pembayaran,
  tren, dan peringkat klien mengikuti periode; piutang, jatuh tempo, klien, dan proyek adalah
  kondisi saat ini.
- Seluruh angka laporan memakai agregasi SQL di `WorkspaceMetrics`, ter-scope ke workspace aktif,
  dan tidak memakai statistik hardcoded.
- Semua nominal memakai `DECIMAL(18,2)` dengan aritmetika bcmath (`App\Support\Money`), tanpa
  float. Tampilan uang memakai `Formatter::rupiah()`.
- Pengujian isolasi tenant untuk detail, ubah, hapus, archive, restore, daftar, dashboard,
  laporan, tambah tugas di proyek asing, invoice, pembayaran, PDF, dan policy.

Belum ada (Fase 7+):

- Undangan anggota, pengelolaan peran lewat UI, dan transfer kepemilikan.
- Modul penjualan, inventori, dan pengaturan workspace.
- Diskon per invoice, pajak bertingkat, dan multi-mata uang.
- Tugas lintas proyek (daftar tugas global) dan dependensi antar tugas.
- 2FA, pembatasan sesi per perangkat, dan alur perubahan email.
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
dokumentasi atau commit. Detail kebijakan dan batas Fase 6 ada di [docs/SECURITY.md](docs/SECURITY.md).
