# Keamanan

Dokumen ini memisahkan **kondisi nyata setelah audit Fase 7** dari **kebijakan yang wajib
diterapkan** saat modul bisnis ditambahkan. Jangan menganggap fitur yang belum ada sebagai
perlindungan.

## 1. Postur saat ini

Yang sudah berlaku:

- Registrasi, login, logout, verifikasi email, dan reset kata sandi sudah aktif.
- Kata sandi di-hash dengan cast `hashed` Laravel (bcrypt, `BCRYPT_ROUNDS` dari `.env`).
- Email wajib diverifikasi sebelum mengakses dashboard, pelanggan, dan design system.
- Tautan verifikasi memakai signed URL dan mencocokkan id pengguna serta hash email.
- Login dibatasi 5 percobaan per menit per kombinasi email + IP; pesan gagal tidak membedakan
  email yang tidak ada dan kata sandi yang salah.
- Autentikasi dua faktor TOTP opsional: secret dan kode pemulihan disimpan terenkripsi, login
  ditahan sampai kode valid, dan percobaan kode dibatasi per akun + IP. Aktivasi, regenerasi kode,
  serta penonaktifan tercatat di `audit_logs`.
- Permintaan reset kata sandi dan pengiriman ulang verifikasi dibatasi `throttle:6,1`.
- Sesi diregenerasi setelah login; logout menginvalidasi sesi dan meregenerasi token CSRF.
- Semua form web memakai CSRF middleware; layout menyediakan meta `csrf-token`.
- Session memakai driver `database`, cookie `HttpOnly`, dan `SameSite=Lax` (default konfigurasi).
- Semua output Blade di-escape secara default (`{{ }}`); tidak ada `{!! !!}` pada data pengguna.
  Dialog konfirmasi hapus untuk proyek dan tugas memakai `@js(...)` sehingga nama yang berisi
  tanda kutip atau tag tidak dapat menyuntikkan JavaScript (celah stored XSS yang ditemukan dan
  diperbaiki pada audit Fase 7).
- `.env` diabaikan Git; hanya `.env.example` yang di-commit dan tidak memuat rahasia.
- `APP_DEBUG=true` hanya untuk lingkungan lokal; produksi wajib `false`.
- Isolasi tenant diterapkan dan diuji (lihat bagian 3).
- Aksi klien, proyek, dan invoice yang destruktif (hapus) dibatasi peran owner/admin, konfirmasi
  di UI, dan soft delete sehingga baris tetap dapat dipulihkan dari database. Archive/restore
  klien tidak menghapus apa pun: hanya mengubah kolom `status` dan tetap tunduk pada policy serta
  scope workspace. Penghapusan tugas lembut dan terbuka untuk semua anggota workspace.
- Invoice terbit bersifat tetap; hanya draf yang dapat diubah atau dihapus. Pembayaran hanya
  dapat dicatat dan dihapus oleh owner/admin, dan pembayaran berlebih ditolak.
- Aksi keuangan sensitif dicatat di `audit_logs` append-only (aktor, workspace, subjek, properti).
- Dashboard dan laporan menampilkan angka yang dihitung dari database workspace aktif melalui
  `WorkspaceMetrics`; tidak ada statistik hardcoded dan tidak ada `workspace_id` dari request.
- Filter periode laporan hanya menerima preset yang dikenal atau rentang `Y-m-d` yang valid dan
  berurutan; input rusak jatuh kembali ke `this_month` tanpa menyentuh data workspace lain.
- Langganan workspace ditentukan server-side dari `workspace_subscriptions`; paket tanpa akses
  jatuh kembali ke paket Gratis. Limit klien, proyek, invoice bulanan, dan anggota ditegakkan di
  controller, bukan hanya disembunyikan di UI.
- Undangan anggota memakai token acak 64 karakter, berlaku 7 hari, terikat pada satu email, dan
  tidak dapat dipakai ulang. Undangan `pending` dihitung sebagai kursi terpakai.
- Panel platform hanya untuk pengguna ber-flag `users.is_platform_admin` melalui middleware
  `platform`; flag diberikan lewat command server, bukan registrasi atau form.
- Invoice yang sudah diterbitkan memiliki token publik 64 karakter. Halaman `GET /invoice/{token}`
  hanya membaca invoice yang cocok, menolak draf/terhapus/token tak dikenal dengan `404`, dan
  mengirim `Cache-Control: no-store`, `Referrer-Policy: no-referrer`, serta `X-Robots-Tag: noindex`.
  Token tidak fillable dan disembunyikan dari array/JSON model.

Keterbatasan yang harus disadari:

- **Rate limit registrasi sudah ditambahkan** (`throttle:10,1` pada `POST /register`), tetapi
  belum ada pembatasan tambahan seperti verifikasi email sebelum membuat workspace baru.
- **Belum ada pembatasan sesi per perangkat.** Pengguna tidak dapat melihat atau mencabut sesi
  lain; logout hanya mengakhiri sesi saat ini. Audit trail mencakup aksi keuangan, komersial, dan
  keamanan akun, belum seluruh aplikasi.
- **Reset kata sandi tidak mengakhiri sesi lain.** `remember_token` diperbarui, tetapi cookie
  sesi yang masih aktif di perangkat lain tidak langsung dicabut.
- Belum ada alur perubahan email dengan verifikasi ulang.
- Security header baseline sudah dikirim (`X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, CSP, dan HSTS saat HTTPS). CSP masih mengizinkan
  inline script/style dan `unsafe-eval` karena tema pra-paint dan Alpine.js; CSP ketat dengan
  nonce/hash belum diterapkan.
- Diagnostik platform (versi Laravel/PHP/MySQL dan checklist runtime) kini hanya dirender untuk
  owner/admin, bukan seluruh anggota workspace; footer tamu dan aplikasi tidak mencetak versi
  framework/PHP.
- Belum ada audit dependensi formal, uji beban, atau pengujian penetrasi.
- Peran dapat diubah dan anggota dapat diundang/dikeluarkan lewat halaman Pengaturan. Transfer
  kepemilikan tersedia lewat UI hanya untuk owner, dengan konfirmasi kata sandi saat ini dan audit.
- Kebijakan privasi (`/privasi`), syarat & ketentuan (`/syarat-ketentuan`), dan kebijakan
  pengembalian (`/kebijakan-pengembalian`) masih berupa draf operasional yang perlu ditinjau
  penasihat hukum sebelum peluncuran komersial.
- Billing masih manual: tidak ada verifikasi pembayaran otomatis atau rekonsiliasi payment gateway.
  Admin platform harus memeriksa pembayaran sebelum menandai invoice lunas atau mengaktifkan paket.

## 2. Rahasia dan konfigurasi

- Jangan pernah commit `.env`, `auth.json`, kunci privat, atau dump database.
- `APP_KEY` adalah rahasia; regenerasi hanya dengan konsekuensi data terenkripsi lama tidak terbaca.
  Ganti kunci tanpa rotasi ulang berarti secret TOTP dan kode pemulihan 2FA tidak dapat didekripsi,
  sehingga pengguna kehilangan akses 2FA dan harus menonaktifkannya lewat database/dukungan.
- Kata sandi MySQL lokal saat ini tercatat di `.env` mesin pengembangan. Ganti sebelum
  environment dibagikan, dan gunakan kata sandi berbeda untuk produksi.
- Jangan menaruh kredensial di dokumentasi, screenshot, issue, atau pesan commit.
- Untuk produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan secret manager
  (bukan file yang dibagikan lewat chat).
- Konfigurasi cookie produksi: `Secure`, `HttpOnly`, `SameSite=Lax` (atau `Strict` bila alur
  mengizinkan), serta `SESSION_ENCRYPT=true` bila data sesi dianggap sensitif.

## 3. Isolasi tenant

Setiap tabel domain memiliki `workspace_id`. Fase 2–6 menerapkan pertahanan berlapis:

1. **Workspace aktif** diresolusikan server-side dari sesi, lalu kolom
   `users.current_workspace_id`, lalu keanggotaan tertua. Input pengguna tidak dapat menunjuk
   workspace sembarang.
2. **Validasi keanggotaan** dilakukan setiap kali workspace dari sesi atau kolom user dipakai.
   Nilai basi dari pengguna lain diabaikan.
3. **Global scope** `WorkspaceScope` menyaring `workspace_id` dan gagal tertutup (`1 = 0`) bila
   konteks tidak tersedia.
4. **Policy** memeriksa keanggotaan, kecocokan workspace, dan peran untuk setiap aksi.
5. **Route model binding** berjalan setelah middleware workspace dan di dalam scope, sehingga ID
   workspace lain menghasilkan `404` tanpa membocorkan keberadaan record.
6. **Unique constraint** menyertakan `workspace_id`, misalnya email klien unik per workspace.
7. **Relasi terikat tenant**: tugas hanya dapat dibuat di proyek workspace aktif; klien proyek
   dan penanggung jawab tugas wajib berasal dari workspace yang sama (`exists` dengan klausa
   `workspace_id` eksplisit, bukan `Rule::exists()` polos yang melewati global scope). Daftar
   tugas lintas proyek (`/tasks`) tetap memakai global scope dan `TaskPolicy@viewAny`, sehingga
   tidak ada jalur query yang membaca tugas workspace lain.
8. **Test negatif** mencakup detail, ubah, hapus, archive, restore, daftar, dashboard, laporan,
   tambah tugas di proyek asing, invoice, pembayaran, PDF, dan policy lintas workspace.
9. **Tautan invoice publik** adalah pengecualian terkontrol: hanya `PublicInvoiceController` yang
   melewati `WorkspaceScope`, mencari berdasarkan `public_token` unik, tetap memakai soft delete,
   dan tidak pernah menerima `workspace_id` dari request. Semua jalur lain tetap memakai scope.
10. **Portal klien** memakai pengecualian yang sama: `PublicClientPortalController` mencari
    `clients.portal_token` tanpa scope workspace, lalu membatasi setiap invoice pada `workspace_id`
    dan `client_id` klien tersebut, hanya status non-draf dan hanya invoice yang punya
    `public_token`. Draf, invoice terhapus, klien lain, dan workspace lain tidak pernah tampil.
    Token portal tidak fillable, disembunyikan dari serialisasi, dan dapat dirotasi untuk mencabut
    tautan lama.
11. **Ekspor CSV** dibatasi ke owner/admin melalui `WorkspacePolicy@update`, memakai scope
    workspace, dan menulis audit `data.exported`. `CsvExporter` menetralkan sel yang dimulai
    `=`, `+`, `-`, `@`, tab, atau carriage return dengan awalan `'` untuk mencegah formula
    injection saat file dibuka di spreadsheet.
12. **Ekspor laporan** dibatasi ke owner/admin melalui `WorkspaceRole::canExportReports()`, memakai
    `CsvExporter` yang sama, dan menulis audit `report.exported`. PDF hanya berisi data workspace
    aktif pada periode terpilih; anggota tetap dapat melihat laporan di aplikasi tetapi tidak dapat
    mengunduhnya.
13. **Impor klien CSV** dibatasi ke owner/admin melalui `ClientPolicy@import`, memakai aturan
    validasi yang sama dengan form klien, dan menolak seluruh file bila ada satu baris tidak valid.
    Email unik per workspace diperiksa termasuk terhadap klien soft-deleted; duplikat di dalam file
    ditolak. File dibatasi 2 MB/1.000 baris dan tidak ada penulisan parsial.
14. **Probe `/health` publik** hanya mengevaluasi pemeriksaan kritis dan mengembalikan body minimal
    tanpa detail database, cache, storage, atau antrean. Endpoint dibatasi `throttle:60,1` dan
    `Cache-Control: no-store`. Pemeriksaan lanjutan hanya tersedia lewat command
    `app:health-check` yang dijalankan operator.
15. **Impor proyek CSV** dibatasi ke owner/admin melalui `ProjectPolicy@import`. Klien hanya
    dicocokkan di dalam workspace aktif (email lebih dulu, lalu nama yang unik); email klien dari
    workspace lain atau nama ambigu membatalkan seluruh file. Semua baris divalidasi sebelum
    transaksi insert dan tidak ada penulisan parsial.
16. **Impor invoice CSV** dibatasi ke owner/admin melalui `InvoicePolicy@import` dan hanya membuat
    invoice draf. Impor tidak menerbitkan invoice, tidak mencatat pembayaran, dan tidak membuat
    `public_token`, sehingga file impor tidak dapat memicu pengiriman atau membuka tautan publik.
    Klien hanya dicocokkan di workspace aktif; kuota invoice bulanan dicek sebelum insert dan semua
    baris divalidasi lebih dulu tanpa penulisan parsial.
17. **Produk dan stok** memakai scope workspace dan `ProductPolicy`. Semua anggota boleh melihat,
    menambah, mengubah, dan mencatat stok; hapus produk hanya owner/admin. Mutasi stok hanya lewat
    `RecordStockMovementAction` yang mengunci baris produk dalam transaksi. Stok tidak boleh negatif,
    jasa tidak memiliki stok, dan produk berstok tidak dapat dihapus atau diubah menjadi jasa
    sebelum stoknya 0. Endpoint stok dibatasi `throttle:30,1` dan setiap mutasi menulis audit.
18. **Penjualan** memakai scope workspace dan `SalePolicy`. Semua anggota boleh melihat dan mencatat
    penjualan; pembuatan invoice dari penjualan hanya owner/admin, sekali per penjualan, dan selalu
    menghasilkan draf tanpa `public_token`. Produk/klien lintas workspace dan produk nonaktif ditolak.
    Stok hanya dikurangi lewat `RecordStockMovementAction` di dalam transaksi
    `CreateSaleAction`, sehingga stok kurang membatalkan seluruh penjualan dan stok tidak pernah
    negatif. Endpoint invoice penjualan dibatasi `throttle:10,1`; `sale.created` dan `sale.invoiced`
    dicatat di audit. Void penjualan tanpa invoice/retur hanya untuk owner/admin, mengembalikan stok
    lewat ledger, dan menolak penjualan yang sudah berinvoice, memiliki retur, atau sudah void.
19. **Pengeluaran** memakai scope workspace dan `ExpensePolicy`. Semua anggota boleh melihat, tetapi
    tambah, ubah, dan hapus hanya owner/admin. Jumlah divalidasi sebagai literal desimal positif
    sebelum `Money` dipanggil agar input bukan angka ditolak sebagai error validasi, bukan exception.
    Penghapusan bersifat soft delete dan setiap mutasi (`expense.created`, `expense.updated`,
    `expense.deleted`) menulis audit. Akses lintas workspace menghasilkan `404`.
20. **Laporan laba** hanya membaca data workspace aktif lewat scope model (invoice, pembayaran,
    penjualan, retur, dan pengeluaran). HPP dijumlahkan dari penjualan yang tertaut ke invoice lunas
    milik workspace tersebut; tidak ada data tenant lain yang ikut terhitung. Retur yang mengurangi
    pendapatan/HPP dibatasi ke retur yang penjualannya tertaut invoice lunas dan tetap memakai scope
    workspace. Halaman laporan bersifat read-only dan tidak menambahkan jalur tulis baru. Unduhan
    CSV/PDF memakai data yang sama, dibatasi owner/admin, dan dicatat sebagai `report.exported`.
21. **Retur penjualan** memakai scope workspace dan `SaleReturnPolicy` untuk tampilan; pencatatan
    diotorisasi lewat `SalePolicy@recordReturn` sehingga semua anggota boleh mencatat. Item retur
    wajib milik penjualan asal dan kuantitas tidak boleh melebihi sisa yang belum diretur. Stok
    hanya bertambah lewat `RecordStockMovementAction` di dalam transaksi retur, dan setiap retur
    menulis audit `sale_return.created`. Retur bersifat append-only dan tidak mengubah penjualan,
    invoice, atau pembayaran asal; refund dilakukan manual di luar sistem.
22. **Void penjualan** memakai scope workspace dan `SalePolicy@void` (owner/admin). Hanya penjualan
    tanpa invoice dan tanpa retur yang dapat di-void; penjualan yang sudah void tidak dapat
    di-void ulang, dibuatkan invoice, atau diretur lagi. Stok produk terlacak dikembalikan lewat
    `RecordStockMovementAction` di dalam transaksi, sedangkan nomor, item, dan total penjualan
    tidak berubah. Setiap void menulis audit `sale.voided` dengan alasan, total, dan jumlah item.
23. **Transfer kepemilikan workspace** hanya dapat dimulai owner lewat `WorkspacePolicy@transferOwnership`
    dan wajib mengonfirmasi kata sandi saat ini. `TransferWorkspaceOwnershipAction` mengunci
    workspace, memastikan target adalah anggota workspace yang sama, memindahkan `owner_id` dan
    peran pivot dalam satu transaksi, lalu menulis audit `workspace.ownership_transferred`. Pemilik
    lama menjadi admin; target tidak boleh diri sendiri atau anggota workspace lain.

Aturan untuk modul berikutnya:

- Jangan memakai `withoutGlobalScopes()` di jalur request kecuali untuk operasi lintas tenant
  yang eksplisit dan diotorisasi.
- Jangan menerima `workspace_id` dari request untuk menentukan tenant tujuan.
- Jangan mengandalkan UI yang menyembunyikan tombol; periksa izin di server.
- Tambahkan test isolasi untuk setiap resource baru.

## 4. Autentikasi dan sesi

- Registrasi membuat user, workspace, dan membership owner dalam satu transaksi.
- Login memvalidasi kredensial tanpa langsung membuat sesi. Jika 2FA aktif, pengguna diarahkan ke
  langkah kedua dan baru di-login setelah kode autentikator atau kode pemulihan valid. Sesi
  diregenerasi setelah verifikasi dan `workspace_id` lama dihapus agar konteks akun sebelumnya
  tidak terbawa.
- Verifikasi email memakai `MustVerifyEmail`, middleware `verified`, signed URL, dan throttle.
- Reset kata sandi memakai password broker Laravel; token disimpan di `password_reset_tokens`
  dan hanya berlaku sesuai konfigurasi.
- Kebijakan kata sandi default: minimal 8 karakter, mengandung huruf dan angka.
- Logout menginvalidasi sesi dan meregenerasi token CSRF.
- 2FA memakai TOTP 30 detik dengan toleransi satu jendela. Delapan kode pemulihan sekali pakai
  disediakan; setiap kode yang dipakai langsung dihapus dari daftar. Percobaan kode dibatasi lima
  per menit per akun + IP dan route challenge dibatasi `throttle:10,1`.
- Redirect setelah login dibatasi ke path internal oleh `SafeRedirect`; URL absolut, `//host`,
  backslash, dan karakter kontrol jatuh kembali ke dashboard.
- Pertimbangkan rate limit registrasi dan pembatasan percobaan reset per akun.

## 5. Otorisasi dan peran

Peran aktif: `owner`, `admin`, `member`.

| Aksi | Owner | Admin | Member |
| --- | --- | --- | --- |
| Melihat dan berpindah ke workspace | Ya | Ya | Ya |
| Mengubah pengaturan workspace | Ya | Ya | Tidak |
| Menghapus workspace | Ya | Tidak | Tidak |
| Melihat/menambah/mengubah klien | Ya | Ya | Ya |
| Mengarsipkan dan memulihkan klien | Ya | Ya | Ya |
| Menghapus klien (soft delete) | Ya | Ya | Tidak |
| Melihat/menambah/mengubah proyek | Ya | Ya | Ya |
| Menghapus proyek (soft delete) | Ya | Ya | Tidak |
| Melihat/menambah/mengubah/hapus tugas | Ya | Ya | Ya |
| Melihat/menambah/mengubah produk dan mencatat stok | Ya | Ya | Ya |
| Menghapus produk (soft delete, hanya saat stok 0) | Ya | Ya | Tidak |
| Melihat dan mencatat penjualan | Ya | Ya | Ya |
| Membuat invoice draf dari penjualan (sekali per penjualan) | Ya | Ya | Tidak |
| Membatalkan (void) penjualan tanpa invoice dan retur | Ya | Ya | Tidak |
| Melihat invoice dan mengunduh PDF | Ya | Ya | Ya |
| Melihat dashboard dan laporan (read-only) | Ya | Ya | Ya |
| Mengunduh laporan laba/pengeluaran (CSV/PDF) | Ya | Ya | Tidak |
| Mengaktifkan/menonaktifkan 2FA akun sendiri | Ya | Ya | Ya |
| Membuat/mengubah/menerbitkan/menghapus invoice | Ya | Ya | Tidak |
| Membagikan tautan publik dan mengirim invoice lewat email | Ya | Ya | Tidak |
| Mengaktifkan dan memperbarui tautan portal klien | Ya | Ya | Tidak |
| Mengekspor data workspace ke CSV | Ya | Ya | Tidak |
| Mengimpor klien dari CSV | Ya | Ya | Tidak |
| Mengimpor proyek dari CSV | Ya | Ya | Tidak |
| Mengimpor invoice draf dari CSV | Ya | Ya | Tidak |
| Mencatat dan menghapus pembayaran | Ya | Ya | Tidak |
| Mengajukan perubahan paket dan mengelola langganan | Ya | Ya | Tidak |
| Mengundang anggota dan membatalkan undangan | Ya | Ya | Tidak |
| Mengubah peran anggota dan mengeluarkan anggota | Ya | Tidak | Tidak |
| Panel platform lintas workspace (`is_platform_admin`) | Ya* | Ya* | Ya* |

\* Hanya jika flag `users.is_platform_admin` aktif; flag tidak dapat diubah lewat UI. Middleware
`platform` menolak pengguna lain dengan `403`.

- Hak akses diperiksa di server melalui policy; UI hanya menyembunyikan tombol.
- Aksi destruktif tetap memerlukan konfirmasi di UI. Aksi keuangan (invoice dan pembayaran), produk/
  stok, serta penjualan menulis entri `audit_logs`; aksi klien, proyek, dan tugas belum memiliki
  audit trail.
- Owner terakhir tidak boleh dihapus atau diturunkan tanpa proses transfer kepemilikan. Gunakan
  form transfer di halaman Pengaturan; hanya owner yang dapat memulainya dan kata sandi saat ini
  wajib dikonfirmasi.
- Audit trail bersifat append-only; jangan menambahkan update atau delete pada `audit_logs`.
  Koreksi dilakukan dengan entri baru yang menjelaskan perubahan.
- Langganan dan billing diperiksa di server: limit paket ditegakkan sebelum membuat klien, proyek,
  invoice, atau undangan. Pesan limit tidak membocorkan data workspace lain.
- Permintaan paket hanya dapat diajukan pemilik/admin dan hanya satu `pending` per workspace.
  Persetujuan/penolakan hanya oleh platform admin dan menulis `audit_logs`.
- Undangan memakai token 64 karakter, berlaku 7 hari, dan hanya dapat diterima oleh pengguna yang
  emailnya sama dengan email undangan. Token tidak dapat dipakai ulang setelah diterima/dibatalkan.
  Undangan `pending` dihitung sebagai kursi agar batas anggota tidak dapat dilewati lewat undangan.
- Admin platform dapat mengubah langganan dan menerbitkan invoice lintas workspace; akses ini
  diberikan lewat command `platform:make-admin`, bukan registrasi atau UI biasa.

## 6. Validasi dan penyimpanan

- Input auth, klien, proyek, tugas, invoice, dan pembayaran melalui Form Request; aturan `exists`
  untuk `client_id` dan `assignee_id` selalu menambahkan klausa `workspace_id` agar referensi
  lintas workspace ditolak. Mass assignment dibatasi atribut yang eksplisit; `created_by`,
  `workspace_id`, nomor invoice, status, total, dan snapshot diisi server, bukan dari form.
  `workspace_id` tidak pernah berasal dari input pengguna.
- Validasi antar-tabel: `deadline` proyek tidak boleh mendahului `start_date`; `due_date` tugas
  tidak boleh melewati `deadline` proyek bila keduanya terisi; invoice hanya dapat diterbitkan
  bila total > 0 dan `due_date` tidak mendahului tanggal terbit.
- Nominal uang divalidasi sebagai desimal maksimal 2 angka di belakang koma dan disimpan sebagai
  `DECIMAL(18,2)`; kuantitas maksimal 3 angka desimal. Pembayaran wajib > 0, tidak melebihi sisa
  tagihan, dan `paid_at` tidak boleh di masa depan. Seluruh aritmetika memakai
  `App\Support\Money` (bcmath), bukan float.
- Snapshot billing (`client_name`, `client_email`, `client_phone`, `client_address`) diisi dengan
  `forceFill` setelah nomor invoice dibuat; kolom ini tidak `fillable` sehingga payload tidak
  dapat menimpanya. Perubahan data klien tidak mengubah invoice historis.
- Nomor invoice dibuat di dalam transaksi dengan `lockForUpdate` pada `invoice_sequences`; baris
  counter periode dibuat dengan `insertOrIgnore` agar dua permintaan paralel pada invoice pertama
  suatu periode tidak gagal karena unique `(workspace_id, period)`. Unique
  `(workspace_id, invoice_number)` menjadi pertahanan terakhir terhadap duplikasi.
- Periode laporan divalidasi di `ReportPeriod`: preset harus dikenal, `custom` wajib berisi dua
  tanggal `Y-m-d` yang valid dan berurutan. Nilai array/format bebas/rentang terbalik tidak pernah
  masuk ke query dan jatuh kembali ke `this_month`.
- Pencatatan dan penghapusan pembayaran, penerbitan invoice, serta perubahan invoice berjalan di
  `DB::transaction()`. Saat melewati scope tenant, gunakan
  `withoutGlobalScope(WorkspaceScope::class)` agar pembayaran yang sudah di-soft-delete tetap
  dikecualikan dari perhitungan saldo.
- Upload file (fase berikutnya): validasi MIME/ukuran, simpan di disk non-publik, dan sajikan
  melalui controller yang memeriksa otorisasi.
- Jangan menyimpan HTML mentah dari pengguna. Jika dibutuhkan, sanitasi dengan allowlist.
- Jangan mencatat kata sandi, token reset, atau isi email verifikasi di log produksi.

## 7. Header dan transport produksi

Sejak Fase 7, `App\Http\Middleware\SecurityHeaders` mengirim header berikut pada setiap respons
web:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()`
- `Content-Security-Policy: default-src 'self'; ...; frame-ancestors 'none'` (inline
  script/style dan `unsafe-eval` masih diizinkan karena tema pra-paint dan Alpine.js)
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` hanya pada HTTPS di
  lingkungan produksi

Konfigurasi minimum saat deploy:

- HTTPS wajib, redirect HTTP → HTTPS, HSTS setelah domain stabil.
- `APP_FORCE_HTTPS=true` dan `TRUSTED_PROXIES` diisi bila TLS diterminasi proxy.
- `SESSION_SECURE_COOKIE=true` pada produksi.
- Content-Security-Policy yang kompatibel dengan bundle Vite (hindari `unsafe-inline` untuk
  script baru; skrip tema saat ini inline sehingga perlu nonce/hash bila CSP ketat diterapkan).
- Cache control yang tepat untuk halaman berisi data pengguna (`no-store`).

## 8. Dependensi dan operasional

- Commit `composer.lock` dan `package-lock.json`; deploy memakai versi terkunci.
- Jalankan `composer audit` dan `npm audit` secara berkala serta sebelum rilis.
- Ikuti patch Laravel/PHP; PHP 8.4 menerima patch keamanan.
- Batasi akses MySQL ke `127.0.0.1`; jangan buka port 3306 ke jaringan publik.
- Backup terenkripsi dan uji restore; batasi akses ke dump database.
- Log tidak boleh memuat kata sandi, token, atau data pribadi lengkap.
- Email lokal memakai driver `log`; pada produksi gunakan penyedia email tepercaya dan pastikan
  tautan memakai `APP_URL` HTTPS.
- Undangan anggota dikirim sinkron lewat `Mail::to()->send()`; kegagalan kirim dicatat ke log dan
  tautan undangan tetap dapat disalin dari halaman Pengaturan. Untuk volume produksi, pertimbangkan
  queue dan monitoring pengiriman.
- Email invoice memakai pola yang sama: `Mail::to()->send()` sinkron, throttle `10,1` pada aksi
  kirim, dan audit `invoice.sent` hanya ditulis setelah mailer berhasil. Pastikan `APP_URL` HTTPS
  agar tautan invoice di email tidak menunjuk ke HTTP.
- Pengingat jatuh tempo berjalan tanpa sesi pengguna dan melewati scope workspace untuk memindai
  semua invoice. Command hanya memilih status `issued`/`partially_paid`, mengabaikan soft delete,
  serta menulis audit `invoice.reminder_sent` dengan workspace dari invoice. Jangan menaruh data
  sensitif tambahan di log command.
- Scheduler wajib berjalan agar `subscriptions:sync` mengakhiri masa coba/periode berbayar. Tanpa
  scheduler, paket kedaluwarsa tetap memberi akses sampai diperbarui manual.

## 9. Pelaporan

Belum ada saluran pelaporan publik. Untuk tahap ini, catat temuan sebagai issue privat dan
tandai sebagai `security`. Jangan membuka detail eksploitasi di issue publik.
