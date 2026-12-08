# Pengembangan

Panduan ini mengasumsikan Windows 11 dan toolchain portable di `D:\tools`. PHP 8.2 dari XAMPP
masih berada di `PATH`, jadi perintah `php` tanpa path akan memakai versi yang salah.

## 1. Toolchain

| Alat | Lokasi | Versi |
| --- | --- | --- |
| PHP CLI | `D:\tools\php84\php.exe` | 8.4.27 |
| Composer | `C:\ProgramData\ComposerSetup\bin\composer.phar` | 2.8.4 |
| MySQL | `D:\tools\mysql84\bin\mysqld.exe` | 8.4.7 |
| Git | `D:\tools\git\cmd\git.exe` | 2.56.1 |
| Node/npm | terpasang di sistem | dipakai oleh Vite 8 |
| Editor | VS Code | — |

Composer dijalankan melalui PHP 8.4:

```bat
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar --version
```

## 2. Menjalankan MySQL

Jika MySQL belum berjalan:

```bat
D:\tools\mysql84\bin\mysqld.exe --defaults-file=D:\tools\mysql84\my.ini
```

Biarkan terminal tersebut terbuka, atau jalankan sebagai background process. Periksa koneksi:

```bat
D:\tools\mysql84\bin\mysqladmin.exe -u root -h 127.0.0.1 ping
```

Menghentikan server dengan rapi:

```bat
D:\tools\mysql84\bin\mysqladmin.exe -u root -h 127.0.0.1 shutdown
```

Urutan argumen penting: `--defaults-file` harus menjadi argumen pertama `mysqld.exe`.

## 3. Setup pertama kali

```bat
copy .env.example .env
D:\tools\php84\php.exe artisan key:generate
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
npm install
D:\tools\php84\php.exe artisan migrate
npm run build
```

Isi `.env`:

- `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=usahaflow`.
- `DB_USERNAME=usahaflow` dan `DB_PASSWORD` sesuai kredensial lokal (jangan di-commit).
- `APP_URL=http://localhost:8000` (atau `http://127.0.0.1:8000`).
- `MAIL_MAILER=log` untuk lokal; email verifikasi/reset ditulis ke `storage/logs/laravel.log`.
- `APP_TIMEZONE=Asia/Jakarta` (default konfigurasi). Set eksplisit bila ingin zona lain; tanggal
  jatuh tempo dan laporan mengikuti nilai ini.

Database dan user dibuat sekali; lihat [DATABASE.md](DATABASE.md) bagian bootstrap.

## 4. Alur kerja harian

Cara termudah, menjalankan server + queue + Vite sekaligus:

```bat
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar dev
```

Atau terpisah:

```bat
:: Terminal 1 — Laravel
D:\tools\php84\php.exe artisan serve

:: Terminal 2 — Vite dengan hot reload
npm run dev
```

Setelah mengubah `.env`, bersihkan cache konfigurasi:

```bat
D:\tools\php84\php.exe artisan config:clear
```

Jika perubahan Blade/CSS tidak muncul:

```bat
D:\tools\php84\php.exe artisan view:clear
npm run build
```

## 5. Akun dan alur autentikasi lokal

1. Buka `/register`, isi nama, nama usaha, email, dan kata sandi (minimal 8 karakter, huruf dan
   angka).
2. Registrasi membuat user, workspace, dan membership owner, lalu mengarahkan ke
   `/email/verify`.
3. Buka `storage/logs/laravel.log`, cari tautan `email/verify/{id}/{hash}`, lalu buka di browser.
4. Setelah verifikasi, dashboard aktif. Logout tersedia di sidebar.

Untuk menguji lupa kata sandi, gunakan tautan di log yang sama. Jangan membuat user demo
melalui SQL di database pengembangan kecuali untuk verifikasi visual singkat; hapus kembali
setelah selesai.

### Billing dan admin platform

Registrasi otomatis memberi workspace baru paket Gratis. Untuk menguji alur berbayar:

```bat
:: Berikan akses panel platform
D:\tools\php84\php.exe artisan platform:make-admin admin@contoh.id

:: Sinkronkan ulang definisi paket dari config/billing.php
D:\tools\php84\php.exe artisan db:seed --class=PlanSeeder
```

Buka `/billing` sebagai pemilik untuk mengajukan paket, lalu `/platform` sebagai admin untuk
menerbitkan invoice dan menandai lunas. `BILLING_TRIAL_DAYS` default `0`; isi hanya untuk menguji
masa coba Pro di lingkungan lokal.

Undangan anggota dikirim lewat mailer yang dikonfigurasi. Dengan driver `log`, tautan undangan
muncul di `storage/logs/laravel.log` dan juga dapat disalin langsung dari halaman Pengaturan.

### Autentikasi dua faktor lokal

1. Masuk, lalu buka `/account/security` dari ikon perisai di topbar atau menu sidebar.
2. Klik **Aktifkan autentikasi dua faktor**, pindai QR dengan aplikasi TOTP (Google Authenticator,
   Microsoft Authenticator, 1Password, atau Authy), lalu masukkan kode 6 digit untuk konfirmasi.
3. Simpan delapan kode pemulihan yang tampil sekali. Logout lalu login kembali untuk menguji
   langkah `/two-factor-challenge`.
4. Untuk menguji kode pemulihan, pilih **Gunakan kode pemulihan** di halaman challenge. Setiap
   kode hanya berlaku sekali.
5. Jika perangkat autentikator hilang dan kode pemulihan habis, nonaktifkan 2FA lewat database
   pengembangan:

```bat
D:\tools\php84\php.exe artisan tinker --execute "App\Models\User::where('email', 'email@contoh.id')->update(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null]);"
```

Jangan menjalankan perintah reset di atas pada data produksi tanpa prosedur dukungan dan audit.
Jam server/perangkat harus sinkron; kode TOTP bergantung pada waktu dan toleransi satu jendela.

## 6. Pengujian

```bat
:: Semua test
D:\tools\php84\php.exe artisan test --compact

:: Satu file
D:\tools\php84\php.exe artisan test --compact tests/Feature/ClientIsolationTest.php

:: Satu test
D:\tools\php84\php.exe artisan test --compact --filter=test_cross_workspace_update_returns_not_found
```

Test memakai database `usahaflow_test` dan `RefreshDatabase`. Jangan mengubah `phpunit.xml`
menunjuk ke database pengembangan.

Workflow CI ada di `.github/workflows/ci.yml`. Workflow memakai PHP 8.4 dan layanan MySQL 8.4,
memasang dependensi Composer/npm, menjalankan Pint (gagal bila ada file berubah), membangun aset Vite,
mengompilasi Blade, lalu menjalankan seluruh test. Workflow baru aktif setelah repository didorong ke
GitHub; sampai saat itu jalankan langkah yang sama secara lokal.

Cakupan test:

| File | Fokus |
| --- | --- |
| `FoundationPagesTest` | dashboard, design system, health check, aset lokal, dan atribut aksesibilitas komponen/layout |
| `Auth/RegistrationTest` | registrasi, workspace otomatis, validasi |
| `Auth/AuthenticationTest` | login, logout, rate limit, redirect tamu |
| `Auth/TwoFactorAuthenticationTest` | aktivasi 2FA, login dua langkah, kode pemulihan sekali pakai, rate limit, regenerasi, penonaktifan, enkripsi, redirect aman |
| `Auth/EmailVerificationTest` | notice, signed URL, hash salah, kirim ulang |
| `Auth/PasswordResetTest` | kirim tautan, reset valid, token salah |
| `WorkspaceContextTest` | resolusi sesi/kolom/tertua, provisioning, isolasi sesi |
| `WorkspaceSwitchTest` | perpindahan workspace dan penolakan non-anggota |
| `ClientManagementTest` | CRUD klien, pencarian, filter tipe, detail, validasi, unique per workspace |
| `ClientArchiveTest` | arsip, pulihkan, tab arsip, pencarian di arsip, peran member |
| `ClientIsolationTest` | bukti akses lintas workspace ditolak (`404`) untuk detail/ubah/hapus/archive/restore |
| `ProjectManagementTest` | CRUD proyek, validasi tanggal & klien, pencarian, filter status/klien, progres, soft delete |
| `TaskManagementTest` | CRUD tugas, penugasan anggota, tenggat ≤ proyek, status cepat, filter, soft delete |
| `TaskIndexTest` | daftar tugas lintas proyek, pencarian, filter status/prioritas/penanggung jawab/proyek/tenggat, statistik, anggota, isolasi |
| `ProjectIsolationTest` | akses proyek lintas workspace ditolak (`404`), scope fail-closed, daftar & dashboard |
| `TaskIsolationTest` | akses tugas lintas workspace ditolak (`404`), proyek asing, scope fail-closed |
| `Unit/MoneyTest` | aritmetika desimal, persen, pembulatan half-up, normalisasi |
| `InvoiceNumberTest` | penomoran per workspace/periode, format, independensi antar workspace |
| `InvoiceManagementTest` | CRUD draf, snapshot, perhitungan total, terbit, validasi, render halaman |
| `InvoicePaymentTest` | pembayaran parsial/penuh/lebih, hapus, rekalkulasi status, validasi |
| `InvoiceIsolationTest` | invoice, pembayaran, dan PDF lintas workspace ditolak (`404`) |
| `InvoicePdfTest` | unduhan PDF, header konten, nama file, akses member |
| `InvoiceSharingTest` | token publik, akses tanpa login, isolasi token, penolakan draf/soft delete, PDF publik, kirim email dan audit |
| `InvoiceReminderTest` | jendela H-3/hari-H/lewat tempo, idempotensi harian, pengulangan interval, invoice lunas/draf/terhapus/tanpa email, dry-run |
| `ClientPortalTest` | aktivasi/rotasi token, otorisasi owner/admin, isolasi klien/workspace, penolakan draf/terhapus/tanpa token, empty state, header keamanan |
| `DataExportTest` | isi CSV klien/proyek/invoice, isolasi workspace, proteksi formula injection, progres proyek, otorisasi owner/admin, redirect tamu, audit |
| `ClientImportTest` | impor valid, header Indonesia/titik koma, all-or-nothing, duplikat email, batas paket, otorisasi, template, CSV kosong, header wajib |
| `HealthCheckTest` | probe publik 200/503, body minimal, kegagalan kritis, heartbeat segar/basi/tidak ada, backlog antrean, output JSON, daftar pemeriksaan |
| `ProjectImportTest` | impor valid, header Indonesia/titik koma, klien lintas workspace, nama ambigu, tanggal tidak valid, tenggat terbalik, all-or-nothing, batas paket, otorisasi, template |
| `InvoiceImportTest` | impor draf valid, header Indonesia/titik koma, klien lintas workspace, nama ambigu, uang negatif, jatuh tempo lewat/tidak valid, all-or-nothing, batas kuota bulanan, otorisasi, template, header wajib |
| `ProductManagementTest` | CRUD produk, SKU unik per workspace, harga negatif, jasa tanpa stok, konversi produk berstok ke jasa, hapus hanya saat stok 0, peran anggota, render halaman, filter tipe |
| `StockMovementTest` | stok masuk/keluar/koreksi, snapshot before/after, stok negatif, kuantitas nol/desimal berlebih, penolakan jasa, peran anggota, tipe tidak dikenal, audit, catatan kosong |
| `ProductIsolationTest` | detail/edit/update/hapus/stok lintas workspace ditolak (`404`), daftar terisolasi, scope fail-closed |
| `Policies/ProductPolicyTest` | matriks peran produk, stok, produk asing, dan konteks kosong |
| `SaleManagementTest` | pencatatan penjualan, penomoran per workspace, pengurangan stok, jasa, stok kurang, duplikat, produk/klien asing, uang eksak, dan konversi invoice |
| `SaleIsolationTest` | detail/invoice/void/daftar penjualan lintas workspace ditolak (`404`), produk & klien asing, scope fail-closed |
| `Policies/SalePolicyTest` | matriks peran penjualan, pembuatan invoice, void, penjualan asing, konteks kosong, invoice ganda, dan retur |
| `SaleVoidTest` | void penjualan tanpa invoice, pengembalian stok lewat ledger, alasan wajib, penolakan invoice/retur/anggota, jasa, void ganda, dan render badge |
| `DashboardReportTest` | angka dashboard dari data aktual, filter periode, soft-deleted payment, tugas mendatang, isolasi tenant, query tanpa N+1 |
| `ReportsPageTest` | akses member, tren bulanan, klien teratas, sebaran status, jatuh tempo, filter periode, isolasi tenant, dan visibilitas tombol ekspor |
| `ReportExportTest` | unduhan CSV/PDF laporan, filter periode, nama file, isolasi workspace, otorisasi owner/admin, tamu, dan audit `report.exported` |
| `Unit/ReportPeriodTest` | batas preset, rentang khusus valid, input tidak valid/terbalik, fallback `this_month` |
| `AuditTrailTest` | penulisan entri, query per subjek, perilaku tanpa workspace |
| `Policies/WorkspacePolicyTest` | matriks peran workspace |
| `Policies/ClientPolicyTest` | matriks peran klien dan konteks kosong |
| `Policies/ProjectPolicyTest` | matriks peran proyek dan konteks kosong |
| `Policies/TaskPolicyTest` | matriks peran tugas dan konteks kosong |
| `Policies/InvoicePolicyTest` | matriks peran invoice, draf vs terbit, lintas workspace |
| `Policies/PaymentPolicyTest` | matriks peran pembayaran dan lintas workspace |
| `BillingFoundationTest` | langganan saat registrasi, fallback gratis, limit klien/invoice, permintaan paket, entitlement |
| `PlatformAdminTest` | akses panel, aktivasi paket manual, invoice lunas memperpanjang periode, persetujuan permintaan, sync kedaluwarsa |
| `WorkspaceSettingsTest` | pengaturan workspace, peran anggota, undangan, kursi, penerimaan, kedaluwarsa, pembatalan |
| `WorkspaceOwnershipTransferTest` | transfer owner, konfirmasi kata sandi, penolakan admin/self/non-member/lintas workspace, transfer balik, dan visibilitas form |

Menambah test:

```bat
D:\tools\php84\php.exe artisan make:test --phpunit NamaFiturTest
```

Gunakan factory jika model sudah tersedia; hindari membuat data langsung dengan SQL di test.
`tests/TestCase.php` menyediakan helper `createWorkspaceFor()` dan `attachToWorkspace()` untuk
skenario multi-workspace.

## 7. Menambah model domain baru

Checklist wajib agar isolasi tenant tidak bocor:

1. Migrasi memiliki `workspace_id` yang ter-constrain dan indeks komposit yang dimulai dengan
   `workspace_id`.
2. Model memakai global scope `WorkspaceScope` (atau scope turunan yang setara).
3. Policy memeriksa keanggotaan, kecocokan `workspace_id`, dan peran untuk aksi sensitif.
4. Form Request tidak menerima `workspace_id` dari input; ambil dari `WorkspaceContext`.
5. Unique constraint menyertakan `workspace_id`.
6. Route berada di grup `auth`, `verified`, `workspace`.
7. Tambahkan test positif dan test negatif lintas workspace (`404`, bukan `403`, untuk record
   asing).

Pola arsip yang dipakai modul klien dan menjadi acuan modul berikutnya: **arsip hanya mengubah
kolom `status`** (`active` ⇄ `archived`) sehingga data dan riwayat tetap utuh, sedangkan
**penghapusan memakai `SoftDeletes`** dan dibatasi peran owner/admin. Jangan mencampur keduanya:
archive tidak boleh mengisi `deleted_at`, dan restore tidak boleh dipakai untuk memulihkan baris
yang soft-deleted. Untuk proyek, tidak ada arsip terpisah: status `on_hold` dan `cancelled`
menggantikannya, dan `progress` tidak pernah disimpan sebagai kolom — selalu dihitung dari
proporsi tugas berstatus `done`.

Catatan penting: middleware `workspace` diprioritaskan sebelum `SubstituteBindings` di
`bootstrap/app.php`. Jika urutan ini diubah, implicit route model binding akan berjalan sebelum
konteks tersedia dan scope fail-closed menolak record yang sah.

Catatan keuangan: nominal uang wajib `DECIMAL(18,2)` dan aritmetika lewat `App\Support\Money`.
Jangan memakai operator `+`, `-`, atau `*` langsung pada cast decimal Eloquent karena hasilnya
string. Untuk melewati scope tenant secara sengaja, gunakan
`withoutGlobalScope(WorkspaceScope::class)`; `withoutGlobalScopes()` juga melepas SoftDeletes
sehingga pembayaran terhapus dapat ikut terhitung. Dokumen bernomor (invoice) dibuat di dalam
transaksi dengan lock pada counter, dan aksi keuangan sensitif menulis `AuditTrail::record()`.

Catatan factory: `TaskFactory` otomatis menyelaraskan `workspace_id` tugas dengan workspace
proyeknya (dibaca lewat `withoutGlobalScopes()`), sehingga factory aman dipakai tanpa konteks
workspace aktif. Factory invoice mengikuti pola yang sama untuk `workspace_id` dan mengisi
snapshot dari klien.

## 8. Gaya kode

Proyek memakai Laravel Pint (preset Laravel):

```bat
D:\tools\php84\php.exe vendor\bin\pint --format agent
```

`--dirty` memerlukan `git` di `PATH`. Di mesin ini Git tidak ada di `PATH`, sehingga opsi
tersebut gagal. Tambahkan folder Git lebih dulu bila ingin memakainya:

```bat
set PATH=D:\tools\git\cmd;%PATH%
D:\tools\php84\php.exe vendor\bin\pint --dirty --format agent
```

Aturan tambahan ada di `AGENTS.md` (dihasilkan Laravel Boost): tipe parameter/return, kurung
kurawal eksplisit, PHPDoc untuk array kompleks, dan penamaan deskriptif.

## 9. Build asset

```bat
npm run build      :: produksi ke public/build
npm run dev        :: hot reload
```

`public/build` diabaikan Git. Jika muncul "Unable to locate file in Vite manifest", jalankan
`npm run build` atau pastikan `npm run dev` aktif.

Font tidak diambil dari CDN. Paket `@fontsource-variable/inter` dan
`@fontsource-variable/plus-jakarta-sans` diimpor dari `resources/css/app.css`, sehingga build
menghasilkan file `.woff2` di `public/build/assets`.

## 10. Hardening, backup, dan deploy

Perubahan Fase 7 yang perlu diketahui saat mengembangkan:

- `App\Http\Middleware\SecurityHeaders` terdaftar pada grup `web` di `bootstrap/app.php`. Jika
  menambah skrip eksternal atau mengubah CSP, sesuaikan middleware tersebut dan uji halaman di
  browser (bukan hanya feature test).
- `APP_FORCE_HTTPS` dan `TRUSTED_PROXIES` dibaca di `AppServiceProvider::configureHttps()`.
  Jangan aktifkan `APP_FORCE_HTTPS` di lokal tanpa TLS.
- `APP_TIMEZONE` menggantikan UTC hardcoded. Perubahan zona dapat menggeser hasil test tanggal;
  jalankan ulang seluruh suite setelah mengubahnya.
- Backup database: `scripts/backup-database.ps1`; restore: `scripts/restore-database.ps1`.
  Keduanya membaca kredensial dari `.env` dan menolak berjalan bila file tidak ada.
- Billing memakai `config/billing.php`; setelah mengubah harga/limit, jalankan `PlanSeeder` agar
  baris `plans` ikut diperbarui. Jangan mengubah `plans` langsung di database produksi tanpa
  mencatat keputusan komersialnya.
- `subscriptions:sync` terjadwal di `routes/console.php`. Saat menguji kedaluwarsa, gunakan
  `Carbon::setTestNow()` atau factory `expired()` daripada menunggu scheduler.
- Undangan memakai `WorkspaceInvitationMail` dan dikirim sinkron. Kegagalan mailer dicatat ke log
  dan tidak membatalkan undangan, sehingga tautan tetap dapat dibagikan manual.
- Transfer kepemilikan memakai `App\Actions\TransferWorkspaceOwnershipAction` dan route
  `settings.ownership.transfer`. Jangan mengubah `workspaces.owner_id` langsung dari controller:
  aksi mengunci workspace, memindahkan `owner_id` dan peran pivot, serta menulis audit
  `workspace.ownership_transferred`. Form wajib meminta kata sandi saat ini.
- Invoice publik memakai `invoices.public_token`; jangan menampilkan token di log atau analitik.
  Untuk menguji tautan, terbitkan invoice lebih dulu (token dibuat oleh `IssueInvoiceAction`)
  atau panggil `$invoice->ensurePublicToken()`. Pengiriman email invoice memakai `InvoiceMail`
  dan `Mail::fake()` pada test; driver `log` hanya menulis pesan ke `storage/logs/laravel.log`.
- Portal klien memakai `clients.portal_token`; aktifkan lewat halaman klien atau panggil
  `$client->ensurePortalToken()`. `rotatePortalToken()` mengganti token sehingga tautan lama mati.
  Portal hanya menampilkan invoice dengan `public_token`; invoice draf/terhapus tidak akan muncul.
- Ekspor CSV tersedia di halaman pengaturan workspace atau langsung lewat route `exports.clients`,
  `exports.projects`, dan `exports.invoices`. Gunakan `streamedContent()` pada test untuk membaca
  isi file; `CsvExporter` sudah menangani BOM dan formula injection.
- Ekspor laporan tersedia lewat tombol di halaman laporan atau route `reports.export.csv` dan
  `reports.export.pdf`. Keduanya membawa query periode (`period`, `from`, `to`) dan hanya untuk
  owner/admin. Test CSV juga memakai `streamedContent()`; PDF diuji lewat header `application/pdf`
  dan nama file.
- Impor klien tersedia di `/clients/import` atau route `clients.import.create`/`clients.import.store`.
  Gunakan `UploadedFile::fake()->createWithContent()` pada test. Impor bersifat all-or-nothing:
  perbaiki file jika ada error per baris, karena tidak ada data yang ditulis saat validasi gagal.
- Impor proyek tersedia di `/projects/import` atau route `projects.import.create`/`projects.import.store`.
  Klien dicocokkan lewat email atau nama yang unik di workspace aktif; impor tidak membuat klien
  baru. Pembaca CSV bersama ada di `App\Support\CsvImport`.
- Impor invoice tersedia di `/invoices/import` atau route `invoices.import.create`/
  `invoices.import.store`. Setiap baris menjadi satu invoice draf dengan satu item; impor tidak
  menerbitkan invoice atau mencatat pembayaran. Klien memakai `App\Support\ClientMatcher` dan
  tanggal memakai `App\Support\CsvDate`, sama seperti impor proyek.
- Tugas lintas proyek tersedia di `/tasks` (route `tasks.index`). Halaman ini hanya membaca tugas
  workspace aktif lewat global scope dan `TaskPolicy@viewAny`; jangan memakai
  `withoutGlobalScopes()`. Filter memakai `q`, `status`, `priority`, `assignee_id`, `project_id`,
  dan `due` (`overdue`, `today`, `upcoming`, `none`). Pembuatan tugas tetap dari detail proyek agar
  `workspace_id` selalu diwarisi dari proyek.
- Produk dan stok tersedia di `/products` (route `products.*`). Produk baru selalu berstok
  `0.000`; catat stok awal lewat `POST products/{product}/stock` atau formulir di halaman detail.
  Jangan memperbarui `products.stock_quantity` langsung — selalu pakai
  `App\Actions\RecordStockMovementAction` agar ledger `stock_movements` dan audit tetap konsisten.
  Jasa tidak memiliki stok, stok tidak boleh negatif, dan produk berstok tidak dapat dihapus atau
  diubah menjadi jasa sebelum stok 0.
- Penjualan tersedia di `/sales` (route `sales.*`). Harga dan satuan dibekukan dari katalog oleh
  `App\Actions\CreateSaleAction`; jangan menerima harga dari request. Pengurangan stok memakai
  `RecordStockMovementAction` di dalam transaksi yang sama, sehingga stok kurang membatalkan seluruh
  penjualan. Penjualan append-only (tanpa edit/hapus). `POST sales/{sale}/invoice` membuat satu
  invoice draf lewat `App\Actions\CreateInvoiceFromSaleAction`; jangan menduplikasi perhitungan uang
  — pakai `App\Support\DocumentTotals`/`SaleWriter`. `POST sales/{sale}/void` memakai
  `App\Actions\VoidSaleAction` hanya untuk penjualan tanpa invoice/retur: stok terlacak dikembalikan
  lewat ledger, sedangkan nomor/item/total tidak boleh diubah.
- Pengeluaran tersedia di `/expenses` (route `expenses.*`). Semua anggota dapat melihat; tambah,
  ubah, dan hapus hanya owner/admin. Jumlah divalidasi sebagai literal desimal positif sebelum
  `Money` dipanggil, dan tanggal tidak boleh melewati hari ini. Hapus memakai soft delete agar
  laporan historis stabil; setiap mutasi menulis audit `expense.*`.
- Retur penjualan tersedia di `sales/{sale}/returns/create|store|show`. Jangan mengubah penjualan
  atau item asal; `App\Actions\RecordSaleReturnAction` menyimpan dokumen retur baru, memvalidasi sisa
  kuantitas, dan mengembalikan stok lewat `RecordStockMovementAction` tipe `in`. Refund tidak
  otomatis; catat pengembalian dana sebagai pengeluaran.
- Laporan laba di `/reports` memakai basis kas: hanya invoice lunas yang diakui, pada tanggal
  pembayaran terakhir. HPP diambil dari snapshot `sale_items.cost_price` milik penjualan yang
  tertaut ke invoice tersebut; jangan membaca `products.cost_price` terbaru untuk laporan historis.
  Item tanpa snapshot dihitung Rp 0 dan dilaporkan sebagai peringatan.
- Retur mengurangi laporan laba lewat `WorkspaceMetrics::returnsImpact()`: nilai retur dan snapshot
  `sale_return_items.cost_price` dipakai pada `return_date`. Hanya retur yang penjualannya tertaut
  invoice lunas yang mengurangi pendapatan; retur lain tetap mengembalikan stok tetapi dilaporkan
  sebagai `excluded_returns_*` dan tidak boleh diubah menjadi pengurang pendapatan tanpa
  mempertimbangkan pengakuan kasnya.
- Pengingat jatuh tempo: `php artisan invoices:send-reminders --dry-run` untuk melihat kandidat,
  lalu tanpa `--dry-run` untuk mengirim. Atur jendela lewat `config/invoices.php` atau env
  `INVOICE_REMINDER_*`. Command terjadwal harian 08:00; saat menguji, gunakan `travelTo()` agar
  tanggal deterministik.
- Monitoring: `php artisan app:heartbeat` menulis heartbeat, lalu `php artisan app:health-check`
  menampilkan semua pemeriksaan (`--json` untuk konsumsi mesin). Heartbeat dijadwalkan setiap lima
  menit; pada test, tulis heartbeat manual lewat `Cache::forever()` atau jalankan command heartbeat.
  `/health` hanya memeriksa database, cache, dan penyimpanan, jadi tidak gagal saat scheduler mati.
- Prosedur produksi lengkap ada di [DEPLOYMENT.md](DEPLOYMENT.md).

## 11. Struktur kerja dan Git

Repository belum memiliki remote. Workflow CI sudah disiapkan di `.github/workflows/ci.yml`, tetapi
belum pernah dijalankan. Konfigurasi identitas lokal:

```bat
D:\tools\git\cmd\git.exe config user.name "Nama Anda"
D:\tools\git\cmd\git.exe config user.email "email@contoh.id"
```

Alur yang disarankan:

1. Buat branch dari `main`: `feat/workspace-foundation`, `fix/theme-flash`, dan sejenisnya.
2. Commit kecil dan fokus; jelaskan alasan perubahan.
3. Jalankan test dan Pint sebelum commit.
4. Jangan commit `.env`, dump database, atau `public/build`.
5. Jangan memakai `git reset --hard`/`clean -fd` pada pekerjaan yang belum di-commit.

Contoh pesan commit:

```text
feat(auth): add registration with automatic workspace provisioning
fix(tenant): resolve workspace before route model binding
docs(security): document phase 2 isolation guarantees
```

## 12. Laravel Boost

`laravel/boost` terpasang sebagai dev dependency dan menghasilkan `AGENTS.md` serta skill di
`.ai`/`.opencode`. Boost menyediakan MCP tool untuk inspeksi skema, query baca, dokumentasi
Laravel, dan log browser. Manfaatkan `database-schema`/`database-query` sebelum menulis migrasi.

Pada mode `local` dengan Boost aktif, layout menerima script browser logger tambahan. Script itu
tidak ikut ke build produksi dan tidak memengaruhi test.

## 13. Troubleshooting

| Gejala | Penyebab umum | Tindakan |
| --- | --- | --- |
| `php` melaporkan 8.2 | XAMPP lebih dulu di `PATH` | Panggil `D:\tools\php84\php.exe` |
| Composer gagal versi PHP | Composer memakai PHP 8.2 | Jalankan lewat PHP 8.4 seperti di atas |
| `SQLSTATE[HY000] [2002]` | MySQL belum berjalan | Jalankan `mysqld` dengan `--defaults-file` |
| Port 3306 dipakai | Instance MySQL lain aktif | Hentikan instance tersebut; jangan membunuh proses tanpa memastikan pemiliknya |
| `Vite manifest not found` | Belum build / dev server mati | `npm run build` atau `npm run dev` |
| Perubahan `.env` tidak terbaca | Config ter-cache | `php artisan config:clear` |
| Halaman error setelah edit Blade | View ter-cache | `php artisan view:clear` |
| Email verifikasi tidak diterima | Driver mail `log` | Buka `storage/logs/laravel.log` |
| Selalu diarahkan ke verifikasi | Email belum diverifikasi | Buka tautan verifikasi dari log |
| Data workspace lain terlihat | Scope/policy salah atau `withoutGlobalScopes()` | Periksa model, policy, dan test isolasi; anggap bug kritis |
| Pembayaran terhapus masih dihitung | `withoutGlobalScopes()` melepas SoftDeletes | Ganti dengan `withoutGlobalScope(WorkspaceScope::class)` |
| Total invoice meleset | Cast decimal dijumlahkan sebagai float/string | Gunakan `App\Support\Money` |
| `404` untuk data sendiri | Middleware workspace berjalan setelah binding | Periksa prioritas middleware di `bootstrap/app.php` |
| MySQL gagal start setelah reboot | Server tidak otomatis berjalan | Jalankan manual; belum dipasang sebagai service |
| Tanggal jatuh tempo bergeser | Zona waktu server/aplikasi berbeda | Set `APP_TIMEZONE` dan `date.timezone` PHP secara konsisten |
| Aset/CSP diblokir browser | CSP baseline menolak sumber eksternal | Tambahkan sumber yang sah di `SecurityHeaders`, jangan melemahkan tanpa alasan |

## 14. Checklist sebelum menyerahkan pekerjaan

- [ ] `php artisan test --compact` lolos.
- [ ] `vendor\bin\pint --format agent` bersih.
- [ ] `npm run build` berhasil.
- [ ] Halaman dicek di lebar desktop dan mobile, tema terang dan gelap.
- [ ] Test isolasi lintas workspace tersedia untuk setiap resource baru.
- [ ] Dokumentasi terkait diperbarui (`PROGRESS.md`, `CHANGELOG.md`, `SECURITY.md`).
- [ ] Tidak ada rahasia atau file build yang ikut ter-stage.
