# Database

UsahaFlow memakai satu instance MySQL 8.4 dengan dua database: `usahaflow` untuk pengembangan dan
`usahaflow_test` untuk pengujian otomatis. Fase 6 dan audit Fase 7 **tidak menambahkan tabel atau
migrasi**; seluruh skema aktif berasal dari Fase 2–5.

## 1. Konfigurasi lokal

| Item | Nilai |
| --- | --- |
| Host / port | `127.0.0.1:3306` |
| Driver | `mysql` |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |
| Zona waktu | `Asia/Jakarta` (`APP_TIMEZONE`, dapat diubah per deployment) |
| Database aplikasi | `usahaflow` |
| Database test | `usahaflow_test` |
| User aplikasi | `usahaflow` (kata sandi hanya di `.env`) |

Instance MySQL bersifat terisolasi di `D:\tools\mysql84` dengan data di `D:\tools\mysql-data`.
Data MariaDB XAMPP di `C:\xampp\mysql\data` tidak disentuh.

Konfigurasi server ada di `D:\tools\mysql84\my.ini`. Menjalankan server:

```bat
D:\tools\mysql84\bin\mysqld.exe --defaults-file=D:\tools\mysql84\my.ini
```

Argumen `--defaults-file` **harus** berada sebelum argumen lain.

## 2. Tabel aktif

Saat ini terdapat **34 tabel dan 32 migrasi**: 9 tabel bawaan Laravel, 10 tabel/kolom domain Fase
2–5 (3 dari Fase 2, evolusi `customers` → `clients` pada Fase 3, `projects` dan `tasks` dari Fase 4,
serta `invoices`, `invoice_items`, `payments`, `invoice_sequences`, dan `audit_logs` dari Fase 5),
dan 6 tabel domain P0 (`plans`, `workspace_subscriptions`, `platform_invoice_sequences`,
`platform_invoices`, `subscription_requests`, `workspace_invitations`) plus kolom
`workspaces.billing_email` dan `users.is_platform_admin`. Fase 6 dan audit Fase 7 tidak menambahkan
tabel maupun migrasi: dashboard dan laporan membaca agregasi dari tabel yang sudah ada. P1
menambahkan kolom `clients.portal_token`, `invoices.public_token`, `invoices.last_reminder_at`, dan
`invoices.reminder_count` tanpa tabel baru. P2 menambahkan 5 tabel: `products`, `stock_movements`,
`sales`, `sale_items`, dan `sale_sequences`. P3 menambahkan 4 tabel: `expenses`, `sale_returns`,
`sale_return_items`, dan `sale_return_sequences`, serta kolom `sale_items.cost_price`; void
penjualan menambahkan kolom `sales.voided_at`, `sales.voided_by`, dan `sales.void_reason`.

### Tabel bawaan Laravel

| Tabel | Fungsi |
| --- | --- |
| `users` | Akun pengguna, termasuk `current_workspace_id` dan flag `is_platform_admin` |
| `password_reset_tokens` | Token reset kata sandi |
| `sessions` | Sesi web (driver session `database`) |
| `cache` | Cache aplikasi (driver cache `database`) |
| `cache_locks` | Lock atomik untuk cache |
| `jobs` | Antrean job (driver queue `database`) |
| `job_batches` | Metadata batch job |
| `failed_jobs` | Job yang gagal |
| `migrations` | Riwayat migrasi |

### Tabel domain Fase 2

#### `workspaces`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `name` | varchar(120) | nama tampilan workspace |
| `slug` | varchar(140) | unik, dipakai untuk identitas publik |
| `billing_email` | varchar(190), nullable | email penagihan langganan (boleh beda dari email akun) |
| `owner_id` | bigint unsigned | FK `users.id`, `restrictOnDelete` |
| `created_at`, `updated_at` | timestamp | zona `APP_TIMEZONE` |

Slug dibuat dari nama usaha dan diberi sufiks angka bila sudah dipakai.

#### `workspace_user`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `user_id` | bigint unsigned | FK `users.id`, cascade delete |
| `role` | varchar(20) | `owner`, `admin`, atau `member` |
| `created_at`, `updated_at` | timestamp | UTC |

Primary key komposit `(workspace_id, user_id)`. Tidak ada baris ganda untuk pasangan yang sama.
`created_at` dipakai untuk memilih workspace tertua saat resolusi konteks.

#### `users.current_workspace_id`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `current_workspace_id` | bigint unsigned, nullable | FK `workspaces.id`, `nullOnDelete` |

Menyimpan workspace terakhir yang aktif. Nilai ini hanya dipakai jika user masih anggota
workspace tersebut; sesi yang kedaluwarsa tidak dapat memaksa akses.

### Tabel domain Fase 3

#### `clients` (evolusi dari `customers`)

Tabel `customers` dari Fase 2 di-rename menjadi `clients` dan diperluas. Migration renamenya
reversibel: `down()` mengembalikan nama tabel dan menghapus kolom tambahan tanpa kehilangan baris
data (kolom baru di-drop per kolom, bukan per baris; telah diverifikasi pada database lokal).

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `client_type` | varchar(20), default `individual` | `individual` atau `company` (enum `ClientType`) |
| `name` | varchar(120) | wajib; nama kontak atau nama usaha |
| `company_name` | varchar(120), nullable | diisi untuk tipe `company` |
| `email` | varchar(190), nullable | unik per workspace |
| `phone` | varchar(32), nullable | |
| `address` | varchar(255), nullable | |
| `city` | varchar(80), nullable | |
| `country` | varchar(80), nullable | |
| `notes` | text, nullable | catatan bebas tentang klien |
| `portal_token` | varchar(64), nullable, unique | token tautan portal klien; `null` sampai portal diaktifkan |
| `status` | varchar(20), default `active` | `active` atau `archived` (enum `ClientStatus`) |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete Laravel |

Indeks:

- `unique (workspace_id, email)` — email yang sama boleh dipakai di workspace berbeda.
- `unique (portal_token)` — token portal klien tidak boleh berulang dan tidak dapat ditebak.
- `index (workspace_id, name)` — mempercepat daftar klien per workspace.
- `index (workspace_id, status)` — mempercepat tab aktif/arsip.
- `index (workspace_id, client_type)` — mempercepat filter tipe.

Catatan perilaku:

- **Archive** hanya mengubah `status` menjadi `archived`; `deleted_at` tetap `NULL` dan seluruh
  data tetap utuh. **Restore** mengembalikan `status` ke `active`.
- **Delete** melakukan soft delete (`deleted_at` terisi); baris tetap ada di database. Proyek yang
  merujuk klien tidak ikut terhapus; `Project::client()` memakai `withTrashed()` sehingga nama
  klien historis tetap tampil di halaman proyek.
- Unique email per workspace tetap berlaku untuk klien arsip dan soft-deleted karena berada di
  level database; ini keputusan sadar untuk mencegah duplikasi pada riwayat transaksi masa depan.
- **Portal klien** bersifat opt-in. `portal_token` dibuat saat owner/admin mengaktifkan portal,
  dapat dirotasi untuk mencabut tautan lama, dan tidak di-backfill untuk klien lama.

### Tabel domain Fase 4

#### `projects`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `client_id` | bigint unsigned, nullable | FK `clients.id`, `nullOnDelete`; wajib satu workspace dengan proyek (divalidasi di Form Request) |
| `name` | varchar(120) | wajib |
| `description` | text, nullable | |
| `status` | varchar(20), default `planning` | `planning`, `active`, `on_hold`, `completed`, `cancelled` (enum `ProjectStatus`) |
| `start_date` | date, nullable | tidak boleh melewati `deadline` |
| `deadline` | date, nullable | |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete Laravel |

Indeks:

- `index (workspace_id, status)` — mempercepat filter status.
- `index (workspace_id, client_id)` — mempercepat filter klien.

Catatan perilaku:

- **Tidak ada kolom `progress`.** Progres selalu dihitung dari proporsi tugas berstatus `done`
  melalui `Project::progressPercent()`; query hanya melewati scope workspace, scope soft delete
  tetap aktif sehingga tugas yang dihapus tidak lagi dihitung.
- **Delete** melakukan soft delete dan dibatasi peran owner/admin
  (`WorkspaceRole::canDeleteProjects()`). Status `on_hold`/`cancelled` dipakai sebagai
  pengganti arsip.

#### `tasks`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete; mengikuti workspace proyeknya |
| `project_id` | bigint unsigned | FK `projects.id`, cascade delete |
| `title` | varchar(160) | wajib |
| `description` | text, nullable | |
| `status` | varchar(20), default `todo` | `todo`, `in_progress`, `review`, `done` (enum `TaskStatus`) |
| `priority` | varchar(20), default `medium` | `low`, `medium`, `high`, `urgent` (enum `TaskPriority`) |
| `assignee_id` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete`; wajib anggota workspace |
| `due_date` | date, nullable | tidak boleh melewati `projects.deadline` bila keduanya terisi |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete Laravel |

Indeks:

- `index (workspace_id, status)` — mempercepat filter status.
- `index (workspace_id, priority)` — mempercepat filter prioritas.
- `index (workspace_id, assignee_id)` — mempercepat filter penanggung jawab.

Catatan perilaku:

- `workspace_id` tugas selalu mengikuti workspace proyeknya; Form Request tidak menerima nilai
  ini dari input.
- **Delete** melakukan soft delete dan dibolehkan untuk semua anggota workspace.
- Task memakai global scope `WorkspaceScope` fail-closed dan SoftDeletes, pola yang sama dengan
  `Client` dan `Project`.

### Tabel domain Fase 5

#### `invoices`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `client_id` | bigint unsigned, nullable | FK `clients.id`, `nullOnDelete`; klien tetap tersimpan sebagai snapshot |
| `invoice_number` | varchar(30) | format `INV/{YYYYMM}/{urutan}`, unik per workspace |
| `public_token` | varchar(64), nullable, unique | token tautan publik untuk klien; dibuat saat invoice diterbitkan, `null` pada draf |
| `status` | varchar(20), default `draft` | `draft`, `issued`, `partially_paid`, `paid` (enum `InvoiceStatus`) |
| `issue_date` | date, nullable | diisi saat penerbitan |
| `due_date` | date, nullable | tidak boleh mendahului `issue_date` saat terbit |
| `client_name` | varchar(120) | snapshot wajib |
| `client_email` | varchar(190), nullable | snapshot |
| `client_phone` | varchar(32), nullable | snapshot |
| `client_address` | varchar(255), nullable | snapshot |
| `notes` | text, nullable | catatan pembayaran/instruksi |
| `subtotal` | decimal(18,2), default 0 | jumlah `invoice_items.line_total` |
| `tax_rate` | decimal(5,2), default 0 | persen pajak (contoh `11.00`) |
| `tax_amount` | decimal(18,2), default 0 | `Money::percent(subtotal, tax_rate)` |
| `total` | decimal(18,2), default 0 | subtotal + pajak |
| `paid_amount` | decimal(18,2), default 0 | jumlah pembayaran aktif |
| `last_reminder_at` | timestamp, nullable | waktu pengingat jatuh tempo terakhir terkirim |
| `reminder_count` | int unsigned, default 0 | jumlah pengingat yang sudah terkirim |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete (hanya draf) |

Indeks dan constraint:

- `unique (workspace_id, invoice_number)` — nomor tidak boleh berulang dalam satu workspace.
- `unique (public_token)` — token tautan klien tidak boleh berulang dan tidak dapat ditebak.
- `index (workspace_id, status)`, `index (workspace_id, client_id)`,
  `index (workspace_id, due_date)`.

Catatan perilaku:

- Hanya draf yang dapat diubah atau dihapus (`InvoicePolicy` memeriksa `isDraft()`); invoice
  terbit bersifat tetap dan hanya menerima pembayaran.
- `status`, `invoice_number`, `subtotal`, `tax_amount`, `total`, `paid_amount`, dan snapshot
  diisi server; tidak pernah berasal dari input.
- `Invoice::recalculatePaymentState()` menetapkan status dari total pembayaran aktif dan
  melewati scope tenant dengan `withoutGlobalScope(WorkspaceScope::class)` agar soft delete
  tetap berlaku.
- Saldo tersedia lewat `Invoice::balanceDue()` = `total` − `paid_amount`, dihitung dengan
  `Money::sub`.

#### `invoice_items`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `invoice_id` | bigint unsigned | FK `invoices.id`, cascade delete |
| `description` | varchar(190) | wajib |
| `quantity` | decimal(12,3), default 1 | mendukung pecahan (contoh jam kerja) |
| `unit_price` | decimal(18,2), default 0 | harga satuan |
| `line_total` | decimal(18,2), default 0 | `Money::mul(quantity, unit_price)` |
| `sort_order` | unsigned smallint, default 0 | urutan tampil |
| `created_at`, `updated_at` | timestamp | UTC |

Tidak ada `workspace_id`: isolasi mengikuti invoice induk melalui relasi dan route binding.
Item diganti seluruhnya saat draf diperbarui, di dalam transaksi yang sama dengan rekalkulasi
total.

#### `payments`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `invoice_id` | bigint unsigned | FK `invoices.id`, cascade delete |
| `amount` | decimal(18,2) | wajib > 0 dan ≤ sisa tagihan |
| `paid_at` | date | tidak boleh di masa depan |
| `method` | varchar(20), default `bank_transfer` | enum `PaymentMethod` |
| `reference` | varchar(120), nullable | nomor referensi transfer |
| `notes` | text, nullable | |
| `recorded_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete; pembayaran terhapus tidak dihitung |

Indeks: `index (workspace_id, paid_at)` dan `index (invoice_id)`.

#### `invoice_sequences`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `period` | varchar(6) | `YYYYMM` |
| `last_number` | unsigned int, default 0 | nomor terakhir yang dipakai |
| `created_at`, `updated_at` | timestamp | UTC |

`unique (workspace_id, period)`. Baris dibuat dengan `insertOrIgnore` lalu dikunci
`lockForUpdate` di dalam transaksi pembuatan invoice; nomor berikutnya adalah `last_number + 1`
dengan padding 4 digit. Kombinasi ini mencegah kegagalan balapan saat dua invoice dibuat paralel
pada periode yang sama.

#### `audit_logs`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `user_id` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `action` | varchar(60) | mis. `invoice.created`, `invoice.payment_recorded` |
| `subject_type` | varchar(120) | morph class subjek |
| `subject_id` | bigint unsigned | id subjek |
| `properties` | json, nullable | konteks tambahan (total, jumlah item, dll.) |
| `created_at` | timestamp | `useCurrent()`; tidak ada `updated_at` |

Indeks: `index (workspace_id, created_at)`, `index (subject_type, subject_id)`.
Tabel bersifat **append-only**: aplikasi tidak pernah memperbarui atau menghapus barisnya.

### Tabel domain P0 (komersial)

#### `plans`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `code` | varchar(40), unique | `free`, `pro` |
| `name` | varchar(80) | nama tampilan |
| `description` | varchar(255), nullable | ringkasan paket |
| `price_monthly` / `price_yearly` | decimal(12,2) | harga dalam `currency` |
| `currency` | char(3) | default `IDR` |
| `limits` | json | batas `clients`, `projects`, `invoices_per_month`, `members`; `null` = tanpa batas |
| `features` | json, nullable | daftar fitur untuk UI |
| `is_active` | boolean | paket tampil/dapat dipilih |
| `sort_order` | smallint unsigned | urutan tampilan |
| `timestamps` | timestamp | — |

#### `workspace_subscriptions`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned, unique | FK `workspaces.id`, cascade delete |
| `plan_id` | bigint unsigned | FK `plans.id`, restrict delete |
| `status` | varchar(20) | `trialing`, `active`, `past_due`, `canceled`, `expired` |
| `billing_cycle` | varchar(20) | `monthly`, `yearly` |
| `trial_ends_at` | timestamp, nullable | akhir masa coba |
| `current_period_start` / `current_period_end` | timestamp, nullable | periode berbayar; `null` = tanpa batas |
| `canceled_at` | timestamp, nullable | waktu pembatalan |
| `timestamps` | timestamp | — |

Indeks: `(status, current_period_end)` untuk pencarian langganan kedaluwarsa. Satu workspace hanya
memiliki satu langganan; paket efektif jatuh kembali ke paket Gratis bila langganan tidak lagi
memberi akses.

#### `platform_invoices`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `subscription_id` | bigint unsigned, nullable | FK `workspace_subscriptions.id`, `nullOnDelete` |
| `number` | varchar(30), unique | format `PLT/{YYYYMM}/{seq}` |
| `status` | varchar(20) | `draft`, `issued`, `paid`, `void` |
| `issue_date` / `due_date` | date | tanggal terbit dan jatuh tempo |
| `period_start` / `period_end` | date, nullable | periode langganan yang ditagih |
| `amount` | decimal(12,2) | nominal tagihan |
| `currency` | char(3) | default `IDR` |
| `notes` | text, nullable | catatan admin |
| `paid_at` | timestamp, nullable | waktu lunas |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `timestamps` | timestamp | — |

Indeks: `(workspace_id, status)`, `(status, due_date)`. Menandai lunas memperpanjang
`current_period_end` langganan bila `period_end` diisi.

#### `platform_invoice_sequences`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `period` | varchar(6), unique | `YYYYMM` |
| `last_number` | int unsigned | counter terakhir |
| `timestamps` | timestamp | — |

Counter platform global (bukan per workspace), dikunci `lockForUpdate` di dalam transaksi.

#### `subscription_requests`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `user_id` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `requested_plan_id` | bigint unsigned | FK `plans.id`, restrict delete |
| `billing_cycle` | varchar(20) | `monthly`, `yearly` |
| `note` | text, nullable | catatan pemohon |
| `status` | varchar(20) | `pending`, `approved`, `rejected` |
| `reviewed_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `reviewed_at` | timestamp, nullable | waktu tinjauan |
| `review_note` | text, nullable | catatan admin |
| `timestamps` | timestamp | — |

Indeks: `(workspace_id, status)`, `(status, created_at)`. Hanya satu permintaan `pending` yang
diizinkan per workspace.

#### `workspace_invitations`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `email` | varchar(190) | email yang diundang (huruf kecil) |
| `role` | varchar(20) | `admin`, `member` |
| `token` | varchar(64), unique | token tautan undangan |
| `invited_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `expires_at` | timestamp | kedaluwarsa 7 hari |
| `accepted_at` / `accepted_by` | timestamp / bigint, nullable | jejak penerimaan |
| `revoked_at` | timestamp, nullable | pembatalan |
| `timestamps` | timestamp | — |

Indeks: `(workspace_id, email)`, `(workspace_id, accepted_at)`. Undangan `pending` dihitung sebagai
kursi terpakai bersama anggota aktif.

### Tabel domain P2 (produk, stok & penjualan)

#### `products`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `name` | varchar(120) | nama produk atau jasa |
| `sku` | varchar(64), nullable | opsional, unik per workspace |
| `description` | text, nullable | spesifikasi/cakupan |
| `type` | varchar(20), default `product` | `product` atau `service` (enum `ProductType`) |
| `unit` | varchar(20), default `pcs` | satuan tampil |
| `price` | decimal(15,2), default 0 | harga jual |
| `cost_price` | decimal(15,2), nullable | harga modal opsional |
| `track_stock` | boolean, default true | hanya berlaku untuk produk, bukan jasa |
| `stock_quantity` | decimal(15,3), default 0 | saldo stok berjalan; hanya diubah lewat action stok |
| `is_active` | boolean, default true | item nonaktif tidak dipakai untuk transaksi baru |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete, hanya saat stok 0 |

Indeks dan constraint:

- `unique (workspace_id, sku)` — SKU tidak boleh berulang dalam satu workspace; `NULL` boleh banyak.
- `index (workspace_id, type, is_active)` dan `index (workspace_id, name)`.

Catatan perilaku:

- Produk baru selalu dibuat dengan `stock_quantity = 0`; stok awal dicatat lewat pergerakan
  "Stok masuk".
- `Product::tracksStock()` mengembalikan `false` untuk jasa meskipun flag `track_stock` benar.
- Produk berstok tidak dapat dihapus atau diubah menjadi jasa sebelum stoknya 0; gunakan
  `is_active = false` untuk menyimpan riwayat.

#### `stock_movements`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `product_id` | bigint unsigned | FK `products.id`, cascade delete |
| `type` | varchar(20) | `in`, `out`, atau `adjustment` (enum `StockMovementType`) |
| `quantity` | decimal(15,3) | bertanda: positif menambah, negatif mengurangi |
| `stock_before` | decimal(15,3) | saldo sebelum pergerakan |
| `stock_after` | decimal(15,3) | saldo sesudah pergerakan |
| `note` | text, nullable | alasan/keterangan |
| `reference_type`, `reference_id` | varchar(255) + bigint unsigned, nullable | referensi polimorfik opsional (mis. penjualan) |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks dan constraint:

- `index (workspace_id, product_id, created_at)` untuk riwayat per produk.

Catatan perilaku:

- Tabel ini append-only; aplikasi tidak pernah meng-update atau menghapus barisnya.
- `RecordStockMovementAction` mengunci baris produk, menghitung delta dengan `Money` skala 3,
  menolak kuantitas nol, jasa, dan hasil negatif, lalu menyimpan `stock_quantity` serta baris ledger
  dalam satu transaksi.
- `stock_before`/`stock_after` menjadi bukti audit saldo pada saat pergerakan.

#### `sales`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `client_id` | bigint unsigned, nullable | FK `clients.id`, `nullOnDelete`; wajib untuk membuat invoice |
| `invoice_id` | bigint unsigned, nullable | FK `invoices.id`, `nullOnDelete`; satu invoice per penjualan |
| `sale_number` | varchar(30) | `SAL/{YYYYMM}/{seq}`, unik per workspace |
| `sale_date` | date | tidak boleh melewati hari ini |
| `notes` | text, nullable | catatan internal |
| `subtotal` | decimal(18,2), default 0 | jumlah total baris |
| `tax_rate` | decimal(5,2), default 0 | persen 0–100 |
| `tax_amount` | decimal(18,2), default 0 | hasil `Money::percent` |
| `total` | decimal(18,2), default 0 | subtotal + pajak |
| `voided_at` | timestamp, nullable | waktu pembatalan (void) penjualan tanpa invoice/retur |
| `voided_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete`; aktor void |
| `void_reason` | varchar(190), nullable | alasan void |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks dan constraint:

- `unique (workspace_id, sale_number)` — nomor unik per workspace.
- `index (workspace_id, sale_date)`, `index (workspace_id, client_id)`, dan
  `index (workspace_id, invoice_id)`.
- `index (workspace_id, voided_at)` — memisahkan dokumen aktif dari riwayat void.

Catatan perilaku:

- Penjualan append-only: tidak ada edit atau hapus. Satu-satunya mutasi adalah void untuk penjualan
  tanpa invoice dan tanpa retur; nomor, item, dan total tidak berubah, sedangkan stok terlacak
  dikembalikan lewat `stock_movements` tipe `in`.

#### `sale_items`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `sale_id` | bigint unsigned | FK `sales.id`, cascade delete |
| `product_id` | bigint unsigned, nullable | FK `products.id`, `nullOnDelete`; snapshot tetap utuh bila produk hilang |
| `description` | varchar(190) | nama produk/jasa saat penjualan |
| `unit` | varchar(20) | satuan saat penjualan |
| `quantity` | decimal(12,3), default 1 | 1–3 desimal, harus > 0 |
| `unit_price` | decimal(18,2), default 0 | harga katalog saat penjualan |
| `cost_price` | decimal(18,2), nullable | snapshot harga modal katalog saat penjualan (P3) |
| `line_total` | decimal(18,2), default 0 | `quantity × unit_price` via `Money` |
| `sort_order` | smallint unsigned, default 0 | urutan baris |
| `created_at`, `updated_at` | timestamp | UTC |

Catatan perilaku:

- Deskripsi, satuan, harga, dan harga modal dibekukan saat penjualan dicatat; perubahan katalog
  tidak menulis ulang riwayat. `cost_price` nullable untuk produk tanpa modal dan baris lama.

#### `sale_sequences`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `period` | varchar(6) | `YYYYMM` |
| `last_number` | int unsigned, default 0 | nomor terakhir pada periode |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks dan constraint:

- `unique (workspace_id, period)` — satu counter per workspace/periode; dikunci `lockForUpdate`
  saat membuat nomor penjualan.

### Tabel domain P3 (pengeluaran & retur)

#### `expenses`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `category` | varchar(30) | enum string `ExpenseCategory` |
| `description` | varchar(190) | deskripsi pengeluaran |
| `amount` | decimal(18,2) | jumlah positif |
| `expense_date` | date | tanggal transaksi, tidak melewati hari ini |
| `notes` | text, nullable | catatan tambahan |
| `created_by` | bigint unsigned, nullable | FK `users.id`, null on delete |
| `created_at`, `updated_at` | timestamp | UTC |
| `deleted_at` | timestamp, nullable | soft delete |

Indeks dan constraint:

- `(workspace_id, expense_date)` — daftar dan filter periode.
- `(workspace_id, category)` — ringkasan dan filter kategori.

#### `sale_returns`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `sale_id` | bigint unsigned | FK `sales.id`, cascade delete |
| `return_number` | varchar(30) | nomor `RET/YYYYMM/seq`, unik per workspace |
| `return_date` | date | tanggal retur, tidak melewati hari ini |
| `reason` | varchar(190), nullable | alasan retur |
| `notes` | text, nullable | catatan internal |
| `subtotal` | decimal(18,2), default 0 | jumlah nilai baris retur |
| `total` | decimal(18,2), default 0 | total nilai retur (tanpa pajak) |
| `created_by` | bigint unsigned, nullable | FK `users.id`, null on delete |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks dan constraint:

- `unique (workspace_id, return_number)` — nomor retur unik per workspace.
- `(workspace_id, return_date)` — daftar dan filter periode.
- `(sale_id)` — memuat seluruh retur milik satu penjualan.

#### `sale_return_items`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `sale_return_id` | bigint unsigned | FK `sale_returns.id`, cascade delete |
| `sale_item_id` | bigint unsigned, nullable | FK `sale_items.id`, `nullOnDelete`; snapshot tetap utuh |
| `product_id` | bigint unsigned, nullable | FK `products.id`, `nullOnDelete` |
| `description` | varchar(190) | deskripsi saat penjualan |
| `unit` | varchar(20) | satuan saat penjualan |
| `quantity` | decimal(12,3), default 0 | jumlah yang diretur |
| `unit_price` | decimal(18,2), default 0 | harga satuan dari penjualan asal |
| `cost_price` | decimal(18,2), nullable | snapshot modal dari penjualan asal |
| `line_total` | decimal(18,2), default 0 | `quantity × unit_price` via `Money` |
| `sort_order` | smallint unsigned, default 0 | urutan baris |
| `created_at`, `updated_at` | timestamp | UTC |

#### `sale_return_sequences`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `period` | varchar(6) | `YYYYMM` |
| `last_number` | int unsigned, default 0 | nomor terakhir pada periode |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks dan constraint:

- `unique (workspace_id, period)` — satu counter per workspace/periode; dikunci `lockForUpdate`
  saat membuat nomor retur.

### Ringkasan migrasi

| Migrasi | Isi |
| --- | --- |
| `0001_01_01_000000_create_users_table` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table` | `cache`, `cache_locks` |
| `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` |
| `2026_11_16_011455_create_workspaces_table` | `workspaces` |
| `2026_11_16_011456_create_workspace_user_table` | pivot `workspace_user` |
| `2026_11_16_011457_add_current_workspace_id_to_users_table` | kolom workspace aktif |
| `2026_11_16_011458_create_customers_table` | `customers` |
| `2026_11_17_000001_rename_customers_to_clients` | rename `customers` → `clients`, kolom klien baru, `softDeletes`, indeks komposit |
| `2026_11_17_100001_create_projects_table` | `projects` + FK klien/pengguna, indeks `(workspace_id,status)` dan `(workspace_id,client_id)` |
| `2026_11_17_100002_create_tasks_table` | `tasks` + FK proyek/penanggung jawab, indeks `(workspace_id,status)`, `(workspace_id,priority)`, `(workspace_id,assignee_id)` |
| `2026_11_18_100001_create_invoices_table` | `invoices` + FK klien, snapshot billing, kolom uang desimal, unique `(workspace_id, invoice_number)` |
| `2026_11_18_100002_create_invoice_items_table` | `invoice_items` + FK invoice cascade, kuantitas dan harga desimal |
| `2026_11_18_100003_create_payments_table` | `payments` + FK invoice/workspace, `softDeletes`, indeks `(workspace_id, paid_at)` |
| `2026_11_18_100004_create_invoice_sequences_table` | `invoice_sequences` + unique `(workspace_id, period)` |
| `2026_11_18_100005_create_audit_logs_table` | `audit_logs` append-only + indeks workspace/waktu dan subjek |
| `2026_12_01_000001_create_commercial_billing_tables` | `plans`, `workspace_subscriptions`, `platform_invoices`, `platform_invoice_sequences`, `subscription_requests`, `users.is_platform_admin`; seed paket + backfill langganan |
| `2026_12_01_000002_create_workspace_invitations_table` | `workspaces.billing_email` + `workspace_invitations` |
| `2026_12_01_182630_add_public_token_to_invoices_table` | `invoices.public_token` unik untuk tautan klien; backfill invoice non-draf |
| `2026_12_01_184527_add_reminder_fields_to_invoices_table` | `invoices.last_reminder_at` + `reminder_count` untuk pengingat jatuh tempo |
| `2026_12_02_092328_add_portal_token_to_clients_table` | `clients.portal_token` unik untuk portal riwayat invoice klien |
| `2026_12_03_074726_create_products_table` | `products` + unique `(workspace_id, sku)`, indeks tipe/status dan nama |
| `2026_12_03_074727_create_stock_movements_table` | `stock_movements` append-only + FK produk, snapshot stok, referensi polimorfik |
| `2026_12_03_080832_create_sale_sequences_table` | `sale_sequences` + unique `(workspace_id, period)` |
| `2026_12_03_080833_create_sales_table` | `sales` + FK klien/invoice, nomor `SAL`, total desimal, unique `(workspace_id, sale_number)` |
| `2026_12_03_080834_create_sale_items_table` | `sale_items` + FK penjualan/produk, snapshot deskripsi/satuan/harga |
| `2026_12_03_102403_create_expenses_table` | `expenses` + FK workspace/pembuat, soft delete, indeks tanggal dan kategori |
| `2026_12_04_084859_add_cost_price_to_sale_items_table` | `sale_items.cost_price` nullable untuk snapshot modal historis |
| `2026_12_04_090630_create_sale_return_sequences_table` | `sale_return_sequences` + unique `(workspace_id, period)` |
| `2026_12_04_090631_create_sale_returns_table` | `sale_returns` + FK workspace/penjualan, nomor `RET/YYYYMM/seq`, nilai retur |
| `2026_12_04_090632_create_sale_return_items_table` | `sale_return_items` + snapshot item penjualan, kuantitas/harga/modal |
| `2026_12_06_100800_add_two_factor_columns_to_users_table` | `users.two_factor_secret`, `two_factor_recovery_codes`, dan `two_factor_confirmed_at` terenkripsi untuk TOTP |
| `2026_12_07_085327_add_void_columns_to_sales_table` | `sales.voided_at`, `voided_by`, dan `void_reason`, plus indeks `(workspace_id, voided_at)` |

## 3. Konvensi skema

Konvensi ini mengikat penambahan tabel berikutnya.

### Identitas dan tenant

- Primary key memakai `id` bigint auto-increment, konsisten dengan tabel `users` bawaan.
- Setiap tabel domain wajib memiliki `workspace_id` (`foreignId()->constrained()->cascadeOnDelete()`).
- Tabel pivot keanggotaan memakai `workspace_user` dengan kolom `role` dan `timestamps()`,
  serta primary key komposit `(workspace_id, user_id)`.
- Semua foreign key diberi nama default Laravel dan diindeks otomatis.
- Tabel domain wajib memiliki global scope `WorkspaceScope` dan policy; lihat
  [ARCHITECTURE.md](ARCHITECTURE.md) bagian 7.

### Waktu dan uang

- Semua timestamp disimpan sebagai waktu lokal aplikasi (`APP_TIMEZONE`, default `Asia/Jakarta`)
  tanpa konversi zona oleh database. Jika deployment memakai zona lain, set `APP_TIMEZONE` sejak
  awal dan jangan mencampur data dari beberapa zona.
- Gunakan `timestamps()` dan `softDeletes()` bila data perlu dipertahankan setelah dihapus.
- Nominal uang disimpan sebagai **`DECIMAL(18,2)`**, bukan float dan bukan integer rupiah.
  Seluruh aritmetika melewati `App\Support\Money` (bcmath) dengan pembulatan half-up hanya pada
  skala akhir. Kuantitas memakai `DECIMAL(12,3)`.
- Cast decimal Eloquent mengembalikan string; jangan memakai operator aritmetika PHP biasa pada
  nilai tersebut.
- Tarif pajak disimpan sebagai `DECIMAL(5,2)` dalam persen (contoh `11.00`), bukan basis poin.
  Diskon belum didukung; jika ditambahkan, gunakan kolom `DECIMAL(18,2)` eksplisit dan hitung
  lewat `Money`.

### Indeks

- Query utama selalu menyertakan `workspace_id`; buat indeks komposit yang dimulai dengan
  `workspace_id`, misalnya `(workspace_id, created_at)` untuk daftar transaksi.
- Kode unik per tenant memakai unique komposit, misalnya `(workspace_id, sku)`.
- Kolom status memakai indeks komposit `(workspace_id, status)` seperti pada tabel `clients`.
- Hindari indeks tunggal pada kolom yang selalu difilter bersama `workspace_id`.

### Integritas

- Gunakan `foreignId()->constrained()` untuk relasi wajib.
- Gunakan enum string atau tabel referensi; jangan menyimpan angka ajaib.
- Nomor dokumen (invoice, transaksi) harus unik per workspace dan dibuat dalam transaksi
  database untuk menghindari duplikasi.
- Operasi yang mengubah saldo/stok wajib memakai `DB::transaction()` dan lock baris.

## 4. Rencana tabel fase berikutnya (belum dibuat)

| Tabel | Ringkasan |
| --- | --- |
| `payment_gateway_events` | (Usulan) event webhook pembayaran otomatis |

Tabel-tabel tersebut adalah rencana, bukan skema aktif. `products`, `stock_movements`, `sales`,
`sale_items`, dan `sale_sequences` sudah dibuat pada P2; `expenses`, `sale_returns`,
`sale_return_items`, dan `sale_return_sequences` sudah dibuat pada P3; dan
`workspace_invitations` sudah dibuat pada P0.

## 5. Migrasi

Membuat migrasi:

```bat
D:\tools\php84\php.exe artisan make:migration create_workspaces_table --create=workspaces
```

Menjalankan dan memeriksa:

```bat
D:\tools\php84\php.exe artisan migrate
D:\tools\php84\php.exe artisan migrate:status
D:\tools\php84\php.exe artisan db:show
```

Aturan:

- Satu migrasi untuk satu perubahan logis; jangan mengedit migrasi yang sudah dijalankan.
- Selalu sediakan `down()` yang benar untuk pengembangan.
- Uji migrasi pada database kosong, bukan hanya `migrate` di atas skema lama.
- Jangan memakai `migrate:fresh` pada database berisi data tanpa persetujuan.

## 6. Database pengujian

`phpunit.xml` mengoverride koneksi:

```xml
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_DATABASE" value="usahaflow_test"/>
```

Test memakai `RefreshDatabase`, sehingga migrasi dijalankan sekali lalu setiap test dibungkus
transaksi. Kredensial user diambil dari `.env`; user `usahaflow` harus memiliki grant pada
`usahaflow_test`. Jangan mengarahkan `DB_DATABASE` test ke database pengembangan.

Jika database test belum ada, buat sekali sebagai root MySQL (bukan operasi destruktif):

```sql
CREATE DATABASE IF NOT EXISTS usahaflow_test
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON usahaflow_test.* TO 'usahaflow'@'localhost';
FLUSH PRIVILEGES;
```

Test isolasi memakai data dari dua workspace berbeda dan memeriksa bahwa record workspace asing
tidak dapat dibaca, diubah, atau dihapus. Jangan melemahkan scope hanya agar test mudah ditulis.

## 7. Bootstrap database lokal

Di mesin pengembangan ini, database dan user dibuat dengan skrip lokal `D:\tools\init-db.php`
(tidak termasuk repo). Untuk mesin baru, jalankan SQL berikut sebagai root MySQL dan ganti
`<password-kuat>`:

```sql
CREATE DATABASE IF NOT EXISTS usahaflow
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS usahaflow_test
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'usahaflow'@'localhost' IDENTIFIED BY '<password-kuat>';
CREATE USER IF NOT EXISTS 'usahaflow'@'127.0.0.1' IDENTIFIED BY '<password-kuat>';
GRANT ALL PRIVILEGES ON usahaflow.* TO 'usahaflow'@'localhost';
GRANT ALL PRIVILEGES ON usahaflow_test.* TO 'usahaflow'@'localhost';
GRANT ALL PRIVILEGES ON usahaflow.* TO 'usahaflow'@'127.0.0.1';
GRANT ALL PRIVILEGES ON usahaflow_test.* TO 'usahaflow'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Simpan kata sandi hanya di `.env`; `.env` sudah diabaikan Git.

## 8. Backup dan restore

Gunakan skrip PowerShell yang membaca kredensial dari `.env` dan membuat file opsi sementara
(sehingga kata sandi tidak muncul di riwayat perintah):

```powershell
powershell -ExecutionPolicy Bypass -File scripts/backup-database.ps1
powershell -ExecutionPolicy Bypass -File scripts/restore-database.ps1 -File usahaflow-backup.sql
```

Restore **menimpa** database aktif; minta konfirmasi dan backup terlebih dahulu. Untuk produksi,
gunakan backup terjadwal, simpan di luar server, dan uji proses restore, bukan hanya keberhasilan
dump. Lihat [DEPLOYMENT.md](DEPLOYMENT.md) untuk checklist go-live.
