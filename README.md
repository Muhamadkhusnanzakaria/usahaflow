# UsahaFlow

Platform operasional usaha untuk penjualan, keuangan, dan inventori — dibangun sebagai
modular monolith Laravel dengan isolasi data per workspace.

> **Status: P0 (fondasi komersial), P1 (tautan publik, email invoice, pengingat jatuh
> tempo, portal klien, ekspor/impor data, monitoring), P2 (produk, stok, serta penjualan),
> P3 (pengeluaran, laporan laba berbasis kas yang sadar retur, retur penjualan parsial, serta void
> penjualan tanpa invoice), P4 (autentikasi dua faktor TOTP), transfer kepemilikan workspace, serta
> daftar tugas lintas proyek sudah selesai dan terverifikasi lewat test otomatis; belum production ready.** Fase 2
> (registrasi, login, verifikasi
> email, reset kata sandi, workspace otomatis, perpindahan workspace, isolasi data antar
> workspace), Fase 3 (modul manajemen klien), Fase 4 (modul manajemen proyek & tugas), Fase 5
> (invoice, pembayaran manual, pajak, PDF, audit trail), Fase 6 (dashboard & laporan berbasis
> data nyata), dan Fase 7 (audit & hardening produksi) sudah berjalan dan diuji. P0 menambahkan
> paket Gratis/Pro, langganan manual, entitlement, pengaturan workspace, undangan anggota, dan
> halaman legal. P1 menambahkan tautan invoice publik bertoken, pengiriman invoice ke klien
> lewat email, pengingat jatuh tempo otomatis, portal klien untuk riwayat invoice, serta ekspor dan
> impor data CSV. P2 menambahkan master data produk/jasa, ledger stok, dan modul penjualan yang
> mengurangi stok otomatis serta dapat diubah menjadi invoice draf. P3 menambahkan pencatatan
> pengeluaran operasional, laporan laba/margin berbasis invoice lunas dengan snapshot harga modal,
> retur penjualan parsial per item, serta laporan laba sadar retur yang mengurangi pendapatan dan HPP
> untuk retur pada invoice lunas. Void penjualan tanpa invoice/retur mengembalikan stok lewat ledger
> dan menyimpan alasan pembatalan. Laporan laba/pengeluaran dapat diunduh sebagai CSV atau PDF oleh
> owner/admin. P4 menambahkan autentikasi dua faktor TOTP dengan kode pemulihan sekali pakai.
> Payment gateway belum ada; aktivasi paket berbayar masih manual oleh admin platform. Aplikasi
> **belum diklaim production ready** sampai staging, SMTP nyata, tinjauan hukum, dan audit
> visual/aksesibilitas manual diverifikasi sesuai [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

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
| 2FA | pragmarx/google2fa + bacon/bacon-qr-code | 9.1 / 3.1 |

## URL lokal

| Halaman | URL | Akses |
| --- | --- | --- |
| Masuk | `http://127.0.0.1:8000/login` | Tamu |
| Daftar | `http://127.0.0.1:8000/register` | Tamu |
| Lupa kata sandi | `http://127.0.0.1:8000/forgot-password` | Tamu |
| Verifikasi email | `http://127.0.0.1:8000/email/verify` | Login |
| Verifikasi 2FA saat masuk | `http://127.0.0.1:8000/two-factor-challenge` | Login tahap kedua |
| Keamanan akun | `http://127.0.0.1:8000/account/security` | Login + terverifikasi |
| Ringkasan workspace | `http://127.0.0.1:8000/` | Login + terverifikasi |
| Klien (daftar) | `http://127.0.0.1:8000/clients` | Login + terverifikasi |
| Klien (tambah) | `http://127.0.0.1:8000/clients/create` | Login + terverifikasi |
| Klien (detail) | `http://127.0.0.1:8000/clients/{id}` | Login + terverifikasi |
| Proyek (daftar) | `http://127.0.0.1:8000/projects` | Login + terverifikasi |
| Proyek (tambah) | `http://127.0.0.1:8000/projects/create` | Login + terverifikasi |
| Proyek (detail) | `http://127.0.0.1:8000/projects/{id}` | Login + terverifikasi |
| Tugas (semua) | `http://127.0.0.1:8000/tasks` | Login + terverifikasi |
| Tugas (tambah) | `http://127.0.0.1:8000/projects/{id}/tasks/create` | Login + terverifikasi |
| Tugas (edit) | `http://127.0.0.1:8000/tasks/{id}/edit` | Login + terverifikasi |
| Invoice (daftar) | `http://127.0.0.1:8000/invoices` | Login + terverifikasi |
| Invoice (tambah) | `http://127.0.0.1:8000/invoices/create` | Login + terverifikasi |
| Invoice (detail) | `http://127.0.0.1:8000/invoices/{id}` | Login + terverifikasi |
| Invoice (PDF) | `http://127.0.0.1:8000/invoices/{id}/pdf` | Login + terverifikasi |
| Invoice publik | `http://127.0.0.1:8000/invoice/{token}` | Publik (token) |
| Invoice publik (PDF) | `http://127.0.0.1:8000/invoice/{token}/pdf` | Publik (token) |
| Produk (daftar) | `http://127.0.0.1:8000/products` | Login + terverifikasi |
| Penjualan (daftar) | `http://127.0.0.1:8000/sales` | Login + terverifikasi |
| Penjualan (tambah) | `http://127.0.0.1:8000/sales/create` | Login + terverifikasi |
| Penjualan (detail) | `http://127.0.0.1:8000/sales/{id}` | Login + terverifikasi |
| Retur penjualan (tambah) | `http://127.0.0.1:8000/sales/{id}/returns/create` | Login + terverifikasi |
| Retur penjualan (detail) | `http://127.0.0.1:8000/sales/{id}/returns/{return}` | Login + terverifikasi |
| Pengeluaran | `http://127.0.0.1:8000/expenses` | Login + terverifikasi |
| Pengeluaran (tambah) | `http://127.0.0.1:8000/expenses/create` | Login + owner/admin |
| Laporan | `http://127.0.0.1:8000/reports` | Login + terverifikasi |
| Langganan | `http://127.0.0.1:8000/billing` | Login + terverifikasi |
| Pengaturan workspace | `http://127.0.0.1:8000/settings` | Login + owner/admin |
| Panel platform | `http://127.0.0.1:8000/platform` | Login + platform admin |
| Undangan anggota | `http://127.0.0.1:8000/undangan/{token}` | Publik |
| Design system | `http://127.0.0.1:8000/design` | Login + terverifikasi |
| Kebijakan privasi | `http://127.0.0.1:8000/privasi` | Publik |
| Syarat & ketentuan | `http://127.0.0.1:8000/syarat-ketentuan` | Publik |
| Kebijakan pengembalian | `http://127.0.0.1:8000/kebijakan-pengembalian` | Publik |
| Health check | `http://127.0.0.1:8000/up` | Publik |
| Probe kesehatan | `http://127.0.0.1:8000/health` | Publik |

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
email verifikasi, reset kata sandi, dan undangan ditulis ke `storage/logs/laravel.log` (driver
`log`). Workspace baru otomatis mendapat paket Gratis.

Untuk mengelola langganan manual, jadikan akun operasional sebagai platform admin:

```bat
D:\tools\php84\php.exe artisan platform:make-admin admin@contoh.id
```

Cabut akses dengan menambahkan `--revoke`.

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

Workflow CI `.github/workflows/ci.yml` menyiapkan PHP 8.4 + MySQL 8.4, lalu menjalankan Pint, build
Vite, kompilasi Blade, dan seluruh test suite. Workflow belum pernah dijalankan karena repository
belum memiliki remote GitHub.

Hasil P4 + void penjualan + tugas lintas proyek + transfer kepemilikan: **489 test, 2.358 assertion, semuanya lolos.** Cakupan kumulatifnya meliputi
registrasi, login/logout, rate limit, verifikasi email, reset kata sandi, pembuatan workspace
otomatis, resolusi dan perpindahan workspace, manajemen klien, manajemen proyek, manajemen tugas,
invoice (nomor unik per workspace, snapshot billing, perhitungan pajak dan total, draf/terbit,
validasi, soft delete), pembayaran manual (parsial, penuh, kelebihan bayar ditolak, hapus dan
rekalkulasi status), ekspor PDF, audit trail, kebijakan peran, serta penolakan akses lintas
workspace untuk seluruh operasi dengan respons `404`. Fase 6 menambahkan pengujian batas periode
laporan, angka dashboard/laporan dari data aktual, filter tanggal, isolasi tenant pada laporan,
pengecualian pembayaran yang di-soft-delete, tugas mendatang, dan query agregasi tanpa N+1. Unit
test `Money` memverifikasi aritmetika desimal, persentase, dan pembulatan half-up. Fase 7
menambahkan `Phase7HardeningTest` untuk stored XSS pada dialog konfirmasi, logika jatuh tempo,
edit draf invoice bertenggat lampau, task pada proyek terhapus, security header, rate limit
registrasi, halaman privasi, gating diagnostik platform, field tenggat tugas yang benar-benar
dirender, error penerbitan invoice yang tampil, dan label klien setelah soft delete. P0
menambahkan `BillingFoundationTest`, `PlatformAdminTest`, dan `WorkspaceSettingsTest` untuk
langganan, entitlement, panel platform, pengaturan workspace, undangan, dan halaman legal. P1
menambahkan `InvoiceSharingTest` untuk pembuatan token, akses publik, isolasi token, penolakan
draf/soft delete, PDF publik, pengiriman email, dan otorisasi pengiriman, serta
`InvoiceReminderTest` untuk jendela pengingat, idempotensi harian, dan pengulangan saat lewat
tempo, dan `ClientPortalTest` untuk aktivasi/rotasi token portal, isolasi klien/workspace, serta
penolakan draf/invoice terhapus, dan `DataExportTest` untuk isi CSV, isolasi workspace, proteksi
formula injection, serta otorisasi ekspor, dan `ClientImportTest` untuk impor klien
all-or-nothing, header Indonesia, duplikat email, dan batas paket, serta `HealthCheckTest` untuk
probe publik, kegagalan kritis, heartbeat, backlog antrean, dan output JSON, dan
`ProjectImportTest` untuk impor proyek, resolusi klien, validasi tanggal, serta batas paket, dan
`InvoiceImportTest` untuk impor invoice draf, resolusi klien, validasi uang/tanggal, kuota bulanan,
serta jaminan tanpa penerbitan/pembayaran/token publik. P2 menambahkan
`ProductManagementTest` untuk CRUD produk/jasa, SKU unik, aturan stok/hapus, peran, dan render
halaman, `StockMovementTest` untuk stok masuk/keluar/koreksi, stok negatif, jasa, audit, dan ledger,
`ProductIsolationTest` untuk isolasi lintas workspace, `Policies/ProductPolicyTest` untuk
matriks peran produk, `SaleManagementTest` untuk pencatatan penjualan, penomoran, pengurangan stok,
uang eksak, dan konversi invoice, `SaleIsolationTest` untuk isolasi penjualan lintas workspace
termasuk void, serta
`Policies/SalePolicyTest` untuk matriks peran penjualan, pembuatan invoice, dan void. P3 menambahkan
`ExpenseManagementTest` untuk pencatatan, validasi jumlah/tanggal/kategori, update, soft delete,
filter, render halaman, dan peran anggota, `ExpenseIsolationTest` untuk isolasi lintas workspace,
`Policies/ExpensePolicyTest` untuk matriks peran pengeluaran, serta `ProfitReportTest` untuk
pendapatan invoice lunas, HPP snapshot, modal kosong, laba negatif, breakdown kategori, isolasi
tenant, dashboard, batas periode, pengurangan retur/HPP, retur pada invoice belum lunas, retur di
luar periode, dan snapshot modal retur yang kosong. `SaleReturnTest` mencakup retur parsial, batas
sisa, item asing, jasa tanpa stok, peran anggota, render halaman, dan isolasi lintas workspace,
sedangkan `Policies/SaleReturnPolicyTest` menguji matriks tampilan retur. `SaleVoidTest` mencakup
void penjualan tanpa invoice, pengembalian stok lewat ledger, alasan wajib, penolakan invoice/retur/
anggota, jasa tanpa stok, void ganda, dan render badge. `ReportExportTest`
memverifikasi unduhan CSV/PDF, filter periode, isolasi workspace, peran owner/admin, tamu, dan audit
`report.exported`. P4 menambahkan `TwoFactorAuthenticationTest` untuk aktivasi 2FA, login dua
langkah, kode pemulihan sekali pakai, rate limit, regenerasi kode, penonaktifan, enkripsi secret,
dan redirect aman. `TaskIndexTest` memverifikasi daftar tugas lintas proyek, pencarian, filter
status/prioritas/penanggung jawab/proyek/tenggat, statistik workspace aktif, akses anggota, dan
isolasi workspace. `WorkspaceOwnershipTransferTest` mencakup transfer oleh owner, konfirmasi kata
sandi, penolakan admin/self/non-member/lintas workspace, transfer balik oleh pemilik baru, dan
visibilitas form.

## Struktur singkat

```text
app/
  Actions/ProvisionUserWorkspace.php   # workspace + membership owner + langganan awal
  Actions/StartWorkspaceSubscription.php
  Actions/AssignWorkspacePlan.php
  Actions/CreatePlatformInvoice.php
  Actions/MarkPlatformInvoicePaid.php
  Actions/ApproveSubscriptionRequest.php / RejectSubscriptionRequest.php
  Actions/IssueInvoiceAction.php       # terbitkan draf + audit
  Actions/CreateDraftInvoiceAction.php # buat draf dari form maupun impor
  Actions/ImportClientsAction.php      # impor klien CSV all-or-nothing
  Actions/ImportProjectsAction.php     # impor proyek CSV all-or-nothing
  Actions/ImportInvoicesAction.php     # impor invoice draf CSV all-or-nothing
  Actions/RecordInvoicePaymentAction.php
  Actions/DeleteInvoicePaymentAction.php
  Actions/RecordStockMovementAction.php # mutasi stok terkunci + ledger + audit
  Actions/CreateSaleAction.php         # penjualan + snapshot katalog + potong stok
  Actions/CreateInvoiceFromSaleAction.php # penjualan → satu invoice draf
  Actions/VoidSaleAction.php           # void penjualan tanpa invoice/retur + balik stok
  Console/Commands/                    # platform:make-admin, subscriptions:sync,
                                       # invoices:send-reminders, app:health-check, app:heartbeat
  Enums/                               # WorkspaceRole, ClientType, ClientStatus,
                                       # ProjectStatus, TaskStatus, TaskPriority,
                                       # InvoiceStatus, PaymentMethod,
                                       # BillingCycle, SubscriptionStatus,
                                       # PlatformInvoiceStatus, SubscriptionRequestStatus,
                                       # InvoiceReminderKind, ProductType, StockMovementType
  Http/Controllers/Auth/               # registrasi, login, verifikasi 2FA, verifikasi email, reset sandi
  Http/Controllers/AccountSecurityController.php  # pengaturan 2FA akun sendiri
  Http/Controllers/BillingController.php
  Http/Controllers/WorkspaceSettingsController.php
  Http/Controllers/WorkspaceMemberController.php
  Http/Controllers/WorkspaceInvitationController.php
  Http/Controllers/InvitationAcceptanceController.php
  Http/Controllers/Platform/           # dashboard, workspace, invoice, request admin
  Http/Controllers/ClientController.php
  Http/Controllers/ProjectController.php
  Http/Controllers/TaskController.php
  Http/Controllers/ProductController.php  # produk/jasa + pergerakan stok
  Http/Controllers/SaleController.php     # penjualan + buat invoice draf
  Http/Controllers/InvoiceController.php
  Http/Controllers/PublicInvoiceController.php  # tautan invoice publik bertoken
  Http/Controllers/PublicClientPortalController.php  # portal riwayat invoice klien
  Http/Controllers/DataExportController.php  # ekspor CSV klien/proyek/invoice
  Http/Controllers/InvoicePaymentController.php
  Http/Controllers/DashboardController.php  # metrik live workspace
  Http/Controllers/ReportController.php     # laporan per periode
  Http/Controllers/ReportExportController.php  # ekspor laporan CSV/PDF owner/admin
  Http/Middleware/ResolveWorkspaceContext.php
  Http/Middleware/SecurityHeaders.php    # header keamanan + HSTS
  Http/Middleware/EnsurePlatformAdmin.php
  Http/Requests/                       # validasi registrasi, login, klien, proyek,
                                       # tugas, invoice, pembayaran, billing, undangan,
                                       # produk, pergerakan stok, dan penjualan
  Mail/WorkspaceInvitationMail.php
  Mail/InvoiceMail.php                 # kirim invoice + tautan publik ke klien
  Mail/InvoiceReminderMail.php         # pengingat jatuh tempo
  Support/TwoFactorAuthentication.php  # TOTP, QR SVG, kode pemulihan
  Models/                              # User, Workspace, Client, Project, Task, Product,
                                       # StockMovement, Sale, SaleItem, SaleSequence, Invoice,
                                       # InvoiceItem, Payment,
                                       # InvoiceSequence, AuditLog, Plan, WorkspaceSubscription,
                                       # PlatformInvoice, SubscriptionRequest,
                                       # WorkspaceInvitation, scope workspace
  Policies/                            # Workspace, Client, Project, Task, Product, Sale, Invoice,
                                       # Payment
  Support/                             # Money, Formatter, InvoiceNumberGenerator,
                                       # InvoiceTotals, DocumentTotals, SaleNumberGenerator,
                                       # SaleWriter, AuditTrail, SystemStatus,
                                       # WorkspaceContext, ReportPeriod, WorkspaceMetrics,
                                       # WorkspaceEntitlements, PlatformInvoiceNumberGenerator,
                                       # InvoiceReminderSchedule, CsvExporter, CsvImport,
                                       # ClientMatcher, CsvDate, InvoiceWriter, HealthCheck
config/invoices.php                    # jendela pengingat jatuh tempo
config/monitoring.php                  # heartbeat scheduler dan ambang backlog antrean
resources/
  css/app.css                          # token desain + Tailwind 4
  js/app.js                            # Alpine + store tema/UI
  views/
    auth/                              # login, register, lupa/reset, verifikasi
    emails/                            # template email undangan, invoice, dan pengingat
    components/                        # button, card, badge, input, alert, layout, period-filter
    pages/                             # dashboard, klien, portal, proyek, tugas, invoice,
                                       # produk, penjualan, laporan, billing, settings, invitations,
                                       # platform, legal, design system, privacy
    pdf/invoice.blade.php              # template dompdf mandiri
    pdf/report.blade.php               # laporan laba/pengeluaran untuk dompdf
    pages/account/security.blade.php   # pengaturan 2FA akun sendiri
routes/web.php                         # rute auth, workspace, billing, settings, platform,
                                       # laporan, produk, penjualan, invoice publik, dan portal klien
routes/console.php                     # jadwal subscriptions:sync + invoices:send-reminders
scripts/                               # backup-database.ps1, restore-database.ps1
tests/Unit/MoneyTest.php               # aritmetika desimal
tests/Unit/ReportPeriodTest.php        # batas preset dan validasi rentang tanggal
tests/Feature/                         # 489 test termasuk billing, undangan, invoice publik,
                                       # portal klien, ekspor/impor CSV, produk/stok, penjualan,
                                       # monitoring, email/pengingat invoice, isolasi tenant, PDF, dan regresi
docs/                                  # dokumentasi proyek (termasuk DEPLOYMENT.md)
```

## Cakupan Fase 2–7 dan P0–P4

Sudah ada:

- Registrasi dengan pembuatan user, workspace, dan keanggotaan owner secara transaksional.
- Login dengan rate limit 5 percobaan per menit, logout yang menginvalidasi sesi.
- Autentikasi dua faktor TOTP opsional: QR/manual secret, konfirmasi kode, delapan kode pemulihan
  sekali pakai, regenerasi kode, dan penonaktifan dengan kata sandi saat ini. Secret dan kode
  pemulihan disimpan terenkripsi.
- Verifikasi email wajib sebelum dashboard; tautan bertanda tangan dan bisa dikirim ulang.
- Lupa kata sandi dan reset kata sandi memakai password broker Laravel.
- Kebijakan kata sandi minimal 8 karakter, mengandung huruf dan angka.
- Workspace aktif disimpan di sesi dan `users.current_workspace_id`, dengan fallback ke
  keanggotaan tertua dan pembuatan workspace otomatis bila belum ada.
- Perpindahan workspace dengan otorisasi keanggotaan.
- Peran `owner`, `admin`, `member` beserta policy workspace dan klien.
- Transfer kepemilikan workspace oleh owner ke anggota lain lewat Pengaturan, dengan konfirmasi
  kata sandi, audit trail, dan pemilik lama menjadi admin.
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
  penanggung jawab, dan soft delete. Halaman `/tasks` menampilkan tugas dari seluruh proyek
  dengan pencarian, filter status/prioritas/penanggung jawab/proyek/tenggat, serta statistik
  tugas aktif, lewat tenggat, jatuh tempo hari ini, dan selesai.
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
- Hardening Fase 7: dialog konfirmasi memakai `@js(...)`, logika jatuh tempo yang benar untuk
  tanggal null/hari ini, draf invoice bertenggat lampau dapat disunting, counter nomor invoice
  aman untuk pembuatan paralel, task pada proyek terhapus tidak memicu error, security header
  (nosniff, frame deny, referrer, permissions, CSP, HSTS), `APP_FORCE_HTTPS`/`TRUSTED_PROXIES`,
  timezone `APP_TIMEZONE`, throttle registrasi, kebijakan privasi publik, dan skrip backup/restore.
- P0: paket Gratis/Pro dengan harga dan limit dari `config/billing.php`; langganan per workspace
  dengan masa coba opsional dan sinkronisasi kedaluwarsa harian; entitlement yang menegakkan
  batas klien, proyek, invoice bulanan, dan anggota.
- Halaman Langganan untuk melihat paket/pemakaian, mengajukan perubahan paket, dan melihat invoice
  platform. Aktivasi manual oleh admin platform lewat panel `/platform`.
- Pengaturan workspace: nama dan email penagihan, daftar anggota, perubahan peran oleh pemilik,
  pengeluaran anggota, serta undangan email bertoken dengan pembatasan kursi.
- Halaman legal publik: privasi, syarat & ketentuan, dan kebijakan pengembalian.
- Tautan invoice publik bertoken: klien dapat melihat detail dan mengunduh PDF tanpa akun;
  draf dan invoice terhapus tidak pernah dapat diakses lewat token.
- Pengiriman invoice ke klien lewat email memakai tautan publik yang sama, dengan email eksplisit
  sebagai fallback bila snapshot klien tidak punya email.
- Pengingat jatuh tempo otomatis lewat command harian: H-3, hari jatuh tempo, dan setiap 7 hari
  saat lewat tempo; idempoten per hari dan tercatat di audit.
- Portal klien opt-in: satu tautan rahasia menampilkan riwayat invoice klien tanpa login, dapat
  diaktifkan/diperbarui oleh owner/admin, dan hanya memuat invoice terbit milik klien tersebut.
- Ekspor data CSV untuk klien, proyek, dan invoice oleh owner/admin, dengan streaming, BOM UTF-8,
  proteksi formula injection, dan audit `data.exported`.
- Impor klien dari CSV oleh owner/admin: header Inggris/Indonesia, delimiter koma/titik koma,
  validasi per baris, batas paket, dan insert transaksional tanpa data parsial.
- Impor proyek dari CSV oleh owner/admin: klien dihubungkan lewat email atau nama unik, status dan
  tanggal fleksibel, validasi all-or-nothing, batas paket, dan audit `projects.imported`.
- Impor invoice draf dari CSV oleh owner/admin: satu baris menjadi satu invoice dengan satu item,
  klien wajib sudah ada, kuota bulanan dicek, dan impor tidak pernah menerbitkan invoice, mencatat
  pembayaran, atau membuat token publik.
- Produk & stok: master data produk/jasa dengan SKU unik per workspace, harga jual/modal, dan status
  aktif. Ledger stok append-only mencatat stok masuk, keluar, dan koreksi dengan snapshot sebelum/
  sesudah; stok tidak boleh negatif, jasa tidak memiliki stok, dan setiap mutasi diaudit.
- Penjualan: catat transaksi dari katalog dengan harga/satuan yang dibekukan, penomoran
  `SAL/YYYYMM/seq` per workspace, pengurangan stok otomatis untuk produk berstok, dan konversi satu
  penjualan menjadi satu invoice draf. Void tersedia untuk penjualan tanpa invoice/retur: stok
  terlacak dikembalikan, alasan disimpan, dan nomor/item/total tetap utuh. Semua anggota dapat
  mencatat; invoice dan void hanya owner/admin.
- Pengeluaran: catat biaya operasional dengan kategori, jumlah, tanggal, dan catatan; filter per
  kategori/bulan; soft delete dan audit. Semua anggota dapat melihat, mutasi hanya owner/admin.
- Laporan laba: pendapatan invoice lunas (basis kas) dikurangi retur pada invoice lunas, pengeluaran
  periode, laba bersih, margin kotor dari snapshot harga modal item penjualan, serta breakdown
  pengeluaran per kategori. Retur pada invoice belum lunas ditampilkan sebagai disclosure.
- Ekspor laporan laba/pengeluaran ke CSV atau PDF dari halaman laporan oleh owner/admin, mengikuti
  filter periode aktif, ter-scope ke workspace, dan tercatat sebagai `report.exported`.
- Retur penjualan: kembalikan sebagian item dengan nomor `RET/YYYYMM/seq`, stok produk berstok
  bertambah kembali, nilai retur tercatat sebagai dokumen baru, dan penjualan asal tidak berubah.
  Semua anggota dapat mencatat; refund dilakukan manual sebagai pengeluaran.
- Monitoring: probe publik `/health` (200/503, body minimal) dan command `app:health-check`
  (`--json`) untuk database, cache, penyimpanan, backlog antrean, serta heartbeat scheduler
  yang ditulis `app:heartbeat` setiap lima menit.

Belum ada:

- Payment gateway otomatis, rekonsiliasi pembayaran, proration, dan penagihan berulang.
- Trial Pro otomatis sampai durasi masa coba disetujui (`BILLING_TRIAL_DAYS` default `0`).
- Penyuntingan/penghapusan penjualan (void penjualan tanpa invoice/retur dan retur parsial tersedia).
- Laporan terjadwal/email berkala (ekspor laporan CSV/PDF sudah tersedia).
- Tugas: dependensi antar tugas serta komentar/lampiran belum tersedia (daftar tugas lintas proyek
  sudah tersedia; impor klien/proyek/invoice serta ekspor klien/proyek/invoice juga tersedia).
- Diskon per invoice, pajak bertingkat, dan multi-mata uang.
- 2FA TOTP tersedia untuk semua akun. Manajemen sesi per perangkat dan alur perubahan email belum
  tersedia.
- Remote GitHub dan environment staging/produksi otomatis (workflow CI sudah disiapkan, tetapi
  belum dijalankan dan belum ada remote).
- Audit statis layout/komponen sudah dilakukan; screenshot responsif, kontras, dan uji pembaca layar
  manual menyeluruh masih pending.

## Dokumentasi

- [Arsitektur](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Keamanan](docs/SECURITY.md)
- [Pengembangan](docs/DEVELOPMENT.md)
- [Deployment produksi](docs/DEPLOYMENT.md)
- [Changelog](docs/CHANGELOG.md)
- [Progres](docs/PROGRESS.md)

## Catatan keamanan

`.env` tidak di-commit dan berisi kredensial lokal. Jangan menyalin kata sandi database ke
dokumentasi atau commit. Template produksi ada di `.env.production.example`; detail kebijakan dan
batas Fase 7 ada di [docs/SECURITY.md](docs/SECURITY.md), sedangkan langkah deploy ada di
[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).
