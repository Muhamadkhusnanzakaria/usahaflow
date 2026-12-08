# Arsitektur UsahaFlow

Dokumen ini menjelaskan bentuk sistem setelah audit dan pengerasan Fase 7, keputusan yang sudah
ditetapkan, dan batas yang harus dijaga saat modul bisnis ditambahkan.

## 1. Tujuan dan batasan

UsahaFlow adalah SaaS multi-tenant untuk operasional usaha kecil dan menengah. Batasan produk:

- Satu aplikasi Laravel, bukan kumpulan microservice.
- Satu database MySQL bersama, bukan database per tenant.
- Server-rendered Blade + Tailwind CSS + Alpine.js; tanpa SPA React/Vue.
- Isolasi data ditegakkan di lapisan aplikasi (scope, policy, validasi), bukan di lapisan infra.
- Fase 2 mencakup identitas dan workspace; Fase 3 menambahkan modul klien; Fase 4 menambahkan
  modul proyek dan tugas sebagai bukti isolasi tenant yang dapat direplikasi; Fase 5 menambahkan
  invoice, pembayaran manual, dan audit trail keuangan; Fase 6 menambahkan dashboard dan laporan
  yang dihitung dari data aktual; Fase 7 adalah audit dan pengerasan MVP tanpa modul bisnis baru.
  P0 menambahkan fondasi komersial, P1 tautan invoice publik dan data, P2 produk, stok, dan
  penjualan, serta P3 pengeluaran, laporan laba berbasis kas yang sadar retur, retur penjualan
  parsial, ekspor laporan, dan void penjualan tanpa invoice.

## 2. Gaya arsitektur

**Modular monolith**: kode dijalankan sebagai satu proses Laravel, tetapi batas domain dijaga
melalui namespace, folder, dan kontrak internal. Tujuannya mendapatkan kesederhanaan operasional
monolith tanpa mencampur logika penjualan, keuangan, dan inventori dalam satu lapisan global.

**Shared schema multi-tenancy**: semua tenant memakai skema yang sama. Setiap tabel domain wajib
memiliki `workspace_id`. Fase 2–7 menerapkan tiga lapis pertahanan:

1. **Global scope** Eloquent pada `Client`, `Project`, `Task`, `Invoice`, dan `Payment` yang
   menyaring `workspace_id` dan menutup query (`1 = 0`) bila tidak ada workspace aktif.
2. **Policy** yang memeriksa keanggotaan, kecocokan workspace, dan peran untuk setiap aksi.
3. **Route model binding + validasi** yang berjalan setelah konteks workspace tersedia, serta
   unique constraint yang menyertakan `workspace_id`.

> Setiap model domain baru wajib memakai pola yang sama. Jangan menambahkan tabel bisnis tanpa
> global scope, policy, dan test isolasi.

## 3. Diagram konteks

```text
Browser
  │  HTML + CSS + Alpine (satu bundle Vite)
  ▼
Laravel 13 (PHP 8.4)
  ├── Routing web          routes/web.php
  ├── Middleware auth       login, verified, workspace
  ├── Middleware keamanan   SecurityHeaders (CSP, HSTS, nosniff, frame, referrer)
  ├── Controllers           Auth/*, Dashboard, Report, Client, Project, Task, Invoice,
  │                         InvoicePayment, WorkspaceSwitch
  ├── Actions               ProvisionUserWorkspace
  ├── Enums                 WorkspaceRole, ClientType, ClientStatus,
  │                         ProjectStatus, TaskStatus, TaskPriority,
  │                         InvoiceStatus, PaymentMethod
  ├── Policies              WorkspacePolicy, ClientPolicy, ProjectPolicy, TaskPolicy,
  │                         InvoicePolicy, PaymentPolicy
  ├── Support               WorkspaceContext, SystemStatus, ReportPeriod, WorkspaceMetrics
  ├── Blade components      resources/views
  └── Eloquent             MySQL 8.4 (schema usahaflow)
                              │
                              └── usahaflow_test (pengujian)
```

Tidak ada API eksternal, queue worker wajib, atau layanan pihak ketiga. Driver `database` dipakai
untuk session, cache, dan queue. Email lokal memakai driver `log`; test memakai `array`.

## 4. Struktur direktori

```text
app/
  Actions/ProvisionUserWorkspace.php   # buat workspace + membership owner
  Actions/IssueInvoiceAction.php       # terbitkan draf (validasi + audit)
  Actions/RecordInvoicePaymentAction.php
  Actions/DeleteInvoicePaymentAction.php
  Enums/                               # WorkspaceRole, ClientType, ClientStatus,
                                       # ProjectStatus, TaskStatus, TaskPriority,
                                       # InvoiceStatus, PaymentMethod
  Http/
    Controllers/
      Auth/                            # registrasi, login, verifikasi, reset sandi
      ClientController.php             # index/show/create/store/edit/update/archive/restore/destroy
      ProjectController.php            # index/show/create/store/edit/update/destroy
      TaskController.php               # create/store/edit/update/updateStatus/destroy
      InvoiceController.php            # index/show/create/store/edit/update/issue/pdf/destroy
      InvoicePaymentController.php     # store/destroy pembayaran manual
      DashboardController.php          # metrik live workspace + filter periode
      ReportController.php             # laporan pendapatan, piutang, dan operasional
      WorkspaceSwitchController.php
    Middleware/ResolveWorkspaceContext.php
    Middleware/SecurityHeaders.php      # CSP baseline, HSTS (HTTPS), nosniff, frame, referrer
    Requests/                          # RegisterRequest, LoginRequest, client/project/task,
                                       # invoice, dan payment requests
  Models/
    User.php, Workspace.php, Client.php, Project.php, Task.php
    Invoice.php, InvoiceItem.php, Payment.php, InvoiceSequence.php, AuditLog.php
    Scopes/WorkspaceScope.php
  Policies/
    WorkspacePolicy.php, ClientPolicy.php, ProjectPolicy.php, TaskPolicy.php,
    InvoicePolicy.php, PaymentPolicy.php
  Providers/AppServiceProvider.php     # policy, password default, scoped context
  Support/
    Money.php, Formatter.php, InvoiceNumberGenerator.php, InvoiceTotals.php,
    AuditTrail.php, SystemStatus.php, WorkspaceContext.php,
    ReportPeriod.php, WorkspaceMetrics.php
resources/
  css/app.css                          # token + Tailwind
  js/app.js                            # Alpine store
  views/
    auth/                              # login, register, forgot/reset, verify
    components/                        # komponen UI anonim, termasuk period-filter
    components/layouts/                # layout guest dan app
    pages/                             # dashboard, clients, projects, tasks, invoices,
                                       # reports, privacy, design system
    pdf/invoice.blade.php              # template dompdf mandiri (CSS inline)
routes/web.php
database/migrations/                   # 15 migrasi (3 bawaan + 4 Fase 2 + 1 Fase 3 +
                                       # 2 Fase 4 + 5 Fase 5); Fase 6–7 tanpa migrasi
scripts/                               # backup-database.ps1, restore-database.ps1
docs/                                  # arsitektur, database, keamanan, deployment, progres
tests/Feature/                         # 214 test termasuk isolasi tenant, PDF, laporan,
                                       # dan regression suite Phase7HardeningTest
tests/Unit/                            # unit test aritmetika Money dan batas ReportPeriod
```

Rencana penambahan saat modul bisnis dibangun (belum dibuat):

```text
app/Modules/
  Sales/
  Finance/
  Inventory/
  Reporting/
```

Setiap modul nantinya memiliki controller, request, action/service, model, policy, dan test
sendiri. Modul tidak boleh mengakses model modul lain secara langsung untuk operasi tulis;
gunakan action atau kontrak yang jelas.

## 5. Alur autentikasi

```text
GET /register  → RegisteredUserController@create
POST /register → validasi → transaksi:
                   User::create
                   ProvisionUserWorkspace (workspace + owner membership + current_workspace_id)
                 → event Registered (kirim verifikasi email)
                 → Auth::login + session regenerate
                 → redirect /email/verify

POST /login    → LoginRequest@authenticate (rate limit 5/menit per email+IP)
                 → kredensial valid, user belum login
                 → jika 2FA aktif: simpan two_factor.* di sesi
                    → redirect /two-factor-challenge
                 → jika tidak: session regenerate, hapus workspace_id lama,
                    Auth::login, redirect intended / dashboard

POST /two-factor-challenge → TwoFactorChallengeController@store
                 → verifikasi TOTP atau konsumsi kode pemulihan (rate limit 5/menit per user+IP)
                 → Auth::login + session regenerate, hapus workspace_id lama
                 → redirect intended / dashboard

POST /logout   → logout guard web, invalidate session, regenerate token
```

Autentikasi dua faktor bersifat opsional dan dikelola di `/account/security` (middleware
`auth`, `verified`, `workspace`). Secret TOTP dan kode pemulihan disimpan dengan cast `encrypted`
pada `users` dan disembunyikan dari serialisasi. Aktivasi memerlukan konfirmasi kode 6 digit;
penonaktifan dan regenerasi kode memerlukan kata sandi saat ini. Selama challenge, pengguna
belum terautentikasi dan hanya sesi sementara `two_factor.user_id` yang menyimpan status. Setiap
perubahan keamanan ditulis ke audit workspace aktif.

Rute aplikasi memakai middleware `auth`, `verified`, dan `workspace`. Pengguna yang belum
memverifikasi email diarahkan ke `verification.notice`; tautan verifikasi memakai signed URL dan
`EmailVerificationRequest` untuk mencocokkan id dan hash email.

Reset kata sandi memakai password broker Laravel: token disimpan di `password_reset_tokens`,
masa berlaku mengikuti `config/auth.php`, dan permintaan dibatasi `throttle:6,1`. Registrasi
dibatasi `throttle:10,1`; login dibatasi `5/menit` per kombinasi email dan IP. Email dinormalisasi
(`trim` + lowercase) sebelum validasi dan pencarian.

## 6. Alur resolusi workspace

`ResolveWorkspaceContext` berjalan untuk setiap request web setelah autentikasi:

1. Jika tidak ada user, konteks dikosongkan dan request diteruskan.
2. Cari workspace dari sesi `workspace_id`, tetapi hanya jika user masih anggota.
3. Jika tidak ada, pakai `users.current_workspace_id` bila masih valid.
4. Jika tidak ada, pakai keanggotaan tertua (`workspace_user.created_at`, lalu `id`).
5. Jika user belum punya workspace sama sekali, buat workspace baru bernama
   `Ruang Kerja <nama user>` beserta membership owner.
6. Simpan workspace aktif ke `WorkspaceContext`, sesi, dan `users.current_workspace_id`.
7. Bagikan `currentWorkspace`, `currentWorkspaceRole`, dan `userWorkspaces` ke view.

Karena implicit route model binding membutuhkan konteks, middleware diprioritaskan **sebelum**
`SubstituteBindings` di `bootstrap/app.php`. Tanpa urutan ini, global scope fail-closed akan
menolak record milik workspace aktif sendiri.

Perpindahan workspace: `POST /workspaces/{workspace}/switch` memeriksa policy `switch`
(keanggotaan), memperbarui sesi dan kolom `current_workspace_id`, lalu kembali ke dashboard.

## 7. Isolasi tenant

`Client`, `Project`, `Task`, `Invoice`, dan `Payment` memiliki global scope `WorkspaceScope`:

- Dengan konteks: `where <tabel>.workspace_id = <workspace aktif>`.
- Tanpa konteks: `where 1 = 0` (fail-closed, bukan menampilkan semua data).

`ClientPolicy`, `ProjectPolicy`, `TaskPolicy`, `InvoicePolicy`, dan `PaymentPolicy` menambahkan:

| Aksi | Syarat |
| --- | --- |
| `viewAny`, `create` | Workspace aktif ada dan user adalah anggotanya |
| `view`, `update` | record `workspace_id` sama dengan workspace aktif dan user anggota |
| `delete` proyek | Syarat di atas + peran owner/admin |
| `delete` tugas | Syarat di atas (semua anggota) |
| `create`/`update`/`delete`/`issue` invoice | Syarat di atas + peran owner/admin |
| `create`/`delete` pembayaran | Syarat di atas + peran owner/admin |

Route model binding berjalan di dalam scope, sehingga ID milik workspace lain menghasilkan `404`
sebelum policy dijalankan. Ini mencegah kebocoran keberadaan record (IDOR). Validasi unique email
klien juga dibatasi `workspace_id`, sehingga email yang sama boleh ada di workspace berbeda.

Model `Client`, `Project`, dan `Task` memakai `SoftDeletes`. Untuk klien, archive/restore hanyalah
perubahan kolom `status` (`archived`/`active`) sehingga data dan riwayatnya tidak pernah hilang
permanen; untuk proyek, status `on_hold`/`cancelled` menggantikan arsip. Penghapusan proyek
(`destroy`) melakukan soft delete dan terbatas pada owner/admin; penghapusan tugas dibolehkan
untuk semua anggota.

Soft-delete klien tidak menghapus proyek yang merujuknya. `Project::client()` memakai
`withTrashed()` agar label klien historis tetap tampil; form hanya menawarkan klien aktif/arsip,
dan invoice menyimpan snapshot identitas sendiri.

Relasi tugas terikat proyek: membuat tugas di proyek workspace lain menghasilkan `404`, dan
`Task` selalu mewarisi `workspace_id` dari proyeknya (ditentukan server, bukan input). Penanggung
jawab tugas wajib anggota workspace (`exists` divalidasi pada pivot `workspace_user`).

Halaman `/tasks` (`tasks.index`) membaca tugas dari seluruh proyek dalam workspace aktif memakai
global scope dan `TaskPolicy@viewAny`. Filter status/prioritas/penanggung jawab/proyek/tenggat
diterapkan di query, bukan di PHP, dan statistik dihitung dari workspace yang sama. Pembuatan tugas
tetap dilakukan dari detail proyek supaya `workspace_id` selalu diwarisi dari proyek.

Kolom progres tidak disimpan di database: `Project::progressPercent()` menghitung proporsi tugas
berstatus `done` melalui query yang hanya melewati scope workspace (`withoutGlobalScope(
WorkspaceScope::class)`), sedangkan scope soft delete tetap aktif sehingga tugas terhapus tidak
lagi dihitung. Hasilnya deterministik meskipun konteks workspace tidak tersedia.

### Inti keuangan Fase 5

- **Uang**: kolom `subtotal`, `tax_amount`, `total`, `paid_amount`, `unit_price`, `line_total`,
  dan `amount` memakai `DECIMAL(18,2)`; `quantity` memakai `DECIMAL(12,3)`. Semua operasi
  melewati `App\Support\Money` (bcmath) dan dibulatkan half-up hanya pada skala akhir. Cast
  Eloquent mengembalikan string, jadi jangan menjumlahkan langsung dengan operator PHP.
- **Nomor invoice**: `InvoiceNumberGenerator::next()` mengunci baris `invoice_sequences` untuk
  `(workspace_id, periode YYYYMM)` dengan `lockForUpdate` di dalam transaksi pembuatan dan
  menghasilkan `INV/{YYYYMM}/{urutan}`. Unique `(workspace_id, invoice_number)` menjadi jaring
  pengaman terakhir.
- **Snapshot billing**: nama, email, telepon, dan alamat klien disalin ke invoice saat dibuat.
  Snapshot diisi dengan `forceFill` (bukan `fillable`) sehingga payload tidak dapat menimpanya.
- **Mesin status**: `Invoice::recalculatePaymentState()` menjumlahkan pembayaran aktif dan
  menetapkan `issued`/`partially_paid`/`paid`; draf tidak pernah diubah otomatis. Pembayaran
  hanya diterima pada invoice terbit atau parsial dan ditolak bila melebihi sisa tagihan.
- **Transaksi**: pembuatan/ubah invoice, penerbitan, pencatatan pembayaran, dan penghapusan
  pembayaran dibungkus `DB::transaction()`. Untuk melewati scope tenant secara sengaja gunakan
  `withoutGlobalScope(WorkspaceScope::class)`, bukan `withoutGlobalScopes()`, agar scope soft
  delete tetap aktif.
- **Audit trail**: `AuditTrail::record()` menulis ke `audit_logs` (append-only) berisi workspace,
  aktor, aksi, subjek morf, dan properti JSON. Aksi yang dicatat: pembuatan, perubahan,
  penerbitan, penghapusan invoice, pencatatan, dan penghapusan pembayaran.
- **PDF**: `resources/views/pdf/invoice.blade.php` adalah template mandiri dengan CSS inline
  (tanpa aset Vite) agar dapat dirender dompdf di luar siklus request browser. Nama unduhan
  berasal dari nomor invoice dengan `/` diganti `-`.

### Dashboard dan laporan Fase 6

- **Sumber angka tunggal**: `App\Support\WorkspaceMetrics` menjadi satu-satunya tempat agregasi
  dashboard dan laporan. Controller tidak menghitung ulang nominal dan tidak menyimpan statistik.
- **Scope tenant**: seluruh metrik memakai model dengan `WorkspaceScope`, sehingga angka otomatis
  mengikuti workspace aktif dan gagal tertutup tanpa konteks. Laporan tidak menerima
  `workspace_id` dari request.
- **Agregasi SQL**: total klien/proyek, pendapatan, piutang, jatuh tempo, tren bulanan, peringkat
  klien, dan sebaran status dihitung dengan `COUNT`/`SUM`/`GROUP BY`; daftar terbaru memakai
  eager loading dan `withCount` agar tidak terjadi N+1.
- **Periode**: `App\Support\ReportPeriod` memetakan preset `this_month`, `last_month`,
  `last_30_days`, `this_quarter`, `this_year`, `all`, dan `custom` (`from`/`to` format `Y-m-d`).
  Input tidak valid atau rentang terbalik jatuh kembali ke `this_month`, sehingga query string
  yang rusak tidak menghasilkan laporan tidak stabil.
- **Semantik filter**: pendapatan (`SUM(payments.amount)` pembayaran aktif dengan `paid_at` dalam
  periode), jumlah pembayaran, tren bulanan, dan klien teratas mengikuti periode. Piutang
  (`total - paid_amount` untuk invoice `issued`/`partially_paid`), jatuh tempo (`due_date` lampau
  dengan sisa tagihan), klien, dan proyek adalah kondisi saat ini. Perbedaan ini dijelaskan di UI.
- **Uang**: seluruh nominal melewati `Money` dan ditampilkan dengan `Formatter::rupiah()` agar
  format rupiah konsisten di dashboard, laporan, invoice, dan PDF.
- **Tugas mendatang**: status bukan `done`, `due_date` hari ini atau setelahnya, diurutkan dari
  tenggat terdekat; tugas lewat tenggat dihitung terpisah.

## 8. Pengerasan Fase 7

Audit Fase 7 tidak menambah modul bisnis. Perubahan berfokus pada temuan yang memengaruhi keamanan,
kebenaran data, dan kejelasan UI:

- **Keamanan output**: dialog konfirmasi hapus proyek/tugas memakai `@js(...)`, bukan interpolasi
  mentah, sehingga nama berisi kutip atau tag tidak dapat mengeksekusi JavaScript (stored XSS).
- **Header respons**: `SecurityHeaders` menambahkan `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP baseline, dan HSTS saat
  request HTTPS. CSP masih mengizinkan `'unsafe-inline'`/`'unsafe-eval'` karena Alpine dan skrip
  tema pra-paint; ini batasan yang didokumentasikan, bukan CSP ketat berbasis nonce.
- **HTTPS dan proxy**: `APP_FORCE_HTTPS` memaksa skema URL di produksi dan `TRUSTED_PROXIES`
  membatasi proxy yang dipercaya untuk header `X-Forwarded-*`.
- **Zona waktu**: `APP_TIMEZONE` default `Asia/Jakarta`; tanggal jatuh tempo dan laporan mengikuti
  zona aplikasi, bukan asumsi UTC.
- **Jatuh tempo**: hanya tanggal sebelum hari ini yang ditandai lewat tenggat; jatuh tempo hari ini
  atau tanpa tenggat tidak diberi label "telah jatuh tempo".
- **Integritas invoice**: counter `invoice_sequences` memakai `insertOrIgnore` + `lockForUpdate`
  agar pembuatan paralel tidak gagal pada unique `(workspace_id, period)`. Draf boleh menyimpan
  tenggat lampau, tetapi penerbitan menolak tenggat sebelum tanggal terbit.
- **Umpan balik error**: error aksi penerbitan/pembayaran invoice ditampilkan di halaman detail,
  bukan hanya pada field form pembayaran. Form pembayaran tetap terbuka saat validasi gagal.
- **Relasi historis**: `Project::client()` memakai `withTrashed()` sehingga proyek tetap
  menampilkan nama klien yang sudah di-soft-delete; invoice tetap memakai snapshot sendiri.
- **Diagnostik**: informasi versi Laravel/PHP/MySQL hanya tersedia untuk owner/admin di dashboard;
  footer publik tidak mencetak versi framework.
- **Rate limit dan privasi**: registrasi dibatasi 10/menit, login 5/menit, reset sandi 6/menit, dan
  halaman `/privasi` tersedia publik.
- **Operasional**: `.env.production.example`, `docs/DEPLOYMENT.md`, dan skrip PowerShell
  backup/restore menjadi acuan go-live. Staging, SMTP nyata, dan audit visual manual belum
  dijalankan, sehingga status produksi belum diklaim.

## 8b. Fondasi komersial P0

P0 menambahkan lapisan komersial tanpa payment gateway. Alurnya:

1. Setiap workspace memiliki satu `workspace_subscriptions`. Workspace baru mendapat paket Gratis
   dari `ProvisionUserWorkspace` → `StartWorkspaceSubscription`; workspace lama di-backfill migrasi.
2. `App\Support\WorkspaceEntitlements` menentukan paket efektif. Langganan yang tidak memberi akses
   (`expired`, `canceled`, periode lewat) otomatis jatuh kembali ke paket Gratis. Limit dipakai
   controller sebelum membuat klien, proyek, atau invoice, dan sebelum mengundang anggota.
3. Pemilik/admin mengajukan perubahan paket lewat `billing.request`. Permintaan `pending` disimpan
   di `subscription_requests` dan hanya boleh satu per workspace.
4. Admin platform (flag `users.is_platform_admin`, middleware `platform`) meninjau permintaan,
   menerbitkan `platform_invoices` bernomor `PLT/{YYYYMM}/{seq}`, dan menandai lunas. Menandai lunas
   memperpanjang `current_period_end`; aktivasi paket juga dapat dilakukan langsung dari detail
   workspace.
5. `subscriptions:sync` berjalan harian untuk mengubah masa coba dan periode berbayar yang lewat
   menjadi `expired`.

Pengaturan workspace memisahkan `billing_email` dari email akun. Undangan anggota memakai
`workspace_invitations` dengan token 64 karakter, berlaku 7 hari, dan terikat pada satu email.
Kursi dihitung dari anggota aktif + undangan `pending`; undangan yang dibatalkan mengosongkan kursi.
Penerimaan undangan menambahkan pivot `workspace_user` dan mengarahkan pengguna ke workspace tersebut.

Seluruh aksi sensitif (perubahan langganan, invoice platform, permintaan paket, undangan, perubahan
peran) dicatat ke `audit_logs`. Halaman legal publik (`/privasi`, `/syarat-ketentuan`,
`/kebijakan-pengembalian`) memakai layout `x-layouts.legal`.

## 8c. Tautan invoice publik P1

Invoice yang sudah diterbitkan memiliki `public_token` 64 karakter (unik, dibuat oleh
`IssueInvoiceAction`); migrasi mem-backfill invoice non-draf lama. Token tidak fillable dan
disembunyikan dari serialisasi model.

1. `PublicInvoiceController` melayani `GET /invoice/{token}` dan `GET /invoice/{token}/pdf` tanpa
   login. Query memakai `withoutGlobalScope(WorkspaceScope::class)` tetapi **tidak** melepas
   soft delete, sehingga hanya invoice aktif yang cocok dengan token yang dapat dibaca. Draf,
   invoice terhapus, dan token tak dikenal menghasilkan `404`.
2. Respons halaman publik mengirim `Cache-Control: no-store`, `Referrer-Policy: no-referrer`, dan
   `X-Robots-Tag: noindex`; route dibatasi `throttle:60,1`.
3. `POST invoices/{invoice}/send` (owner/admin, `throttle:10,1`) memastikan token ada, lalu
   mengirim `InvoiceMail` ke `client_email` atau email eksplisit. Keberhasilan dicatat sebagai
   `invoice.sent` beserta penerima; kegagalan mailer dikembalikan sebagai error tanpa audit.
4. Detail invoice menampilkan kartu "Bagikan ke klien" dengan tautan, salin, PDF publik, dan
   formulir kirim. Anggota biasa tetap dapat melihat/mengunduh PDF lewat aplikasi, tetapi tidak
   dapat membagikan atau mengirim.
5. Pengingat jatuh tempo berjalan lewat `invoices:send-reminders` (terjadwal 08:00).
   `InvoiceReminderSchedule` memilih invoice berstatus `issued`/`partially_paid` pada jendela
   H-`days_before`, hari jatuh tempo, atau kelipatan interval saat lewat tempo. Command melewati
   `WorkspaceScope` seperti halaman publik, membuat token bila belum ada, mengirim
   `InvoiceReminderMail`, mencatat `last_reminder_at`/`reminder_count`, dan menulis audit
   `invoice.reminder_sent`. Jendela tetap dan penjaga hari yang sama membuat command idempoten;
   invoice lunas, draf, terhapus, atau tanpa email dilewati.

## 8d. Portal klien P1

Portal klien adalah tautan opt-in per klien (`clients.portal_token`, 64 karakter, unik) yang
menampilkan seluruh invoice terbit milik klien tersebut. Token baru dibuat saat owner/admin
mengaktifkan portal; tombol "Perbarui tautan" merotasi token sehingga tautan lama berhenti bekerja.

1. `PublicClientPortalController` melayani `GET /portal/{token}` tanpa login. Pencarian klien
   melewati `WorkspaceScope` tetapi tetap memakai soft delete; token tak dikenal menghasilkan `404`.
2. Query invoice dibatasi `workspace_id` dan `client_id` milik klien tersebut, hanya status
   non-draf, dan hanya invoice yang memiliki `public_token`. Invoice terhapus, draf, klien lain,
   dan workspace lain tidak pernah ikut terbaca.
3. Respons memakai `Cache-Control: no-store`, `Referrer-Policy: no-referrer`, dan
   `X-Robots-Tag: noindex`, dengan route `throttle:60,1`.
4. Halaman klien menampilkan kartu "Portal klien" untuk owner/admin: aktifkan, salin, buka, dan
   perbarui tautan. Detail invoice juga menautkan ke portal bila sudah aktif.
5. Aksi `POST clients/{client}/portal` idempoten dan `POST clients/{client}/portal/rotate`
   merotasi token; keduanya menulis audit `client.portal_enabled`/`client.portal_rotated`.
   Anggota biasa tidak dapat membagikan portal.

## 8e. Ekspor data CSV P1

Owner/admin dapat mengunduh klien, proyek, dan invoice workspace aktif sebagai CSV.

1. `DataExportController` melayani `GET /exports/clients`, `/exports/projects`, dan
   `/exports/invoices` dengan `throttle:10,1`. Otorisasi memakai `WorkspacePolicy@update`, jadi
   hanya owner/admin; anggota mendapat `403`.
2. Query memakai global scope workspace, sehingga file hanya berisi data workspace aktif. Ekspor
   invoice menyertakan draf dan invoice terbit yang belum dihapus; invoice soft-deleted tidak ikut.
3. `CsvExporter` mengalirkan baris dengan `lazy()` agar data besar tidak dimuat sekaligus, menulis
   BOM UTF-8 untuk Excel, dan memberi awalan `'` pada sel yang dimulai `=`, `+`, `-`, `@`, tab,
   atau carriage return agar tidak dieksekusi sebagai formula.
4. Setiap ekspor menulis audit `data.exported` berisi `type` dan `count`. Kartu "Ekspor data" di
   halaman pengaturan workspace menyediakan ketiga unduhan.

## 8f. Impor klien CSV P1

Owner/admin dapat menambahkan klien secara massal lewat unggahan CSV.

1. `ClientController@importForm`/`import` melayani `GET/POST /clients/import`; template tersedia
   di `GET /clients/import/template`. Otorisasi memakai `ClientPolicy@import` (owner/admin) dan
   POST dibatasi `throttle:5,1`.
2. `ImportClientsAction` membaca file (BOM, UTF-8/Windows-1252, delimiter koma atau titik koma),
   memetakan header Inggris/Indonesia, lalu memvalidasi setiap baris dengan aturan yang sama
   seperti form klien: `name` wajib, email unik per workspace, panjang kolom, dan
   `client_type` `individual`/`company`.
3. Seluruh baris divalidasi sebelum transaksi insert. Satu baris gagal → `ValidationException`
   berisi pesan per baris dan tidak ada klien yang dibuat. Duplikat email di dalam file juga
   ditolak.
4. Sebelum insert, sisa kapasitas paket (`clients`) dibandingkan dengan jumlah baris valid; impor
   yang melebihi kapasitas ditolak. Insert berjalan dalam satu transaksi dan menulis audit
   `clients.imported`.
5. Batas teknis: 2 MB dan 1.000 baris per file. Tidak ada mode lewati baris atau penggabungan
   otomatis.

## 8g. Monitoring dan health check P1

Monitoring dipisah menjadi dua lapisan agar probe publik tetap aman dan murah.

1. `HealthCheck` menyediakan `critical()` (database, cache, penyimpanan) dan `extended()`
   (backlog antrean, heartbeat scheduler). Pemeriksaan cache dan penyimpanan melakukan uji
   tulis/baca/hapus nyata; database menjalankan `select 1`.
2. `GET /health` hanya memakai pemeriksaan kritis, dibatasi `throttle:60,1`, dan mengembalikan
   body minimal `{"status":"ok"}` (200) atau `{"status":"unavailable"}` (503) dengan
   `Cache-Control: no-store`. Detail teknis tidak pernah dikirim ke publik.
3. `app:health-check` menjalankan semua pemeriksaan, menampilkan tabel atau JSON (`--json`), dan
   keluar `FAILURE` bila ada yang gagal. Command ini ditujukan untuk cron/monitor eksternal.
4. `app:heartbeat` menulis timestamp ke cache dan dijadwalkan setiap lima menit. Pemeriksaan
   scheduler gagal bila heartbeat tidak ada atau lebih tua dari
   `MONITORING_HEARTBEAT_MAX_AGE_MINUTES` (default 90).
5. Backlog antrean hanya diperiksa saat `QUEUE_CONNECTION=database`; jumlah `jobs` di atas
   `MONITORING_QUEUE_BACKLOG_THRESHOLD` (default 1.000) dianggap gagal. Jumlah `failed_jobs`
   dilaporkan sebagai bagian detail.

## 8h. Impor proyek CSV P1

Owner/admin dapat menambahkan proyek secara massal lewat unggahan CSV.

1. `ProjectController@importForm`/`import` melayani `GET/POST /projects/import`; template tersedia
   di `GET /projects/import/template`. Otorisasi memakai `ProjectPolicy@import` (owner/admin) dan
   POST dibatasi `throttle:5,1`.
2. `ImportProjectsAction` memakai `CsvImport` bersama untuk membaca file, lalu memetakan header
   Inggris/Indonesia. Kolom `name` wajib; `client_email` dan `client_name` opsional; `status`,
   `start_date`, `deadline`, dan `description` mengikuti aturan form proyek.
3. Klien dicocokkan lewat email (case-insensitive) lebih dulu. Jika email kosong, nama harus cocok
   tepat satu klien di workspace; nol atau lebih dari satu hasil dianggap gagal. Query melewati
   `WorkspaceScope` tetapi selalu dibatasi `workspace_id` dan tetap memakai soft delete.
4. Status menerima nilai enum (`planning`, `active`, `on_hold`, `completed`, `cancelled`) maupun
   label Indonesia. Tanggal menerima `YYYY-MM-DD`, `DD/MM/YYYY`, atau `DD-MM-YYYY`; tenggat tidak
   boleh mendahului tanggal mulai.
5. Seluruh baris divalidasi sebelum transaksi insert. Satu baris gagal → tidak ada proyek dibuat.
   Kapasitas paket `projects` dicek lebih dulu, lalu insert berjalan dalam satu transaksi dan
   menulis audit `projects.imported`. Batas teknis: 2 MB dan 1.000 baris.

## 8i. Impor invoice CSV P1

Owner/admin dapat membuat banyak invoice draf lewat unggahan CSV. Impor sengaja tidak menerbitkan
invoice, mencatat pembayaran, atau membuat token publik.

1. `InvoiceController@importForm`/`import` melayani `GET/POST /invoices/import`; template tersedia
   di `GET /invoices/import/template`. Otorisasi memakai `InvoicePolicy@import` (owner/admin) dan
   POST dibatasi `throttle:5,1`.
2. `ImportInvoicesAction` memakai `CsvImport` bersama. Satu baris menghasilkan satu invoice draf
   dengan satu item. Kolom `description` dan `unit_price` wajib; `client_email` atau `client`
   wajib diisi sebagai referensi klien; `quantity` default `1`, `tax_rate` default `0`.
3. Klien dicocokkan lewat `ClientMatcher` yang sama dengan impor proyek: email lebih dulu
   (case-insensitive), lalu nama yang cocok tepat satu klien di workspace. Tanggal memakai
   `CsvDate` dan harus hari ini atau setelahnya.
4. Setelah seluruh baris valid, kuota `invoices_per_month` paket aktif dicek. Insert berjalan dalam
   satu transaksi memakai `CreateDraftInvoiceAction`, sehingga snapshot klien, item, dan total
   dihitung oleh `InvoiceWriter` yang sama dengan form invoice.
5. Audit mencatat `invoices.imported` dengan jumlah invoice, ditambah `invoice.created` per invoice.
   Batas teknis: 2 MB dan 1.000 baris; tidak ada penulisan parsial.

## 8j. Produk dan stok P2

Slice pertama P2 menambahkan master data produk/jasa dan ledger stok. Penjualan yang memakai katalog
ini dibahas pada bagian 8k.

1. `products` menyimpan `workspace_id`, nama, SKU opsional unik per workspace, deskripsi, tipe
   (`product`/`service`), satuan, harga jual, harga modal opsional, `track_stock`, `stock_quantity`
   (decimal 15,3), status aktif, `created_by`, dan soft delete. Produk baru selalu berstok 0.
2. `stock_movements` adalah ledger append-only: `type` (`in`/`out`/`adjustment`), kuantitas
   bertanda, `stock_before`, `stock_after`, catatan, referensi polimorfik opsional, dan
   `created_by`. Tabel ini tidak pernah di-update atau dihapus oleh aplikasi.
3. `RecordStockMovementAction` membuka transaksi, mengunci baris produk (`lockForUpdate`),
   menghitung delta dengan `Money` skala 3, menolak jasa, kuantitas nol, dan hasil negatif, lalu
   menyimpan `stock_quantity` dan baris ledger. Audit `product.stock_recorded` mencatat tipe, delta,
   dan stok akhir.
4. `ProductController` melayani resource `products` dan `POST products/{product}/stock`
   (`throttle:30,1`). Daftar mendukung pencarian nama/SKU serta filter tipe dan status; detail
   menampilkan riwayat stok terbaru.
5. Aturan hapus: produk hanya dapat dihapus saat stok 0. Produk berstok harus dinonaktifkan agar
   riwayat tetap ada. Produk berstok juga tidak dapat diubah menjadi jasa sampai stoknya 0.
6. Otorisasi memakai `ProductPolicy`: semua anggota dapat melihat, menambah, mengubah, dan mencatat
   stok; hapus hanya owner/admin. Scope workspace membuat akses lintas workspace menjadi `404`.

## 8k. Penjualan P2

Slice kedua P2 menambahkan penjualan append-only di atas katalog produk dan menautkannya ke invoice.

1. `sales` menyimpan `workspace_id`, `client_id` opsional, `invoice_id` opsional, `sale_number`
   unik per workspace, `sale_date`, catatan, `subtotal`, `tax_rate`, `tax_amount`, `total`, dan
   `created_by`. `sale_items` membekukan `product_id` opsional, deskripsi, satuan, kuantitas, harga
   satuan, total baris, dan urutan. `sale_sequences` menyimpan counter per workspace/periode.
2. `SaleNumberGenerator` menghasilkan `SAL/{YYYYMM}/{seq}` dengan pola yang sama seperti invoice:
   `insertOrIgnore` lalu `lockForUpdate` di dalam transaksi pemanggil.
3. `CreateSaleAction` membuka transaksi, menolak produk duplikat, memuat produk aktif milik workspace
   lewat query ber-scope, membekukan deskripsi/satuan/harga dari katalog, lalu memanggil
   `SaleWriter` untuk item dan `DocumentTotals` untuk total.
4. Pengurangan stok memakai `RecordStockMovementAction` tipe `out` dengan referensi polimorfik ke
   penjualan, hanya untuk produk yang `tracksStock()`. Stok kurang membatalkan seluruh transaksi.
5. `CreateInvoiceFromSaleAction` mengunci baris penjualan, menolak invoice kedua, mewajibkan klien,
   mengecek kuota `invoices_per_month`, lalu membuat satu draf lewat `CreateDraftInvoiceAction`.
   Nomor, status, snapshot klien, dan `public_token` tetap dikelola jalur invoice yang sama.
6. `DocumentTotals` menjadi satu-satunya jalur hitung subtotal/pajak/total untuk invoice dan
   penjualan; `InvoiceTotals` hanya mendelegasikan. Tidak ada perhitungan uang duplikat.
7. Otorisasi memakai `SalePolicy`: semua anggota dapat melihat dan mencatat penjualan, sedangkan
   pembuatan invoice dan void hanya owner/admin. Scope workspace membuat akses
   lintas workspace menjadi `404`. Penjualan belum memiliki edit/hapus; koreksi dilakukan lewat
   void untuk penjualan tanpa invoice/retur atau retur parsial pada bagian 8n.
8. `VoidSaleAction` mengunci baris penjualan, menolak void ganda, invoice, atau retur yang sudah
   ada, lalu mengembalikan stok produk terlacak lewat `RecordStockMovementAction` tipe `in`. Baris
   `sales` hanya menerima `voided_at`, `voided_by`, dan `void_reason`; nomor, item, dan total tidak
   berubah. Aksi menulis audit `sale.voided`, dan penjualan void tidak dapat dibuatkan invoice atau
   diretur lagi.

## 8l. Pengeluaran P3

Slice pertama P3 menambahkan pencatatan biaya operasional sebagai fondasi laporan laba berbasis kas.

1. `expenses` menyimpan `workspace_id`, `category`, `description` (190 karakter), `amount`
   `decimal(18,2)`, `expense_date`, `notes`, `created_by`, timestamps, dan soft delete. Indeks
   komposit melayani daftar per tanggal dan per kategori.
2. `ExpenseCategory` membatasi kategori pada operasional, pemasaran, gaji, sewa, utilitas, pajak,
   dan lain-lain. Label dan tone badge dikelola enum agar tampilan konsisten.
3. `ExpenseController` menyediakan daftar dengan pencarian deskripsi/catatan, filter kategori, dan
   filter bulan; form tambah/edit, detail, serta soft delete. Ringkasan halaman menampilkan total
   pengeluaran, nilai bulan berjalan, jumlah transaksi bulan berjalan, dan total transaksi.
4. `StoreExpenseRequest` memvalidasi jumlah sebagai literal desimal positif sebelum `Money`
   dipanggil, sehingga input non-numerik ditolak oleh aturan validasi, bukan exception. Tanggal
   tidak boleh melewati hari ini.
5. `ExpensePolicy` mengikuti aturan invoice: semua anggota dapat melihat, sedangkan tambah, ubah,
   dan hapus hanya owner/admin. Scope workspace membuat akses lintas workspace menjadi `404`.
6. Setiap mutasi menulis audit `expense.created`, `expense.updated`, atau `expense.deleted`.
   Penghapusan memakai soft delete agar laporan historis tetap konsisten.

## 8m. Laporan laba P3

Slice kedua P3 menambahkan laporan laba berbasis kas yang menggabungkan invoice, penjualan, dan
pengeluaran tanpa membuat tabel baru.

1. `sale_items.cost_price` menyimpan snapshot harga modal katalog saat penjualan dibuat. Snapshot
   ini nullable karena produk boleh tidak punya harga modal dan baris lama belum memilikinya.
   `CreateSaleAction` dan `SaleWriter` menyalin nilai tersebut; laporan tidak pernah membaca
   `products.cost_price` terbaru sehingga margin historis stabil.
2. `WorkspaceMetrics::paidInvoiceRevenue()` hanya menghitung invoice berstatus `paid`. Tanggal
   pengakuan adalah `MAX(payments.paid_at)` untuk invoice tersebut, sehingga invoice yang dibayar
   bertahap diakui sekali pada pembayaran terakhir dan invoice sebagian tidak dihitung.
3. `expensesTotal()` menjumlahkan pengeluaran pada `expense_date` di dalam periode; laba bersih
   adalah pendapatan kas dikurangi pengeluaran.
4. `costOfGoodsSold()` menjumlahkan `quantity × cost_price` dari `sale_items` yang penjualannya
   tertaut ke invoice lunas pada periode tersebut. Baris tanpa snapshot modal dihitung Rp 0 dan
   jumlahnya dilaporkan agar pengguna tahu margin dapat lebih tinggi dari sebenarnya.
5. Margin kotor adalah laba kotor (`revenue − COGS`) dibagi pendapatan, memakai `Money`; pembagian
   nol dikembalikan sebagai `0.00`.
6. Halaman laporan menampilkan kartu laba, peringatan snapshot modal, dan breakdown pengeluaran per
   kategori; dashboard menampilkan strip ringkas pendapatan bersih, retur, pengeluaran, dan laba
   bersih. Semua agregasi memakai scope workspace sehingga data tenant lain tidak ikut terhitung.
   Perlakuan retur dijelaskan pada bagian 8o.

## 8n. Retur penjualan P3

Slice ketiga P3 menambahkan koreksi penjualan parsial sebagai dokumen baru tanpa mengubah penjualan
asal.

1. `sale_returns` menyimpan `workspace_id`, `sale_id`, nomor `RET/YYYYMM/seq`, tanggal, alasan,
   catatan, `subtotal`, `total`, dan `created_by`. `sale_return_items` menyimpan snapshot
   `sale_item_id`, produk, deskripsi, satuan, kuantitas, harga, modal, dan total baris.
   `sale_return_sequences` menjadi counter nomor per workspace/periode.
2. `RecordSaleReturnAction` membuka transaksi, mengunci penjualan dan item asal, menjumlahkan
   kuantitas yang sudah pernah diretur, lalu menolak item asing, kuantitas nol, atau kuantitas yang
   melebihi sisa. Nilai retur dihitung dari `quantity × unit_price` penjualan asal.
3. Stok hanya dikembalikan lewat `RecordStockMovementAction` tipe `in` dengan referensi ke dokumen
   retur. Jasa dan produk tanpa pelacakan stok tidak menghasilkan pergerakan stok.
4. Retur bersifat append-only: tidak ada edit, hapus, atau void. Penjualan asal, invoice, dan
   pembayaran tidak diubah. Refund tidak diproses otomatis; pengembalian dana dicatat manual sebagai
   pengeluaran agar laporan kas tetap akurat.
5. Semua anggota workspace dapat mencatat retur (`SalePolicy@recordReturn`), sedangkan tampilan retur
   dibatasi ke anggota workspace yang sama (`SaleReturnPolicy`). Setiap retur menulis audit
   `sale_return.created`.

## 8o. Laporan laba sadar retur P3

Laporan laba memakai retur sebagai pengurang pendapatan dan pembalik HPP, tetapi hanya untuk retur
yang terkait pendapatan yang sudah diakui.

1. `WorkspaceMetrics::returnsImpact()` menjumlahkan `sale_returns.total` pada `return_date` di dalam
   periode untuk retur yang penjualannya tertaut invoice berstatus `paid`. Query dimulai dari
   `SaleReturn` agar scope workspace berlaku, lalu join ke `sales` dan `invoices` dengan penjaga
   kolom workspace.
2. Pendapatan bersih (`profitSummary()['revenue']`) = pendapatan invoice lunas − nilai retur.
   `paid_revenue` dan `returns` tetap dikembalikan agar UI dapat menampilkan rincian.
3. HPP neto = HPP penjualan invoice lunas − `quantity × cost_price` snapshot item retur. Jika item
   retur tidak punya snapshot modal, nilainya dihitung Rp 0 dan `missing_return_cost_items`
   dilaporkan sebagai peringatan.
4. Retur pada invoice belum lunas atau penjualan tanpa invoice tidak mengurangi pendapatan karena
   kasnya belum pernah diakui. Jumlah dan nilainya tetap dihitung sebagai `excluded_returns_count`
   dan `excluded_returns_value` lalu ditampilkan sebagai disclosure.
5. Retur diakui pada `return_date`, bukan tanggal invoice atau pembayaran. Retur yang tanggalnya di
   luar periode tidak mengubah laba periode berjalan; HPP neto dapat menjadi negatif bila retur
   periode ini terkait penjualan periode sebelumnya, dan itu diterima sebagai koreksi.
6. Refund tetap manual: retur tidak membuat pembayaran negatif atau jurnal kas. Jika dana benar-benar
   dikembalikan, pengeluaran terpisah harus dicatat agar arus kas akurat.

## 8p. Ekspor laporan CSV/PDF P3

Owner/admin dapat mengunduh laporan laba dan pengeluaran pada periode yang sedang dipilih.

1. `ReportExportController` melayani `GET /reports/export/csv` dan `/reports/export/pdf` dengan
   `throttle:10,1`. Otorisasi memakai `WorkspaceRole::canExportReports()`; anggota tetap dapat
   melihat halaman laporan, tetapi menerima `403` saat mengunduh.
2. Kedua ekspor memakai `ReportPeriod::fromRequest()` sehingga preset dan rentang khusus mengikuti
   filter halaman. Nama file memakai kunci periode, atau `Ymd-Ymd` untuk periode khusus, misalnya
   `usahaflow-laporan-this_month-2026-05-18.csv`.
3. CSV memakai `CsvExporter` dengan layout datar `Bagian, Label, Nilai`: metadata laporan, ringkasan
   laba, pengeluaran per kategori, dan disclosure. Nilai uang ditulis sebagai desimal mentah agar
   mudah diolah spreadsheet.
4. PDF merender `pdf.report` melalui Dompdf A4, memakai `Formatter::rupiah` untuk tampilan, dan
   memuat disclosure yang sama dengan halaman laporan.
5. Setiap unduhan menulis audit `report.exported` berisi format, kunci periode, serta tanggal awal
   dan akhir. Data tetap ter-scope ke workspace aktif.

## 9. Peran

| Peran | Lihat/switch workspace | Ubah workspace | Hapus workspace | Kelola klien | Arsip/pulihkan klien | Hapus klien | Kelola proyek | Hapus proyek | Kelola tugas | Kelola produk | Catat stok | Hapus produk | Kelola penjualan | Buat invoice dari penjualan | Lihat invoice | Kelola invoice | Catat/hapus pembayaran | Lihat pengeluaran | Kelola pengeluaran | Lihat retur | Catat retur | Ekspor laporan |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `owner` | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya |
| `admin` | Ya | Ya | Tidak | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya | Ya |
| `member` | Ya | Tidak | Tidak | Ya | Ya | Tidak | Ya | Tidak | Ya | Ya | Ya | Tidak | Ya | Tidak | Ya | Tidak | Tidak | Ya | Tidak | Ya | Ya | Tidak |

Peran disimpan pada pivot `workspace_user.role` sebagai string backed enum. Dashboard dan laporan
dapat dilihat semua anggota workspace (read-only); halaman laporan tidak menyediakan aksi tulis.
Pemilik dapat mengubah peran admin/anggota dan mengeluarkan anggota lewat halaman Pengaturan; admin
dapat mengundang anggota tetapi tidak dapat mengubah peran atau mengeluarkan anggota. Pemilik juga
dapat mentransfer kepemilikan ke anggota lain dengan konfirmasi kata sandi; pemilik lama menjadi
admin dan transfer dicatat di audit. Membagikan portal klien mengikuti aturan invoice: hanya
owner/admin. Selain peran workspace, flag `users.is_platform_admin` memberi akses ke panel platform
lintas workspace dan tidak diberikan lewat UI.

## 10. Frontend dan design system

- **Tailwind 4** memakai konfigurasi CSS-first. Tidak ada `tailwind.config.js`.
- Token mentah `--ui-*` didefinisikan pada `:root` dan dioverride di `.dark`.
- Blok `@theme inline` memetakan token ke utilitas seperti `bg-surface`, `text-ink`, `border-line`.
- Dark mode memakai `@custom-variant dark (&:where(.dark, .dark *))`, sehingga tema hanya
  bergantung pada kelas di `<html>`.
- Font dimuat lokal dari `@fontsource-variable/*`; tidak ada request ke Google Fonts atau Bunny.
- Layout tamu memakai panel brand gelap di desktop dan form di kanan; di mobile panel brand
  disembunyikan agar form tetap fokus.
- Layout aplikasi memakai sidebar desktop, drawer mobile, topbar berisi workspace dan status
  verifikasi, serta theme toggle.
- Alpine dipakai untuk state klien kecil (tema, drawer); bukan untuk mengambil data.

## 11. Keputusan arsitektur

| Keputusan | Alasan | Konsekuensi |
| --- | --- | --- |
| Modular monolith | Tim kecil, rilis tunggal, operasional sederhana | Disiplin batas modul harus dijaga manual |
| Shared database + `workspace_id` | Biaya operasional rendah, migrasi sederhana | Setiap query wajib ter-scope; kebocoran data = bug kritis |
| Auth manual (tanpa Breeze) | Memakai design system yang sudah ada | Controller/request harus dirawat sendiri |
| Workspace di sesi + kolom user | Cepat, tahan restart sesi, mendukung multi-tab | Perlu validasi keanggotaan setiap resolusi |
| Global scope fail-closed | Kesalahan lupa konteks tidak membocorkan data | Query lintas tenant harus eksplisit `withoutGlobalScope(WorkspaceScope::class)` |
| Uang `DECIMAL` + bcmath | Hasil deterministik tanpa galat float | Aritmetika wajib lewat `Money`; cast Eloquent berupa string |
| Nomor invoice per periode | Urutan mudah dibaca dan direset bulanan | Perlu tabel counter dan lock di dalam transaksi |
| Audit trail di tabel sendiri | Jejak tidak dapat diubah bersama data bisnis | Penulisan audit harus disiplin di setiap aksi sensitif |
| Blade + Alpine | Cepat dibangun, SEO baik, bundel kecil | Interaksi kompleks perlu Alpine yang tertata |
| Tailwind 4 CSS-first | Token dan dark mode satu sumber | Tim harus paham sintaks `@theme` |
| MySQL | Familiar, transaksional, tooling matang | Perlu backup dan migrasi yang disiplin |
| PHPUnit | Standar Laravel, stabil | Tidak memakai Pest |

## 12. Non-goals dan batas saat ini

- Payment gateway, rekonsiliasi pembayaran otomatis, proration, dan penagihan berulang.
- API publik atau mobile app.
- Realtime/broadcasting.
- Pembatasan/peninjauan sesi per perangkat dan alur perubahan email. 2FA TOTP sudah tersedia untuk
  semua akun. Audit trail mencakup aksi keuangan, komersial P0, dan keamanan akun, belum seluruh
  aplikasi.
- Penyuntingan/penghapusan penjualan (void penjualan tanpa invoice dan retur parsial tersedia).
- Laporan terjadwal dan pengiriman laporan lewat email (ekspor laporan CSV/PDF sudah tersedia).
- Diskon per invoice, pajak bertingkat, dan multi-mata uang.
- Dependensi antar tugas, komentar, dan lampiran (daftar tugas lintas proyek sudah tersedia).
- Optimasi performa tingkat lanjut (cache query, queue terpisah).
- Staging/produksi nyata, verifikasi SMTP, tinjauan hukum final, dan audit visual/aksesibilitas
  manual menyeluruh. Karena itu aplikasi belum dinyatakan production ready.

Lihat [DATABASE.md](DATABASE.md) untuk skema dan [SECURITY.md](SECURITY.md) untuk kebijakan
isolasi serta batas keamanan yang masih terbuka.
