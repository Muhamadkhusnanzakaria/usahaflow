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

## 2. Tabel Fase 1

Belum ada tabel domain bisnis. Sembilan tabel berikut berasal dari migrasi bawaan Laravel:

| Tabel | Fungsi |
| --- | --- |
| `users` | Akun pengguna (belum dipakai karena autentikasi Fase 2) |
| `password_reset_tokens` | Token reset kata sandi |
| `sessions` | Sesi web (driver session `database`) |
| `cache` | Cache aplikasi (driver cache `database`) |
| `cache_locks` | Lock atomik untuk cache |
| `jobs` | Antrean job (driver queue `database`) |
| `job_batches` | Metadata batch job |
| `failed_jobs` | Job yang gagal |
| `migrations` | Riwayat migrasi |

Total: 9 tabel, 3 migrasi. Diverifikasi dengan `php artisan db:show` dan `php artisan migrate`.

## 3. Konvensi skema untuk fase berikutnya

Konvensi ini mengikat penambahan tabel mulai Fase 2.

### Identitas dan tenant

- Primary key memakai `id` bigint auto-increment, konsisten dengan tabel `users` bawaan.
- Setiap tabel domain wajib memiliki `workspace_id` (`foreignId()->constrained()->cascadeOnDelete()`).
- Tabel pivot keanggotaan: `workspace_user` dengan kolom `role`, `joined_at`, dan unique
  `(workspace_id, user_id)`.
- Semua foreign key diberi nama default Laravel dan diindeks otomatis.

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

## 4. Rencana tabel Fase 2 (belum dibuat)

| Tabel | Ringkasan |
| --- | --- |
| `workspaces` | Nama, slug unik, pemilik, pengaturan |
| `workspace_user` | Keanggotaan dan peran |
| `workspace_invitations` | Undangan email dengan token kedaluwarsa |
| `customers` | Data pelanggan per workspace |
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
