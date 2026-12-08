# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Transfer kepemilikan workspace (8 Desember 2026)

Owner dapat memindahkan kepemilikan workspace ke anggota lain lewat halaman Pengaturan. Pemilik
lama otomatis menjadi admin dan transfer dicatat di audit trail.

### Added

- `TransferWorkspaceOwnershipAction` untuk memindahkan `owner_id` dan peran pivot dalam satu
  transaksi.
- `WorkspacePolicy@transferOwnership`; hanya owner yang dapat memulai transfer.
- Route `POST /settings/ownership` (`settings.ownership.transfer`) dengan `throttle:6,1`.
- Form transfer di halaman Pengaturan dengan pilihan anggota dan konfirmasi kata sandi saat ini.
- Audit `workspace.ownership_transferred` berisi pemilik lama dan baru.
- `WorkspaceOwnershipTransferTest` (9 test) dan perluasan `WorkspacePolicyTest`.

### Daftar tugas lintas proyek (7 Desember 2026)

Semua tugas dari seluruh proyek kini dapat dilihat dalam satu halaman `/tasks`, lengkap dengan
pencarian, filter, dan statistik workspace aktif.

### Added

- Route `GET /tasks` (`tasks.index`) dan `TaskController@index` dengan eager load proyek/penanggung
  jawab serta paginasi 20 baris.
- Filter `?q=`, `?status=`, `?priority=`, `?assignee_id=`, `?project_id=`, dan
  `?due=overdue|today|upcoming|none`.
- Kartu statistik tugas belum selesai, lewat tenggat, jatuh tempo hari ini, dan selesai.
- Item sidebar "Tugas" di grup Ruang kerja.
- Tampilan baris tugas dengan proyek, prioritas, status, penanggung jawab, tenggat, dan tautan edit.
- `TaskIndexTest` (8 test) untuk daftar, pencarian, filter, statistik, akses anggota, proyek terhapus, dan isolasi.

### P3 — void penjualan tanpa invoice (7 Desember 2026)

Penjualan yang salah dicatat dan belum memiliki invoice dapat dibatalkan penuh. Stok produk yang
dilacak dikembalikan lewat ledger, sedangkan nomor, item, dan total penjualan tetap disimpan.

### Added

- Kolom `sales.voided_at`, `sales.voided_by`, dan `sales.void_reason`.
- `VoidSaleAction` untuk mengunci penjualan, menolak void ganda, invoice, atau retur, serta
  mengembalikan stok terlacak lewat `RecordStockMovementAction` tipe `in`.
- `SalePolicy@void` dan `WorkspaceRole::canVoidSales()`; void hanya untuk owner/admin.
- Route `POST /sales/{sale}/void` dengan `throttle:10,1` dan alasan wajib.
- Badge/banner Void di daftar dan detail penjualan, form pembatalan, serta pengecualian dokumen void
  dari statistik penjualan aktif.
- Penjualan void tidak dapat dibuatkan invoice, diretur, atau di-void ulang.
- Audit `sale.voided` berisi alasan, total, dan jumlah item.
- `SaleVoidTest` (8 test), perluasan `SalePolicyTest` dan `SaleIsolationTest`.

### Catatan

- Void bukan edit/hapus: item dan total tidak berubah. Penjualan yang sudah berinvoice atau
  memiliki retur harus dikoreksi lewat retur.
- Produk yang sudah dihapus tidak dapat menerima pengembalian stok saat void.

### P4 — autentikasi dua faktor TOTP (6 Desember 2026)

Akun dapat dilindungi dengan TOTP dari aplikasi autentikator. Login menjadi dua langkah dan
tersedia kode pemulihan sekali pakai.

### Added

- Dependensi `pragmarx/google2fa` dan `bacon/bacon-qr-code` untuk TOTP dan QR SVG lokal.
- Kolom terenkripsi `users.two_factor_secret`, `users.two_factor_recovery_codes`, dan
  `users.two_factor_confirmed_at`.
- Halaman `/account/security`: aktifkan 2FA dengan QR/manual secret, konfirmasi kode, tampilkan
  kode pemulihan sekali, buat ulang kode, dan nonaktifkan dengan kata sandi saat ini.
- Langkah login `/two-factor-challenge` dengan kode autentikator atau kode pemulihan; pengguna
  belum terautentikasi sampai kode valid.
- Rate limit percobaan kode, regenerasi sesi setelah verifikasi, dan perlindungan redirect aman.
- Audit `auth.two_factor_enabled`, `auth.two_factor_disabled`, dan
  `auth.two_factor_recovery_codes_regenerated`.
- `TwoFactorAuthenticationTest` (10 test) untuk aktivasi, login dua langkah, kode pemulihan,
  rate limit, regenerasi, penonaktifan, enkripsi, dan redirect.

### Catatan

- Manajemen sesi per perangkat dan alur perubahan email belum tersedia.
- `APP_KEY` harus stabil; mengganti kunci enkripsi membuat secret 2FA tidak dapat dibaca.

### P3 — ekspor laporan laba CSV/PDF (6 Desember 2026)

Laporan laba dan pengeluaran kini dapat diunduh dari halaman laporan dalam format CSV dan PDF.
Unduhan mengikuti periode yang sedang dipilih dan hanya tersedia untuk owner/admin.

### Added

- Route `reports.export.csv` dan `reports.export.pdf` dengan `throttle:10,1`, dilayani
  `ReportExportController`.
- CSV datar `Bagian, Label, Nilai` berisi metadata laporan, ringkasan laba, pengeluaran per
  kategori, dan disclosure keterbatasan data.
- PDF A4 berisi ringkasan laba, tabel pengeluaran per kategori, dan catatan disclosure yang sama.
- Tombol "Unduh CSV" dan "Unduh PDF" di halaman laporan, hanya tampil untuk owner/admin dan
  membawa filter periode aktif.
- Audit `report.exported` berisi format, kunci periode, serta tanggal awal/akhir.
- `ReportExportTest` (7 test) dan perluasan `ReportsPageTest` untuk isi CSV/PDF, filter periode,
  isolasi workspace, otorisasi peran, tamu, audit, dan visibilitas tombol.

### Catatan

- Laporan terjadwal (email berkala) belum tersedia; ekspor masih manual.

### Aksesibilitas — audit statis layout & komponen (6 Desember 2026)

Audit statis pada layout aplikasi dan komponen bersama menemukan dan memperbaiki beberapa masalah
navigasi keyboard serta hubungan label dengan kontrol.

### Fixed

- Drawer navigasi mobile memindahkan fokus ke tombol tutup saat dibuka, mengembalikan fokus ke tombol
  menu saat ditutup, membuat konten di belakangnya `inert`, dan menautkan tombol dengan
  `aria-controls`. Escape, overlay, dan tombol tutup memakai jalur penutupan yang sama.
- `x-input` dan `x-textarea` hanya merujuk `aria-describedby` ke elemen yang benar-benar dirender;
  sebelumnya hint yang tidak tampil saat ada error tetap dirujuk.
- `x-progress` menerima label aksesibel; pemakaian paket, progres proyek, dan kursi anggota kini
  memiliki `aria-label`.
- Header tabel detail invoice memakai `scope="col"`, dan filter tanggal pada laporan mendapat cincin
  fokus yang terlihat.

### Added

- `FoundationPagesTest` memverifikasi deskripsi input error/hint, label progress, `aria-controls`
  drawer, dan `id` dialog navigasi.

### Catatan

- Ini audit statis. Pemeriksaan screenshot responsif, kontras nyata, dan uji pembaca layar manual
  masih harus dilakukan sebelum klaim production ready.

### Alat pengembangan — CI (6 Desember 2026)

Workflow GitHub Actions disiapkan untuk memverifikasi kualitas pada setiap push ke `main` dan pull
request.

### Added

- `.github/workflows/ci.yml` menjalankan PHP 8.4 dan MySQL 8.4, memasang dependensi Composer/npm,
  memeriksa format Pint, membangun aset Vite, mengompilasi Blade, lalu menjalankan seluruh test.
- Concurrency membatalkan run lama pada ref yang sama, dan permission workflow dibatasi read-only.

### Catatan

- Workflow belum pernah dijalankan karena repository belum memiliki remote GitHub.

### P3 — laporan laba sadar retur (6 Desember 2026)

Laporan laba berbasis kas kini memperhitungkan retur penjualan. Retur yang tertaut ke invoice lunas
mengurangi pendapatan dan membalik HPP item yang diretur pada `return_date`. Retur pada invoice belum
lunas atau penjualan tanpa invoice tetap mengembalikan stok, tetapi tidak mengurangi pendapatan yang
belum pernah diakui dan dilaporkan terpisah.

### Added

- `WorkspaceMetrics::returnsImpact()` menghitung nilai retur dan HPP retur yang tertaut invoice lunas
  dalam periode, jumlah retur, item retur tanpa snapshot modal, serta retur yang dikecualikan.
- `profitSummary()` mengembalikan `paid_revenue`, `returns`, `revenue` (neto), `cogs` (neto),
  `missing_return_cost_items`, `returns_count`, `excluded_returns_count`, dan
  `excluded_returns_value` di samping nilai yang sudah ada.
- Halaman laporan menampilkan kartu pendapatan bersih dan retur, peringatan snapshot modal retur,
  serta disclosure retur yang tidak mengurangi pendapatan; dashboard memakai empat kartu ringkas.
- `ProfitReportTest` diperluas dengan empat skenario retur: pengurangan pendapatan/HPP, retur pada
  invoice belum lunas, retur di luar periode, dan snapshot modal retur yang kosong.

### P3 — retur penjualan parsial (6 Desember 2026)

Slice ketiga P3 menambahkan dokumen retur penjualan parsial per item. Retur bersifat append-only:
penjualan asal tidak diubah, stok produk yang dilacak dikembalikan lewat ledger yang sama, dan nilai
retur dicatat sebagai dokumen tersendiri. Pengembalian dana tetap manual.

### Added

- Migrasi `sale_return_sequences` (counter unik per workspace/periode), `sale_returns` (nomor
  `RET/YYYYMM/seq`, alasan, catatan, subtotal/total), dan `sale_return_items` (snapshot item
  penjualan, kuantitas, harga, modal, dan total baris).
- Model `SaleReturn`, `SaleReturnItem`, dan `SaleReturnSequence` dengan scope workspace, relasi,
  cast decimal, serta relasi `Sale::returns()`, `SaleItem::returnItems()`, dan
  `Workspace::saleReturns()`.
- `App\Support\SaleReturnNumberGenerator` (`RET/{YYYYMM}/{seq}`).
- `App\Actions\RecordSaleReturnAction` yang mengunci penjualan dan item, memvalidasi sisa kuantitas
  yang dapat diretur, menyimpan snapshot baris, mengembalikan stok lewat
  `RecordStockMovementAction` tipe `in`, lalu menulis audit `sale_return.created`.
- `SaleReturnController` + route `sales.returns.create/store/show`; form retur Alpine dengan
  checkbox dan kuantitas per item, halaman detail retur, serta daftar retur di halaman penjualan.
- `SalePolicy@recordReturn`: semua anggota workspace boleh mencatat retur; `SaleReturnPolicy`
  membatasi tampilan retur ke anggota workspace yang sama.
- `StoreSaleReturnRequest` memvalidasi tanggal, alasan/catatan, item milik penjualan, dan kuantitas
  desimal positif maksimal tiga desimal.
- `SaleReturnTest` (7 test) dan `Policies/SaleReturnPolicyTest` (6 test); `Policies/SalePolicyTest`
  diperluas untuk `recordReturn`.

### Security

- Retur memakai scope workspace; penjualan atau retur lintas workspace menghasilkan `404`.
- Item retur wajib milik penjualan asal dan kuantitas tidak boleh melebihi sisa yang belum diretur.
- Stok hanya bertambah lewat `RecordStockMovementAction` di dalam transaksi retur, sehingga tidak
  ada perubahan stok di luar ledger.
- Refund tidak diproses otomatis; jika dana dikembalikan, catat sebagai pengeluaran agar laporan
  kas tetap akurat.

### P3 — laporan laba & margin (4 Desember 2026)

Slice kedua P3 menambahkan laporan laba berbasis kas di halaman laporan dan ringkasan di dashboard.
Pendapatan hanya menghitung invoice lunas pada tanggal pembayaran terakhir, lalu dikurangi
pengeluaran periode dan harga pokok penjualan (HPP) dari penjualan yang tertaut ke invoice tersebut.

### Added

- Migrasi `sale_items.cost_price` (nullable, decimal 18,2) yang membekukan harga modal katalog saat
  penjualan dibuat agar margin historis tidak berubah ketika harga modal produk diedit.
- `CreateSaleAction` dan `SaleWriter` menyalin `products.cost_price` ke setiap baris penjualan;
  `SaleItem` menambahkan `cost_price` pada fillable dan cast decimal.
- `WorkspaceMetrics` menambahkan `paidInvoiceRevenue()`, `expensesTotal()`, `expensesByCategory()`,
  `costOfGoodsSold()`, dan `profitSummary()` dengan aritmetika `Money`.
- Halaman laporan menampilkan bagian "Laba & margin" (pendapatan kas, pengeluaran, laba bersih,
  margin kotor), peringatan item tanpa snapshot modal, dan tabel pengeluaran per kategori.
- Dashboard menampilkan strip ringkas pendapatan kas, pengeluaran, dan laba bersih.
- `ProfitReportTest` (8 test) untuk basis kas, HPP snapshot, item tanpa modal, laba negatif,
  breakdown kategori, isolasi tenant, dashboard, dan batas periode.

### Security

- Laporan laba hanya membaca data workspace aktif lewat scope model; invoice, penjualan, dan
  pengeluaran tenant lain tidak ikut terhitung.
- HPP hanya dijumlahkan dari penjualan yang tertaut ke invoice lunas milik workspace aktif.

### P3 — pengeluaran (4 Desember 2026)

Slice pertama P3 menambahkan pencatatan pengeluaran operasional per workspace sebagai fondasi
laporan laba berbasis kas. Semua anggota dapat melihat, sedangkan pencatatan, perubahan, dan
penghapusan hanya untuk pemilik/admin.

### Added

- Migrasi `expenses` dengan `workspace_id`, kategori, deskripsi, jumlah `decimal(18,2)`, tanggal,
  catatan, `created_by`, timestamps, dan soft delete; indeks `(workspace_id, expense_date)` dan
  `(workspace_id, category)`.
- Enum `ExpenseCategory` (operasional, pemasaran, gaji, sewa, utilitas, pajak, lain-lain),
  model `Expense`, `ExpenseFactory`, dan relasi `Workspace::expenses()`.
- `StoreExpenseRequest`/`UpdateExpenseRequest` memvalidasi kategori, jumlah positif maksimal dua
  desimal, tanggal tidak melewati hari ini, serta catatan opsional.
- `ExpenseController` + resource route `expenses` dengan daftar (pencarian, filter kategori, dan
  filter bulan), form tambah/edit, detail, dan soft delete.
- `ExpensePolicy`: semua anggota dapat melihat; tambah/ubah/hapus hanya owner/admin.
- Audit `expense.created`, `expense.updated`, dan `expense.deleted`.
- Halaman pengeluaran dan item sidebar "Pengeluaran".
- Tes `ExpenseManagementTest` (8), `ExpenseIsolationTest` (6), dan `Policies/ExpensePolicyTest` (6).

### Security

- `Expense` memakai scope workspace; akses lintas workspace menghasilkan `404`.
- Mutasi pengeluaran dibatasi owner/admin dan setiap perubahan menulis audit.
- Penghapusan bersifat soft delete agar laporan historis tetap dapat direproduksi.
- Jumlah divalidasi sebagai literal desimal sebelum disentuh `Money`, sehingga input bukan angka
  tidak memicu exception.

### P2 — penjualan & tautan invoice (3 Desember 2026)

Slice kedua P2 menambahkan modul penjualan append-only di atas katalog produk. Setiap penjualan
membekukan deskripsi, satuan, dan harga dari katalog, mengurangi stok produk yang dilacak lewat
ledger yang sama, lalu dapat diubah menjadi satu invoice draf tanpa menduplikasi logika uang.

### Added

- Migrasi `sale_sequences` (counter unik per workspace/periode), `sales` (klien opsional, invoice
  opsional, nomor `SAL/YYYYMM/seq`, total desimal), dan `sale_items` (snapshot produk, satuan,
  kuantitas, harga, total baris).
- Enum/model `Sale`, `SaleItem`, dan `SaleSequence` dengan scope workspace, relasi, cast decimal,
  serta helper `hasInvoice()`.
- `App\Support\DocumentTotals` sebagai jalur hitung subtotal/pajak/total bersama; `InvoiceTotals`
  kini mendelegasikan ke sana sehingga invoice dan penjualan memakai aturan uang yang sama.
- `App\Support\SaleNumberGenerator` (`SAL/{YYYYMM}/{seq}`), `App\Support\SaleWriter` (penggantian
  item + rekalkulasi total), dan `SaleFactory` dengan state `withItems()`/`forClient()`.
- `App\Actions\CreateSaleAction` yang memvalidasi produk aktif milik workspace, menolak produk
  duplikat, membekukan item, menghitung total, dan mengurangi stok dalam satu transaksi.
- `App\Actions\CreateInvoiceFromSaleAction` yang mengunci baris penjualan, menolak invoice kedua,
  mewajibkan klien, mengecek kuota invoice bulanan, lalu membuat draft lewat
  `CreateDraftInvoiceAction`.
- `SalePolicy` (semua anggota boleh melihat/mencatat; buat invoice hanya owner/admin) dan
  `StoreSaleRequest` (tanggal tidak boleh masa depan, pajak ≤ 100%, kuantitas 1–3 desimal).
- `SaleController` + route `sales.index/create/store/show` dan `POST sales/{sale}/invoice`
  (`throttle:10,1`).
- Halaman penjualan: daftar dengan pencarian dan ringkasan bulanan, form catat dinamis, serta detail
  berisi item, total, klien, invoice terkait, dan jejak audit.
- Item sidebar "Penjualan" kini mengarah ke `sales.index` (sebelumnya bertanda "Segera").
- Audit `sale.created` dan `sale.invoiced`.

### Security

- Penjualan dan item memakai scope workspace; akses lintas workspace menghasilkan `404`.
- Produk/klien dari workspace lain atau produk nonaktif ditolak saat validasi dan saat aksi.
- Stok yang tidak cukup membatalkan seluruh transaksi (tidak ada penjualan, item, atau ledger
  parsial); stok tidak pernah negatif.
- Membuat invoice dari penjualan hanya untuk owner/admin, dibatasi sekali per penjualan, dan hanya
  menghasilkan draf tanpa `public_token`.
- Setiap pembuatan penjualan dan konversi invoice berjalan dalam transaksi dan menulis audit.

### P2 — fondasi produk & stok (3 Desember 2026)

Slice pertama P2 menambahkan master data produk dan jasa beserta ledger stok. Penjualan, pengurangan
stok otomatis dari penjualan, dan tautan penjualan ke invoice belum termasuk pada slice ini.

### Added

- Migrasi `products` dengan `workspace_id`, SKU unik per workspace, tipe produk/jasa, satuan,
  harga jual, harga modal, `track_stock`, `stock_quantity`, status aktif, dan soft delete.
- Migrasi `stock_movements` sebagai ledger append-only dengan kuantitas bertanda,
  `stock_before`/`stock_after`, catatan, referensi polimorfik, dan `created_by`.
- Enum `App\Enums\ProductType` dan `App\Enums\StockMovementType`.
- Model `Product` dan `StockMovement` dengan scope workspace, relasi, cast decimal, dan helper stok.
- `App\Actions\RecordStockMovementAction` yang mengunci baris produk, menghitung delta dengan
  `Money` skala 3, menulis ledger, dan menolak stok negatif.
- `ProductPolicy` dengan aturan semua anggota dapat mengelola produk dan mencatat stok, sedangkan
  hapus hanya pemilik/admin.
- `ProductController` dengan CRUD, pencarian, filter tipe/status, detail berisi riwayat stok, dan
  endpoint `POST products/{product}/stock` (`throttle:30,1`).
- Halaman produk: daftar, form tambah/edit, dan detail dengan formulir pergerakan stok.
- Item sidebar "Produk & stok" menggantikan penanda "Inventori" yang sebelumnya terkunci.
- Audit `product.created`, `product.updated`, `product.stock_recorded`, dan `product.deleted`.

### Security

- Produk dan pergerakan stok memakai scope workspace; akses lintas workspace menghasilkan `404`.
- Stok tidak boleh negatif; jasa tidak memiliki stok; produk berstok tidak dapat dihapus atau
  diubah menjadi jasa sebelum stoknya 0.
- Hapus produk hanya untuk pemilik/admin; anggota tetap dapat menambah, mengubah, dan mencatat stok.
- Setiap mutasi stok berjalan dalam transaksi dan menulis entri audit.

### P1 — impor invoice dari CSV (3 Desember 2026)

Owner dan admin dapat membuat banyak invoice draf dari file CSV. Setiap baris menjadi satu invoice
dengan satu item, dan seluruh baris divalidasi sebelum data ditulis. Impor tidak pernah menerbitkan
invoice, mencatat pembayaran, atau membuat token publik; invoice hasil impor tetap draf sampai
diterbitkan manual.

### Added

- Halaman `GET /invoices/import` dengan formulir unggah, petunjuk format kolom, dan tautan template.
- Endpoint `POST /invoices/import` (`throttle:5,1`) dan `GET /invoices/import/template`.
- `App\Actions\ImportInvoicesAction` untuk parsing CSV, validasi per baris, resolusi klien,
  cek kuota invoice bulanan, dan insert transaksional.
- `App\Actions\CreateDraftInvoiceAction` dan `App\Support\InvoiceWriter` sebagai jalur pembuatan
  draf bersama untuk form invoice dan impor, sehingga snapshot klien, item, dan total selalu sama.
- `App\Support\ClientMatcher` dan `App\Support\CsvDate` sebagai helper bersama impor klien/proyek/
  invoice untuk resolusi klien dan parsing tanggal.
- Dukungan header Inggris/Indonesia, default jumlah `1` dan pajak `0`, serta jatuh tempo
  `YYYY-MM-DD`/`DD/MM/YYYY` yang tidak boleh sebelum hari ini.
- Audit `invoices.imported` berisi jumlah invoice, ditambah audit `invoice.created` per invoice.
- `InvoiceImportTest` (14 test) untuk impor valid, header Indonesia/titik koma, klien lintas
  workspace, nama ambigu, uang negatif, tanggal tidak valid/lewat, all-or-nothing, batas paket,
  otorisasi, template, dan header wajib.

### Security

- Impor hanya untuk owner/admin melalui `InvoicePolicy@import`.
- Klien hanya dicocokkan di dalam workspace aktif; email klien dari workspace lain ditolak.
- Invoice hasil impor selalu draf tanpa `public_token`, sehingga tidak dapat dibagikan atau
  dikirim sebelum diterbitkan.
- File dibatasi 2 MB dan 1.000 baris, dan tidak ada penulisan parsial.

### P1 — impor proyek dari CSV (2 Desember 2026)

Owner dan admin dapat mengimpor proyek dari file CSV. Sama seperti impor klien, seluruh baris
divalidasi sebelum satu pun data ditulis dan satu baris bermasalah membatalkan seluruh file. Klien
opsional dihubungkan lewat email atau nama yang unik di workspace aktif.

### Added

- Halaman `GET /projects/import` dengan formulir unggah, petunjuk format kolom, dan tautan template.
- Endpoint `POST /projects/import` (`throttle:5,1`) dan `GET /projects/import/template`.
- `App\Actions\ImportProjectsAction` untuk parsing CSV, validasi per baris, resolusi klien,
  cek kapasitas paket, dan insert transaksional.
- `App\Support\CsvImport` sebagai pembaca CSV bersama untuk impor klien dan proyek (encoding,
  delimiter, BOM, batas 1.000 baris).
- Dukungan header Inggris/Indonesia, status enum maupun label Indonesia, dan tanggal
  `YYYY-MM-DD`/`DD/MM/YYYY`.
- Audit `projects.imported` berisi jumlah proyek yang dibuat.
- `ProjectImportTest` (11 test) untuk impor valid, header Indonesia/titik koma, klien lintas
  workspace, nama klien ambigu, tanggal tidak valid, tenggat terbalik, all-or-nothing, batas paket,
  otorisasi, dan template.

### Security

- Impor hanya untuk owner/admin melalui `ProjectPolicy@import`.
- Klien hanya dicocokkan di dalam workspace aktif; email klien dari workspace lain ditolak.
- File dibatasi 2 MB dan 1.000 baris, dan tidak ada penulisan parsial.

### P1 — monitoring dan health check (2 Desember 2026)

Monitoring runtime kini tersedia untuk operator dan probe publik. Probe `/health` hanya memeriksa
dependensi kritis dan mengembalikan body minimal, sedangkan command `app:health-check` melaporkan
pemeriksaan lengkap termasuk antrean dan heartbeat scheduler.

### Added

- `App\Support\HealthCheck` dengan pemeriksaan kritis (database, cache, penyimpanan) dan
  pemeriksaan lanjutan (backlog antrean, heartbeat scheduler).
- Command `app:health-check` (opsi `--json`) yang keluar dengan kode `FAILURE` bila ada
  pemeriksaan gagal.
- Command `app:heartbeat` yang menulis timestamp ke cache dan dijadwalkan setiap lima menit.
- Endpoint publik `GET /health` dengan `throttle:60,1`, body minimal `{"status":"ok"}` (200) atau
  `{"status":"unavailable"}` (503), dan `Cache-Control: no-store`.
- Konfigurasi `config/monitoring.php`: `MONITORING_HEARTBEAT_MAX_AGE_MINUTES` (default 90) dan
  `MONITORING_QUEUE_BACKLOG_THRESHOLD` (default 1.000).
- `HealthCheckTest` (10 test) untuk probe publik, kegagalan kritis, heartbeat segar/basi/tidak ada,
  backlog antrean, output JSON, dan daftar pemeriksaan.

### Security

- `/health` tidak pernah mengembalikan detail database, cache, storage, atau antrean; hanya status.
- Pemeriksaan lanjutan tidak memengaruhi probe publik, sehingga scheduler yang berhenti tidak
  membuat load balancer menganggap aplikasi mati.

### P1 — impor klien dari CSV (2 Desember 2026)

Owner dan admin dapat mengimpor klien dari file CSV. Seluruh baris divalidasi sebelum satu pun
data ditulis; satu baris bermasalah membatalkan seluruh impor sehingga tidak ada data setengah
jadi. Impor tetap menghormati kapasitas paket dan batas unik email per workspace.

### Added

- Halaman `GET /clients/import` dengan formulir unggah, petunjuk format kolom, dan tautan template.
- Endpoint `POST /clients/import` (`throttle:5,1`) dan `GET /clients/import/template`.
- `App\Actions\ImportClientsAction` untuk parsing CSV (koma/titik koma, BOM, Windows-1252),
  validasi per baris, cek kapasitas paket, dan insert transaksional.
- Dukungan header Inggris/Indonesia (`name`/`nama`, `phone`/`telepon`, dan seterusnya).
- Audit `clients.imported` berisi jumlah klien yang dibuat.
- `ClientImportTest` (11 test) untuk impor valid, header Indonesia/titik koma, penolakan seluruh
  file saat satu baris salah, duplikat email, batas paket, otorisasi, template, CSV kosong, dan
  header wajib.

### Security

- Impor hanya untuk owner/admin melalui `ClientPolicy@import`.
- File dibatasi 2 MB dan 1.000 baris; email unik per workspace termasuk terhadap data
  soft-deleted, dan duplikat di dalam file ditolak.
- Tidak ada penulisan parsial: validasi selesai sebelum transaksi insert dimulai.

### P1 — ekspor data CSV (2 Desember 2026)

Owner dan admin dapat mengunduh salinan data workspace aktif dalam format CSV untuk klien,
proyek, dan invoice. Ekspor dialirkan per baris agar tidak memuat seluruh data ke memori, memakai
BOM UTF-8 agar terbaca di Excel, dan menetralkan sel yang terlihat seperti formula.

### Added

- Endpoint `GET /exports/clients`, `GET /exports/projects`, dan `GET /exports/invoices` dengan
  `throttle:10,1`.
- `App\Support\CsvExporter` untuk streaming CSV, BOM UTF-8, dan proteksi formula injection.
- Kartu "Ekspor data" pada halaman pengaturan workspace dengan tombol ekspor klien, proyek, dan
  invoice.
- Audit `data.exported` berisi jenis data dan jumlah baris.
- `DataExportTest` (8 test) untuk isi CSV, isolasi workspace, proteksi formula, progres proyek,
  otorisasi owner/admin, redirect tamu, dan audit.

### Security

- Ekspor hanya untuk owner/admin melalui `WorkspacePolicy@update`.
- Sel yang dimulai dengan `=`, `+`, `-`, `@`, tab, atau carriage return diberi awalan `'` agar
  tidak dieksekusi sebagai formula saat dibuka di spreadsheet.

### P1 — portal klien (2 Desember 2026)

Klien kini dapat membuka satu tautan portal rahasia untuk melihat seluruh invoice yang sudah
diterbitkan untuknya tanpa akun. Portal bersifat opt-in: tautan baru dibuat saat owner/admin
mengaktifkannya, dan dapat diperbarui kapan saja agar tautan lama berhenti bekerja.

### Added

- Kolom `clients.portal_token` (64 karakter, unik, nullable) yang hanya dibuat saat portal
  diaktifkan; klien lama tetap privat sampai dibagikan.
- Halaman publik `GET /portal/{token}` yang menampilkan ringkasan dan daftar invoice klien
  (nomor, status, tanggal, total, sisa tagihan) beserta tautan ke invoice publik.
- Aksi `POST clients/{client}/portal` untuk mengaktifkan portal (idempoten) dan
  `POST clients/{client}/portal/rotate` untuk mengganti token sehingga tautan lama tidak berlaku.
- Kartu "Portal klien" pada detail klien: tautan, tombol salin, buka portal, aktifkan, dan
  perbarui tautan.
- Tautan "Portal klien" pada kartu "Bagikan ke klien" di detail invoice bila portal sudah aktif.
- Audit `client.portal_enabled` dan `client.portal_rotated`.
- `ClientPortalTest` (14 test) untuk pembuatan/rotasi token, otorisasi owner/admin, isolasi klien
  dan workspace, penolakan draf/invoice terhapus/tanpa token, empty state, dan header keamanan.

### Security

- Portal hanya membaca invoice dengan `public_token` pada workspace dan klien yang sama; draf,
  invoice terhapus, invoice tanpa token, klien lain, dan workspace lain tidak pernah muncul.
- Token portal tidak fillable dan disembunyikan dari array/JSON model; respons memakai
  `no-store`, `no-referrer`, dan `noindex` dengan `throttle:60,1`.

### P1 — pengingat jatuh tempo otomatis (1 Desember 2026)

Invoice yang sudah diterbitkan dan belum lunas kini diingatkan otomatis lewat email pada jendela
yang terbatas: beberapa hari sebelum jatuh tempo, pada hari jatuh tempo, lalu berkala saat lewat
jatuh tempo. Email memakai tautan publik yang sama dengan pengiriman invoice.

### Added

- Command `invoices:send-reminders` (opsi `--dry-run`) yang dijadwalkan harian pukul 08:00.
- Kolom `invoices.last_reminder_at` dan `invoices.reminder_count` untuk idempotensi dan riwayat.
- `App\Support\InvoiceReminderSchedule` yang menentukan jenis pengingat (`upcoming`, `due`,
  `overdue`) berdasarkan `due_date`, status, dan konfigurasi.
- Mailable `InvoiceReminderMail` dan template `emails.invoice-reminder`.
- Audit `invoice.reminder_sent` berisi penerima dan jenis pengingat.
- Konfigurasi `config/invoices.php`: `INVOICE_REMINDERS_ENABLED`,
  `INVOICE_REMINDER_DAYS_BEFORE` (default 3), dan `INVOICE_REMINDER_OVERDUE_INTERVAL_DAYS`
  (default 7).
- Status pengingat terakhir dan jumlahnya pada kartu "Bagikan ke klien".
- `InvoiceReminderTest` (11 test) untuk jendela H-3/H/lewat tempo, idempotensi harian, pengulangan
  interval, invoice lunas/draf/terhapus/tanpa email, dry-run, dan konfigurasi nonaktif.

### P1 — link invoice publik dan pengiriman email (1 Desember 2026)

Invoice yang sudah diterbitkan kini memiliki tautan publik bertoken sehingga klien dapat melihat
dan mengunduh PDF tanpa akun. Pengiriman lewat email masih bergantung pada SMTP nyata; driver
lokal `log` hanya menulis email ke log.

### Added

- Kolom `invoices.public_token` (64 karakter, unik, nullable) yang dibuat saat invoice diterbitkan
  dan di-backfill untuk invoice non-draf yang sudah ada.
- Halaman publik `GET /invoice/{token}` yang hanya membaca invoice terkait token, menolak draf,
  invoice terhapus, dan token tak dikenal dengan `404`, serta mengirim header `no-store`,
  `no-referrer`, dan `noindex`.
- Endpoint PDF publik `GET /invoice/{token}/pdf` dengan pembatasan `throttle:60,1`.
- Aksi `POST invoices/{invoice}/send` untuk mengirim invoice ke email klien (atau email eksplisit
  bila snapshot kosong) memakai mailable `InvoiceMail` dan template `emails.invoice`.
- Kartu "Bagikan ke klien" pada detail invoice: tautan publik, tombol salin, buka tautan, PDF
  publik, dan formulir kirim email dengan throttle `10,1`.
- Entri audit `invoice.sent` berisi penerima.
- `InvoiceSharingTest` (15 test) untuk pembuatan token, akses publik, isolasi token, penolakan
  draf/soft delete, PDF publik, pengiriman email, email eksplisit, email kosong, dan otorisasi.

### Security

- Token publik tidak fillable dan disembunyikan dari array/JSON model.
- Pencarian token memakai `withoutGlobalScope(WorkspaceScope::class)` tanpa melepas soft delete,
  sehingga workspace lain dan invoice terhapus tidak dapat diakses.
- Hanya pemilik/admin yang dapat mengirim invoice; anggota tetap dapat melihat dan mengunduh PDF
  lewat aplikasi.

### P0 — fondasi komersial (1 Desember 2026)

Billing masih manual dan aplikasi **belum diklaim production ready**: payment gateway, SMTP nyata,
staging, serta audit visual/aksesibilitas dan tinjauan hukum masih terbuka.

### Added

- Skema langganan: `plans`, `workspace_subscriptions`, `platform_invoices`,
  `platform_invoice_sequences`, `subscription_requests`, dan flag `users.is_platform_admin`.
- Paket Gratis dan Pro dari `config/billing.php` dengan harga, limit, fitur, dan masa coba yang
  dapat dikonfigurasi; paket di-seed lewat migrasi dan `PlanSeeder`.
- `App\Support\WorkspaceEntitlements` untuk paket efektif, pemakaian, presentase, dan penegakan
  limit klien, proyek, invoice bulanan, serta anggota.
- Halaman langganan owner (`billing.show`) dengan ringkasan paket, pemakaian, invoice platform,
  formulir permintaan paket, dan riwayat permintaan.
- Panel platform admin: dashboard, daftar/detail workspace, perubahan langganan manual, invoice
  platform, serta persetujuan/penolakan permintaan paket.
- Command `platform:make-admin {email}` (`--revoke`) dan middleware `platform`.
- Command terjadwal `subscriptions:sync` untuk mengakhiri masa coba dan periode berbayar.
- Halaman pengaturan workspace (`settings.show`) untuk nama workspace dan email penagihan.
- Undangan anggota lewat email dengan token 64 karakter, masa berlaku 7 hari, pembatasan kursi,
  halaman penerimaan publik, dan pembatalan undangan.
- Manajemen anggota: pemilik dapat mengubah peran admin/anggota dan mengeluarkan anggota.
- Mailable `WorkspaceInvitationMail` dan template email HTML.
- Halaman legal publik: syarat & ketentuan (`/syarat-ketentuan`) dan kebijakan pengembalian
  (`/kebijakan-pengembalian`), plus tautan di footer tamu dan aplikasi.
- Regresi: `BillingFoundationTest` (8 test), `PlatformAdminTest` (6 test),
  `WorkspaceSettingsTest` (12 test), dan tes halaman legal.

### Changed

- Registrasi dan provisioning workspace otomatis membuat langganan Gratis; workspace lama
  di-backfill oleh migrasi.
- Sidebar menampilkan paket aktif, tautan Pengaturan, dan panel Platform untuk admin platform.
- Login menerima parameter `redirect` yang aman untuk kembali ke halaman undangan.

### Audit Phase 7 — hardening MVP (30 November 2026)

Fase 7 pada MVP ini adalah audit menyeluruh dan hardening produksi, bukan penambahan modul
penjualan/inventori/pengaturan. Aplikasi **belum diklaim production ready** karena audit visual
manual, staging deployment, dan uji email produksi masih terbuka.

### Added

- Regression suite `Phase7HardeningTest` (14 test, 61 assertion) untuk XSS, logika jatuh tempo,
  edit draf invoice, task pada proyek terhapus, header keamanan, rate limit registrasi, halaman
  privasi, gating diagnostik, field tenggat tugas, error penerbitan invoice, dan label klien
  setelah soft delete.
- Middleware `App\Http\Middleware\SecurityHeaders` dengan `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP baseline, dan HSTS pada HTTPS
  produksi.
- Konfigurasi `APP_FORCE_HTTPS` dan `TRUSTED_PROXIES` yang terhubung ke `URL::forceScheme()` dan
  `TrustProxies::at()`.
- Konfigurasi `APP_TIMEZONE` dengan default `Asia/Jakarta`.
- Halaman kebijakan privasi publik `GET /privasi` beserta tautan di footer tamu dan aplikasi.
- `.env.production.example` dengan default produksi (debug off, HTTPS, secure cookie, log harian).
- `scripts/backup-database.ps1` dan `scripts/restore-database.ps1` dengan kredensial dari `.env`,
  file opsi sementara, dan retensi backup.
- `docs/DEPLOYMENT.md`: kebutuhan server, HTTPS/proxy, queue, scheduler, backup/restore, rollback,
  checklist go-live, dan batasan yang masih terbuka.
- Throttle `10/menit` pada `POST /register`.

### Fixed

- **Stored XSS (kritis):** dialog konfirmasi hapus proyek dan tugas memakai `@js(...)` sehingga nama
  yang berisi kutip/tag tidak dapat menyuntikkan JavaScript.
- Invoice tanpa `due_date` dan invoice yang jatuh tempo hari ini tidak lagi ditandai
  "telah jatuh tempo"; hanya tanggal sebelum hari ini yang dihitung lewat tenggat.
- Draf invoice dengan tenggat lampau dapat disunting tanpa gagal validasi `after_or_equal:today`;
  penerbitan tetap menolak tenggat sebelum tanggal terbit.
- Counter nomor invoice periode pertama dibuat dengan `insertOrIgnore` + `lockForUpdate` sehingga
  pembuatan paralel tidak gagal karena unique `(workspace_id, period)`.
- Edit task pada proyek yang sudah di-soft-delete mengembalikan `404`; update/hapus mengarah ke
  daftar proyek alih-alih error karena relasi `project` null.
- Form pembayaran invoice tetap terbuka saat validasi gagal sehingga pesan error terlihat.
- **Field tenggat tugas tidak dirender:** `@if` di dalam tag `<x-input>` membuat komponen gagal
  dikompilasi; hint sekarang dihitung di `@php` dan field `due_date` tampil di form tambah/edit.
- Error aksi penerbitan invoice (`due_date`, `total`, `status`) ditampilkan di halaman detail,
  tidak lagi hanya tersimpan di session.
- Proyek tetap menampilkan nama klien yang sudah di-soft-delete melalui `withTrashed()` pada
  relasi `Project::client()`.
- Footer layout tamu tidak lagi mencetak versi Laravel/PHP.
- Label "Fase 6" yang basi di sidebar, dashboard, laporan, dan panel tamu diganti menjadi penanda
  MVP yang netral.
- Komponen alert memakai `role="status"`/`role="alert"` dan `aria-live` yang sesuai varian.
- Diagnostik platform (versi Laravel/PHP/MySQL) hanya dirender untuk owner/admin; footer tidak lagi
  mencetak versi framework/PHP.
- Label sidebar modul yang belum ada diubah dari "Fase 7" menjadi "Segera" agar tidak menyiratkan
  modul sudah dikirim.

### Changed

- Default timezone aplikasi menjadi `Asia/Jakarta` (dapat diubah lewat `APP_TIMEZONE`).
- Dokumentasi keamanan, progres, dan pengembangan diperbarui untuk mencerminkan audit Fase 7 dan
  batasan yang masih terbuka.

## [0.6.0] — 2026-11-19

### Added

- Dashboard workspace berbasis data aktual: total klien, proyek aktif, pendapatan dari pembayaran
  sah, piutang, invoice jatuh tempo, proyek terbaru dengan progres, tugas mendatang, dan invoice
  terbaru. Tidak ada statistik hardcoded atau data contoh.
- Halaman laporan `GET /reports` (`reports.index`) berisi ringkasan periode, tren pendapatan
  bulanan, klien teratas, sebaran status invoice, sebaran status proyek, dan daftar invoice
  jatuh tempo.
- `App\Support\ReportPeriod` dengan preset `this_month` (default), `last_month`, `last_30_days`,
  `this_quarter`, `this_year`, `all`, dan `custom` (`from`/`to` format `Y-m-d`). Input tidak
  valid, parameter array, tanggal overflow, atau rentang terbalik jatuh kembali ke `this_month`.
- `App\Support\WorkspaceMetrics` sebagai sumber tunggal agregasi: pendapatan, jumlah pembayaran,
  piutang, jatuh tempo, tren bulanan, peringkat klien, sebaran status, proyek/tugas terbaru, dan
  daftar terbaru. Semua query ter-scope ke workspace aktif.
- Komponen `period-filter` yang dipakai bersama dashboard dan laporan, plus penjelasan semantik
  filter di UI.
- `App\Support\Formatter::rupiah()` untuk format rupiah konsisten (`Rp 1.250.000,00`) di seluruh
  tampilan.
- Ikon `chart`, menu sidebar "Laporan", penanda Fase 6, dan penanda modul mendatang Fase 7.
- Test baru: `ReportPeriodTest`, `DashboardReportTest`, dan `ReportsPageTest`.

### Changed

- `DashboardController` memakai `WorkspaceMetrics` dan `ReportPeriod`; perhitungan get/reduce di
  controller diganti agregasi SQL agar biaya halaman tidak tumbuh mengikuti jumlah baris.
- Kartu dashboard lama diganti lima metrik utama dan bagian keuangan menjadi "Invoice terbaru"
  tanpa kartu duplikat.
- Penanda fase di sidebar, layout aplikasi, layout tamu, dan footer naik ke Fase 6. Penjualan,
  inventori, dan pengaturan ditandai Fase 7.
- Seluruh tampilan nominal invoice/index/detail/PDF memakai `Formatter::rupiah()`.
- Dokumentasi (README, arsitektur, database, keamanan, pengembangan, progres) diperbarui untuk
  Fase 6.

### Fixed

- Tautan periode tidak lagi membawa query string lama; preset dan rentang khusus membangun URL
  sendiri dari `route()`.
- Input `period` non-string (array) tidak lagi dipaksa menjadi string, sehingga tidak memicu
  warning dan selalu jatuh ke default.

### Security

- Dashboard dan laporan hanya membaca data workspace aktif melalui global scope; tidak menerima
  `workspace_id` dari request dan tidak menambah jalur tulis.
- Isolasi tenant diuji untuk angka laporan, klien teratas, tren, invoice jatuh tempo, dan daftar
  terbaru. Pembayaran yang sudah di-soft-delete tetap dikecualikan dari pendapatan.
- Laporan dapat dilihat semua anggota workspace (read-only); aksi tulis tetap mengikuti policy
  invoice/pembayaran yang sudah ada.

## [0.5.0] — 2026-11-19

### Added

- Modul invoice: daftar dengan pagination, pencarian nomor/nama klien, filter status, halaman
  detail berisi item, ringkasan pembayaran, saldo, dan riwayat audit.
- Form tambah/ubah invoice dengan item dinamis (deskripsi, kuantitas, harga satuan), tarif pajak
  persen, tenggat, dan catatan. Subtotal, pajak, serta total selalu dihitung ulang di server.
- Nomor invoice unik per workspace dengan format `INV/{YYYYMM}/{urutan}`. Counter disimpan di
  `invoice_sequences` dan dikunci `lockForUpdate` di dalam transaksi pembuatan sehingga dua
  invoice tidak pernah berbagi nomor.
- Snapshot billing (`client_name`, `client_email`, `client_phone`, `client_address`) dibekukan
  saat invoice dibuat sehingga riwayat tidak berubah ketika data klien diubah atau dihapus.
- Alur draf → terbit: draf bebas diubah/dihapus, penerbitan mengisi `issue_date`, menolak total
  nol dan tenggat sebelum tanggal terbit. Invoice terbit bersifat tetap.
- Pembayaran manual: nominal, tanggal bayar, metode, referensi, dan catatan, dengan validasi
  nominal > 0 dan tidak melebihi sisa tagihan.
- Status invoice otomatis: `draft`, `issued`, `partially_paid`, `paid`, dihitung ulang dari
  pembayaran aktif setiap kali pembayaran dicatat atau dihapus.
- Ekspor PDF invoice (dompdf) dengan unduhan aman per workspace dan nama file dari nomor invoice.
- Audit trail append-only pada `audit_logs` untuk `invoice.created`, `invoice.updated`,
  `invoice.issued`, `invoice.deleted`, `invoice.payment_recorded`, dan
  `invoice.payment_deleted`, lengkap dengan aktor, workspace, subjek, dan properti.
- Dukungan UI: sidebar "Invoice", kartu keuangan dashboard (belum dibayar, invoice aktif,
  lunas, invoice terbaru), ikon `receipt`, `wallet`, dan `percent`.
- Dependensi `barryvdh/laravel-dompdf` untuk ekspor PDF.

### Changed

- Nominal uang kini disimpan sebagai `DECIMAL(18,2)` (bukan integer rupiah) dan seluruh
  aritmetika melewati `App\Support\Money` berbasis bcmath dengan pembulatan half-up di skala
  akhir. Kuantitas memakai `DECIMAL(12,3)`.
- Penanda fase UI naik ke Fase 5; modul penjualan dan inventori ditandai Fase 6.
- Dokumentasi (README, arsitektur, database, keamanan, progres) disesuaikan untuk Fase 5.

### Fixed

- Nomor invoice tidak lagi dibuang saat pembuatan: kolom server-owned diisi dengan `forceFill`
  setelah snapshot klien tersedia, sehingga insert memenuhi kolom `client_name` NOT NULL.
- Rekalkulasi pembayaran hanya melepas scope workspace, bukan seluruh global scope, agar
  pembayaran yang sudah di-soft-delete tidak ikut dijumlahkan.
- Template PDF tidak lagi memakai `display: block` pada tabel yang memicu
  `Parent table not found for table cell` di dompdf.

### Security

- Melihat invoice dan mengunduh PDF terbuka untuk seluruh anggota workspace; membuat, mengubah,
  menerbitkan, menghapus invoice, serta mencatat dan menghapus pembayaran hanya untuk
  owner/admin melalui `WorkspaceRole::canManageInvoices()`.
- Isolasi tenant diuji untuk detail, edit, ubah, hapus, terbit, PDF, pencatatan pembayaran, dan
  penghapusan pembayaran lintas workspace (respons `404`), serta penolakan `client_id` asing.
- `invoice_number`, `status`, total, dan snapshot tidak pernah diambil dari input pengguna.

## [0.4.0] — 2026-11-18

### Added

- Modul manajemen proyek: daftar dengan pagination dan pencarian (`nama`, `deskripsi`), filter
  status dan klien, halaman detail dengan ringkasan tanggal, ringkasan tugas, daftar tugas, dan
  progres terhitung.
- Enum `ProjectStatus` (`planning`, `active`, `on_hold`, `completed`, `cancelled`) dengan label
  Indonesia. Tidak ada arsip terpisah untuk proyek; status `on_hold`/`cancelled` menggantikannya.
- Tabel `projects`: `workspace_id`, `client_id` (nullable, wajib satu workspace dengan proyek),
  `name`, `description`, `status`, `start_date`, `deadline`, `created_by`, `softDeletes`, indeks
  `(workspace_id, status)` dan `(workspace_id, client_id)`.
- Modul manajemen tugas: tambah/ubah/hapus tugas dari halaman detail proyek, perubahan status
  cepat dari daftar tugas, filter `?task_status=`, `?priority=`, dan `?assignee_id=`.
- Enum `TaskStatus` (`todo`, `in_progress`, `review`, `done`) dan `TaskPriority` (`low`,
  `medium`, `high`, `urgent`) dengan label Indonesia.
- Tabel `tasks`: `workspace_id` (mengikuti proyek), `project_id`, `title`, `description`,
  `status`, `priority`, `assignee_id` (wajib anggota workspace), `due_date`, `created_by`,
  `softDeletes`, dan indeks `(workspace_id, status)`, `(workspace_id, priority)`,
  `(workspace_id, assignee_id)`.
- Progres proyek dihitung dinamis dari proporsi tugas berstatus `done`
  (`Project::progressPercent()`); tidak ada kolom `progress` di database, dan tugas yang
  dihapus tidak lagi dihitung.
- Halaman form tambah/ubah proyek dan tugas dengan validasi antar-tabel: `deadline` proyek tidak
  boleh mendahului `start_date`, dan `due_date` tugas tidak boleh melewati `deadline` proyek.
- Dashboard menampilkan kartu statistik proyek, penghitung tugas lewat tenggat, daftar proyek
  terbaru dengan progres nyata, dan aksi cepat.
- Policy `ProjectPolicy` dan `TaskPolicy`; penghapusan proyek dibatasi owner/admin
  (`WorkspaceRole::canDeleteProjects()`), penghapusan tugas dibolehkan untuk semua anggota.
- Test proyek & tugas: manajemen (CRUD, validasi tanggal, klien/penanggung jawab satu workspace,
  pencarian, filter, progres, soft delete), isolasi tenant (detail/edit/update/delete/form →
  `404`, scope fail-closed, proyek asing), dan matriks policy.

### Changed

- Route baru: resource `projects`, `projects/{project}/tasks/create|store`, serta
  `tasks/{task}/edit|status|update|destroy` di dalam grup `auth`, `verified`, `workspace`.
- Sidebar menambahkan menu "Proyek"; penanda fase dan footer diperbarui ke Fase 4.
- Factory `ProjectFactory::forClient()` dan `TaskFactory` selaras dengan global scope sehingga
  aman dipakai tanpa konteks workspace aktif.
- Dokumentasi (README, arsitektur, database, keamanan, pengembangan, progres) disesuaikan untuk
  Fase 4.

### Security

- Isolasi tenant diperluas ke proyek dan tugas: akses lintas workspace untuk baca, ubah, hapus,
  dan membuat tugas di proyek asing menghasilkan `404` dan diuji.
- `workspace_id`, `created_by`, dan status awal proyek/tugas ditentukan server, tidak pernah
  dari input.
- Validasi `client_id`, `assignee_id`, dan proyek tujuan tugas selalu menyertakan klausa
  `workspace_id` eksplisit (bukan `Rule::exists()` polos yang melewati global scope), sehingga
  referensi lintas workspace ditolak.
- Penghapusan proyek hanya untuk owner/admin dengan soft delete; tugas juga soft delete dan
  tetap dapat dipulihkan dari database.

## [0.3.0] — 2026-11-17

### Added

- Modul manajemen klien: daftar dengan pagination, pencarian (`nama`, `email`, `perusahaan`),
  filter tipe (individu/perusahaan), dan tab status (aktif/diarsipkan) dengan penghitung.
- Halaman detail klien berisi profil, kontak, alamat, riwayat data (dibuat/diubah/oleh siapa),
  dan catatan.
- Aksi arsip dan pulihkan: arsip hanya mengubah status menjadi `archived` tanpa menghapus data;
  pulihkan mengembalikan status ke `active`. Klien arsip tetap dapat dilihat, dicari, dan dibuka
  dari tab arsip.
- Hapus klien memakai soft delete (`deleted_at`) dan dibatasi peran owner/admin.
- Kolom klien baru: `client_type`, `company_name`, `address`, `city`, `country`, `status`,
  dan `deleted_at` beserta indeks `(workspace_id, status)` dan `(workspace_id, client_type)`.
- Migration reversibel `2026_11_17_000001_rename_customers_to_clients`: mengubah nama tabel
  `customers` menjadi `clients` dengan `down()` yang memulihkan struktur lama tanpa kehilangan
  baris data (terverifikasi rollback → migrate ulang).
- Enum `ClientType` dan `ClientStatus` dengan label Indonesia.
- Halaman tambah dan ubah klien dengan tipe klien, nama perusahaan, alamat, kota, negara, dan
  catatan; `store`/`update` kini mengarahkan ke halaman detail.
- Konfirmasi arsip dan hapus di UI (desktop dan mobile).
- Policy `ClientPolicy` dengan aksi `archive` dan `restore` yang tetap tunduk pada keanggotaan
  dan kecocokan workspace.
- Test klien: manajemen (CRUD, pencarian, filter, detail, validasi, unique lintas workspace),
  arsip/pulihkan, isolasi tenant (detail/edit/update/delete/archive/restore → `404`), dan matriks
  policy.

### Changed

- Tabel, model, controller, request, policy, route, view, factory, dan test `Customer` dipindah
  ke entitas `Client`; `Workspace::clients()`, `WorkspaceRole::canDeleteClients()`, sidebar
  "Klien", serta kartu statistik dan daftar klien terbaru pada dashboard.
- Daftar klien memakai tabel pada desktop dan kartu pada mobile, dengan empty state yang
  berbeda untuk daftar kosong, hasil pencarian kosong, dan tab arsip kosong.
- Penanda fase UI diperbarui: modul terkunci "Fase 4", status aktif "Fase 3".
- Dokumentasi (README, arsitektur, database, keamanan, pengembangan, progres) disesuaikan untuk
  Fase 3.

### Security

- Isolasi tenant diperluas ke seluruh operasi klien termasuk detail, archive, dan restore: akses
  lintas workspace menghasilkan `404` dan diuji.
- `workspace_id`, `status`, dan `created_by` klien ditentukan server, tidak pernah dari input.
- Validasi unique email per workspace mengikuti unique constraint database (termasuk klien
  arsip dan soft-deleted) untuk mencegah duplikasi pada riwayat transaksi masa depan.
- Aksi hapus klien hanya untuk owner/admin; member dapat mengarsipkan dan memulihkan.

## [0.2.0] — 2026-11-16

### Added

- Registrasi akun dengan pembuatan workspace dan membership owner secara transaksional.
- Login dengan rate limit 5 percobaan per menit, opsi "ingat saya", dan logout yang
  menginvalidasi sesi.
- Verifikasi email wajib (`MustVerifyEmail` + middleware `verified`) dengan signed URL dan
  pengiriman ulang.
- Lupa kata sandi dan reset kata sandi memakai password broker Laravel.
- Kebijakan kata sandi default: minimal 8 karakter, mengandung huruf dan angka.
- Tabel `workspaces`, pivot `workspace_user`, kolom `users.current_workspace_id`, dan tabel
  `customers` beserta factory.
- Enum `WorkspaceRole` (`owner`, `admin`, `member`) dan action `ProvisionUserWorkspace`.
- `WorkspaceContext` scoped dan middleware `ResolveWorkspaceContext` dengan urutan resolusi
  sesi → kolom user → keanggotaan tertua → provisioning otomatis.
- Perpindahan workspace dengan otorisasi keanggotaan.
- Global scope `WorkspaceScope` yang fail-closed pada model `Customer`.
- Policy `WorkspacePolicy` dan `CustomerPolicy` beserta matriks peran.
- CRUD pelanggan dengan pagination, validasi unique per workspace, dan otorisasi hapus.
- Halaman auth Indonesia: login, register, lupa sandi, reset sandi, verifikasi email.
- Dashboard workspace dan halaman pelanggan yang responsif, light/dark, serta sadar workspace.
- Berkas locale Indonesia untuk autentikasi, password, dan validasi.
- Test registrasi, login, logout, rate limit, verifikasi email, reset sandi, konteks workspace,
  perpindahan workspace, CRUD pelanggan, policy, dan isolasi tenant.
- Dokumentasi Fase 2 pada README, arsitektur, database, keamanan, pengembangan, progres, dan
  changelog.

### Changed

- `/` kini memerlukan login dan verifikasi email; halaman menampilkan workspace aktif, pelanggan,
  anggota, peran, dan kesehatan platform.
- `/design` kini berada di balik autentikasi dan verifikasi email.
- Sidebar menampilkan workspace aktif, peran, pemilih workspace, dan aksi logout.
- Layout aplikasi menampilkan status verifikasi dan identitas pengguna.
- Dashboard tidak lagi berupa ringkasan fondasi publik; data berasal dari workspace aktif.

### Security

- Isolasi tenant berlapis: global scope fail-closed, policy, route model binding `404`, dan
  unique constraint per workspace.
- Akses lintas workspace untuk baca, ubah, dan hapus ditolak dan diuji.
- Workspace dari sesi/kolom user hanya dipakai jika pengguna masih anggota.
- Verifikasi email memakai signed URL dan pencocokan hash email.
- Semua form memakai CSRF; sesi diregenerasi setelah login dan diinvalidasi saat logout.
- Validasi pelanggan tidak menerima `workspace_id` dari input pengguna.

### Fixed

- Relasi `User::workspaces()` dan `Workspace::members()` memakai pivot `workspace_user` secara
  eksplisit agar sesuai migrasi.
- Middleware `workspace` diprioritaskan sebelum `SubstituteBindings` agar implicit route model
  binding berjalan di dalam konteks tenant.
- `created_by` pelanggan diisi server dan tidak lagi hilang karena mass-assignment.

## [0.1.0] — 2026-11-16

### Added

- Proyek Laravel 13.42.0 dengan PHP 8.4.27 dan MySQL 8.4.7.
- Konfigurasi database lokal `usahaflow` dan database test `usahaflow_test`.
- Sembilan tabel bawaan Laravel melalui tiga migrasi.
- Design system Tailwind 4 berbasis token `--ui-*` dengan palet terang dan gelap.
- Tipografi Plus Jakarta Sans (heading) dan Inter (body), dimuat lokal via fontsource.
- Layout aplikasi responsif: sidebar desktop, drawer mobile, topbar, footer, skip link.
- Komponen Blade: logo, ikon, tombol, kartu, stat card, badge, input, nav link, sidebar,
  theme toggle, dan layout aplikasi.
- Sistem tema sistem/terang/gelap dengan penyimpanan `localStorage` dan skrip pra-paint.
- Halaman `/` berisi ringkasan fondasi dari data runtime nyata (tanpa metrik contoh).
- Halaman `/design` sebagai referensi warna, tipografi, komponen, form, permukaan, dan tema.
- Dukungan Alpine.js untuk tema, drawer, dan state UI dasar.
- Pengujian fitur untuk dashboard, design system, health check, database MySQL, dan aset lokal.
- Dokumentasi: README, arsitektur, database, keamanan, pengembangan, progres, dan changelog.
- Laravel Boost sebagai dev dependency beserta pedoman `AGENTS.md` dan skill pengembangan.

### Changed

- Nama aplikasi menjadi UsahaFlow; locale aplikasi `id` dan Faker `id_ID`.
- Konfigurasi default database diarahkan ke MySQL (bukan SQLite).
- Vite tidak lagi mengunduh font dari layanan eksternal; font dibundel dari paket lokal.
- Metadata `composer.json` disesuaikan dengan proyek UsahaFlow.

### Security

- `.env` tetap diabaikan Git; `.env.example` tidak memuat kredensial.
- Ditambahkan catatan tegas bahwa autentikasi, otorisasi, dan isolasi tenant belum tersedia.
