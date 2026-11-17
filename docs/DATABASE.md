# Database

UsahaFlow memakai satu instance MySQL 8.4 dengan dua database: `usahaflow` untuk pengembangan dan
`usahaflow_test` untuk pengujian otomatis.

## 1. Konfigurasi lokal

| Item | Nilai |
| --- | --- |
| Host / port | `127.0.0.1:3306` |
| Driver | `mysql` |
| Charset | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |
| Zona waktu | UTC (`+00:00`) |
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

Fase 2 memiliki **12 tabel dan 7 migrasi**: 9 tabel bawaan Laravel dan 3 tabel domain baru,
ditambah satu kolom pada `users`.

### Tabel bawaan Laravel

| Tabel | Fungsi |
| --- | --- |
| `users` | Akun pengguna, termasuk `current_workspace_id` |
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
| `owner_id` | bigint unsigned | FK `users.id`, `restrictOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |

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

#### `customers`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint unsigned, PK | auto-increment |
| `workspace_id` | bigint unsigned | FK `workspaces.id`, cascade delete |
| `name` | varchar(120) | wajib |
| `email` | varchar(190), nullable | unik per workspace |
| `phone` | varchar(32), nullable | |
| `notes` | text, nullable | |
| `created_by` | bigint unsigned, nullable | FK `users.id`, `nullOnDelete` |
| `created_at`, `updated_at` | timestamp | UTC |

Indeks:

- `unique (workspace_id, email)` — email yang sama boleh dipakai di workspace berbeda.
- `index (workspace_id, name)` — mempercepat daftar pelanggan per workspace.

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

- Semua timestamp disimpan UTC; konversi zona waktu dilakukan di lapisan tampilan.
- Gunakan `timestamps()` dan `softDeletes()` bila data perlu dipertahankan setelah dihapus.
- Nominal uang disimpan sebagai **integer rupiah** (`bigInteger`), bukan float. Jika mata uang
  lain ditambahkan, simpan kode mata uang dan minor unit secara eksplisit.
- Persentase/diskon disimpan sebagai integer basis poin (contoh 12,5% = 1250) atau `decimal`
  dengan presisi tetap; jangan memakai float.

### Indeks

- Query utama selalu menyertakan `workspace_id`; buat indeks komposit yang dimulai dengan
  `workspace_id`, misalnya `(workspace_id, created_at)` untuk daftar transaksi.
- Kode unik per tenant memakai unique komposit, misalnya `(workspace_id, sku)`.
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
| `workspace_invitations` | Undangan email dengan token kedaluwarsa |
| `products` | Produk/jasa, SKU, harga, stok |
| `sales` / `sale_items` | Transaksi penjualan dan barisnya |
| `expenses` | Pengeluaran dan kategori |
| `stock_movements` | Mutasi stok masuk/keluar |
| `audit_logs` | Jejak aksi sensitif |

Tabel-tabel tersebut adalah rencana, bukan skema aktif. Jangan menganggapnya tersedia.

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
transaksi. Kredensial user diambil dari `.env`; user `usahaflow` memiliki grant pada
`usahaflow_test`. Jangan mengarahkan `DB_DATABASE` test ke database pengembangan.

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

CREATE USER IF NOT EXISTS 'usahaflow'@'127.0.0.1' IDENTIFIED BY '<password-kuat>';
GRANT ALL PRIVILEGES ON usahaflow.* TO 'usahaflow'@'127.0.0.1';
GRANT ALL PRIVILEGES ON usahaflow_test.* TO 'usahaflow'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Simpan kata sandi hanya di `.env`; `.env` sudah diabaikan Git.

## 8. Backup dan restore

Backup pengembangan:

```bat
D:\tools\mysql84\bin\mysqldump.exe -u usahaflow -p --single-transaction usahaflow > usahaflow-backup.sql
```

Restore (hati-hati, menimpa data):

```bat
D:\tools\mysql84\bin\mysql.exe -u usahaflow -p usahaflow < usahaflow-backup.sql
```

Lakukan backup sebelum migrasi besar atau perubahan skema manual. Untuk produksi, gunakan backup
terjadwal dan uji proses restore, bukan hanya keberhasilan dump.
