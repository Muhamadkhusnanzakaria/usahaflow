# Deployment Produksi

Dokumen ini menjelaskan cara menyiapkan UsahaFlow di server produksi. Isinya adalah
**prosedur yang sudah disiapkan**, bukan bukti bahwa aplikasi sudah diuji di server nyata.

> **Status P4:** audit MVP, hardening produksi, P1 (tautan publik, pengingat, portal, ekspor/
> impor, monitoring), P2 (produk, stok, dan penjualan), P3 (pengeluaran, laporan laba berbasis
> kas yang sadar retur, retur penjualan parsial, ekspor laporan CSV/PDF, dan void penjualan tanpa
> invoice), serta P4
> (autentikasi dua faktor TOTP) sudah ada. Fitur P2 memverifikasi pengurangan
> stok otomatis dari penjualan dan konversi penjualan ke invoice draf; P3 menambahkan pencatatan
> pengeluaran dengan audit dan soft delete, laporan laba dari invoice lunas/pengeluaran/snapshot
> modal yang dikurangi retur pada invoice lunas, retur parsial yang mengembalikan stok tanpa
> mengubah penjualan asal, serta void penjualan tanpa invoice/retur yang mengembalikan stok lewat
> ledger. P4 menambahkan 2FA TOTP dengan kode pemulihan sekali pakai dan audit
> keamanan akun. Aplikasi
> **belum boleh disebut production ready** sebelum seluruh item di bagian
> [Checklist go-live](#checklist-go-live) terpenuhi dan diverifikasi di lingkungan staging/produksi.

## 1. Kebutuhan server

| Komponen | Kebutuhan minimum |
| --- | --- |
| PHP | 8.4 dengan ekstensi `bcmath`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml`, `gd` |
| Database | MySQL 8.4 (atau kompatibel) |
| Composer | 2.8+ |
| Node/npm | Hanya untuk build aset (Vite 8) |
| Web server | Nginx atau Apache dengan HTTPS |
| Proses latar | Queue worker + scheduler Laravel |

Ekstensi `bcmath` wajib karena seluruh perhitungan uang memakai `App\Support\Money`.

## 2. Persiapan kode dan dependensi

```bash
git clone <repository> /var/www/usahaflow
cd /var/www/usahaflow

composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
```

Salin konfigurasi produksi lalu isi nilai rahasia:

```bash
cp .env.production.example .env
php artisan key:generate --force
```

Jangan commit `.env`, `.env.production`, atau kredensial apa pun. File tersebut sudah
diabaikan `.gitignore`.

## 3. Konfigurasi `.env` produksi

Nilai penting yang wajib diperiksa:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_TIMEZONE=Asia/Jakarta
APP_FORCE_HTTPS=true
TRUSTED_PROXIES=*

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.provider.example
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@domain-anda.example
MAIL_FROM_NAME="UsahaFlow"

BILLING_CURRENCY=IDR
BILLING_PRO_PRICE_MONTHLY=99000
BILLING_PRO_PRICE_YEARLY=990000
BILLING_TRIAL_DAYS=0

INVOICE_REMINDERS_ENABLED=true
INVOICE_REMINDER_DAYS_BEFORE=3
INVOICE_REMINDER_OVERDUE_INTERVAL_DAYS=7

MONITORING_HEARTBEAT_MAX_AGE_MINUTES=90
MONITORING_QUEUE_BACKLOG_THRESHOLD=1000
```

- `MAIL_*` wajib diisi dengan penyedia SMTP nyata. Tanpa itu undangan anggota dan email verifikasi
  hanya masuk log dan tidak sampai ke pengguna.
- `BILLING_TRIAL_DAYS` default `0`. Isi hanya setelah durasi masa coba Pro disetujui; nilai positif
  membuat workspace baru mulai pada masa coba Pro.
- Harga Pro dapat diubah lewat `BILLING_PRO_PRICE_MONTHLY`/`BILLING_PRO_PRICE_YEARLY`, lalu
  sinkronkan dengan `php artisan db:seed --class=PlanSeeder --force`.
- `INVOICE_REMINDER_DAYS_BEFORE` mengatur jarak pengingat sebelum jatuh tempo, sedangkan
  `INVOICE_REMINDER_OVERDUE_INTERVAL_DAYS` mengatur interval pengingat saat lewat tempo. Set
  `INVOICE_REMINDERS_ENABLED=false` untuk mematikan pengingat tanpa mengubah kode.
- `MONITORING_HEARTBEAT_MAX_AGE_MINUTES` adalah batas umur heartbeat scheduler; naikkan bila
  interval scheduler lebih longgar dari lima menit. `MONITORING_QUEUE_BACKLOG_THRESHOLD` adalah
  jumlah job `database` yang dianggap backlog berlebih.

- `APP_DEBUG=false` mencegah stack trace dan query bocor ke pengguna.
- `APP_FORCE_HTTPS=true` memaksa URL dan redirect memakai HTTPS. Hanya aktifkan bila TLS
  benar-benar tersedia, jika tidak pengguna akan terjebak pada redirect.
- `TRUSTED_PROXIES` diisi `*` bila alamat proxy tidak diketahui (misalnya Laravel Cloud),
  atau daftar IP proxy dipisahkan koma. Tanpa ini, `X-Forwarded-Proto` diabaikan dan
  aplikasi mengira koneksi masih HTTP.
- Timezone `Asia/Jakarta` mencegah tanggal jatuh tempo, pembayaran, dan laporan bergeser
  satu hari. Ubah bila bisnis beroperasi di zona waktu lain.

## 4. Database

```bash
php artisan migrate --force
```

- Tidak ada migrasi baru pada Fase 7; P0 menambahkan 2 migrasi, P1 tiga migrasi, P2 lima migrasi,
  P3 lima migrasi, P4 satu migrasi, dan void penjualan satu migrasi, sehingga total 32 migrasi dan
  34 tabel.
- Migrasi P0 membuat tabel billing/invitations, men-seed paket Gratis/Pro, dan mem-backfill
  langganan untuk workspace lama. Periksa jumlah langganan setelah migrasi.
- Jangan memakai `migrate:fresh` di produksi.
- Buat user MySQL khusus aplikasi dengan hak minimum pada database `usahaflow` (bukan
  `root`).
- Pastikan `DB_PASSWORD` kuat dan hanya dapat dibaca proses aplikasi.

Setelah migrasi, jadikan akun operasional sebagai platform admin:

```bash
php artisan platform:make-admin admin@domain-anda.example
```

Cabut akses dengan opsi `--revoke`.

## 5. Izin direktori

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache
```

`storage/backups` dipakai skrip backup dan harus dapat ditulis oleh user yang menjalankan
skrip.

## 6. Optimasi Laravel

```bash
php artisan optimize
```

Perintah ini menjalankan cache konfigurasi, route, event, dan view. Setelah mengubah `.env`
atau konfigurasi, jalankan ulang `php artisan optimize` (atau `php artisan optimize:clear`
saat debugging).

## 7. HTTPS dan reverse proxy

Opsi yang didukung:

1. **TLS langsung di web server** (Nginx/Apache) dengan sertifikat dari Let's Encrypt.
2. **TLS diterminasi load balancer** (Laravel Cloud, Cloudflare, ALB). Aktifkan
   `APP_FORCE_HTTPS=true` dan isi `TRUSTED_PROXIES`.

Contoh inti Nginx:

```nginx
server {
    listen 80;
    server_name domain-anda.example;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name domain-anda.example;
    root /var/www/usahaflow/public;

    ssl_certificate     /etc/letsencrypt/live/domain-anda.example/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/domain-anda.example/privkey.pem;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Middleware `App\Http\Middleware\SecurityHeaders` menambahkan header berikut pada setiap
respons web:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy` membatasi kamera, mikrofon, dan geolokasi
- `Content-Security-Policy` baseline (inline script/style dan `unsafe-eval` masih diizinkan karena
  tema dan Alpine.js)
- `Strict-Transport-Security` hanya dikirim pada HTTPS di lingkungan produksi

Verifikasi setelah deploy:

```bash
curl -I https://domain-anda.example/login
```

## 8. Queue worker dan scheduler

Antrean memakai driver `database`. Jalankan worker di bawah process manager (systemd,
Supervisor, atau fitur worker platform):

```ini
[program:usahaflow-worker]
command=php /var/www/usahaflow/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/usahaflow
autostart=true
autorestart=true
user=www-data
numprocs=2
stdout_logfile=/var/www/usahaflow/storage/logs/worker.log
```

Scheduler di crontab:

```cron
* * * * * cd /var/www/usahaflow && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan `subscriptions:sync` setiap hari pukul 00:30 untuk mengakhiri masa coba dan
periode berbayar yang sudah lewat, lalu `invoices:send-reminders` pukul 08:00 untuk mengirim
pengingat jatuh tempo. Undangan dan email invoice dikirim sinkron (`Mail::to()->send()`), jadi
worker antrean belum wajib untuk email, tetapi tetap diperlukan untuk job lain di masa depan.

Verifikasi scheduler:

```bash
php artisan schedule:list
php artisan app:heartbeat
php artisan app:health-check
php artisan subscriptions:sync
php artisan invoices:send-reminders --dry-run
```

## 9. Logging dan monitoring

- Log aplikasi: `storage/logs/laravel-YYYY-MM-DD.log` (kanal `daily`, retensi
  `LOG_DAILY_DAYS`).
- Log worker dan web server sebaiknya dikirim ke agregator log (mis. Loki, CloudWatch).
- Health check tersedia di `GET /up` (status 200 bila aplikasi hidup) dan `GET /health`
  (200/503 berdasarkan database, cache, dan penyimpanan; body minimal).
- Jalankan `php artisan app:health-check --json` dari cron/monitor eksternal setiap beberapa menit.
  Command ini juga memeriksa backlog antrean dan heartbeat scheduler, lalu keluar non-zero bila ada
  pemeriksaan gagal. Kirim alert dari exit code tersebut.
- Heartbeat scheduler ditulis oleh `app:heartbeat` setiap lima menit; pastikan
  `php artisan schedule:work` atau cron `schedule:run` benar-benar berjalan. Sesuaikan
  `MONITORING_HEARTBEAT_MAX_AGE_MINUTES` bila interval scheduler berbeda.
- Pantau setidaknya: error rate, latensi, ruang disk `storage`, koneksi database, backlog antrean,
  heartbeat scheduler, dan kegagalan queue.
- Jangan mengaktifkan `APP_DEBUG=true` di produksi, termasuk saat investigasi insiden.
  Gunakan log dan staging.

## 10. Backup dan restore database

Skrip tersedia di `scripts/backup-database.ps1` dan `scripts/restore-database.ps1`
(PowerShell, untuk server Windows). Untuk server Linux, jalankan perintah `mysqldump`
setara atau port skrip ke bash.

Contoh backup manual:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-database.ps1
powershell -ExecutionPolicy Bypass -File scripts\backup-database.ps1 -RetentionDays 30
```

Hasil berupa `storage/backups/usahaflow-YYYYMMDD-HHMMSS.sql.zip`. Skrip:

- membaca kredensial dari `.env` (bukan argumen baris perintah),
- memakai file opsi MySQL sementara yang dihapus otomatis,
- menjalankan `mysqldump --single-transaction --quick --routines --triggers`,
- menghapus backup lebih lama dari `RetentionDays`.

Jadwalkan harian, misalnya Task Scheduler Windows:

```powershell
schtasks /create /tn "UsahaFlow Backup" /tr "powershell -ExecutionPolicy Bypass -File D:\usahaflow\scripts\backup-database.ps1" /sc daily /st 02:00
```

Restore:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\restore-database.ps1 `
    -BackupFile storage\backups\usahaflow-20261121-020000.sql.zip
```

Restore menimpa database tujuan. Simpan salinan backup di lokasi terpisah dari server
aplikasi (object storage atau server backup) dan uji restore secara berkala.

## 11. Rollback

1. Aktifkan maintenance mode: `php artisan down --retry=60`.
2. Kembalikan kode ke rilis sebelumnya (`git checkout <tag>`).
3. `composer install --no-dev --optimize-autoloader`.
4. Jalankan `php artisan migrate --force` hanya bila rilis sebelumnya membutuhkan migrasi;
   jangan rollback migrasi destruktif tanpa backup.
5. `php artisan optimize`.
6. Nonaktifkan maintenance mode: `php artisan up`.

Jika perubahan merusak data, restore dari backup terakhir **setelah** memastikan backup
tersebut valid.

## 12. Checklist go-live

- [ ] `php artisan test --compact` lulus di lingkungan staging.
- [ ] `npm run build` berhasil dan manifest aset ada di `public/build`.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` terisi.
- [ ] `APP_KEY` disimpan stabil dan di-backup; rotasi tanpa migrasi ulang membuat secret 2FA dan
      kode pemulihan tidak dapat didekripsi.
- [ ] HTTPS aktif; HTTP mengarah ke HTTPS; `APP_FORCE_HTTPS=true`.
- [ ] `TRUSTED_PROXIES` benar bila di belakang proxy.
- [ ] `SESSION_SECURE_COOKIE=true` dan `SESSION_SAME_SITE=lax`.
- [ ] Password database bukan default dan user database berhak minimum.
- [ ] Migrasi dijalankan dengan `--force`.
- [ ] Queue worker berjalan dan scheduler terdaftar.
- [ ] Backup harian berjalan serta restore sudah diuji.
- [ ] Log produksi terisi dan tidak ada `APP_DEBUG` bocor.
- [ ] Health check `/up` mengembalikan 200.
- [ ] `/health` mengembalikan 200 dengan body minimal dan `app:health-check --json` lulus.
- [ ] Heartbeat scheduler segar setelah scheduler berjalan minimal lima menit; mematikan scheduler
      membuat `app:health-check` gagal pada pemeriksaan scheduler.
- [ ] Cron/monitor eksternal memanggil `app:health-check --json` dan mengirim alert saat exit
      code non-zero.
- [ ] Email transaksional (verifikasi/reset/undangan/invoice) teruji dengan penyedia SMTP nyata.
- [ ] `subscriptions:sync` terdaftar di scheduler dan berjalan pada staging.
- [ ] Akun platform admin dibuat dan panel platform hanya dapat diakses akun tersebut.
- [ ] Paket Gratis/Pro ter-seed; harga dan limit sesuai keputusan komersial.
- [ ] Alur manual diverifikasi: ajukan paket → invoice platform → tandai lunas → paket aktif.
- [ ] Tautan invoice publik dibuka tanpa login, PDF publik terunduh, dan draf/token salah
      mengembalikan `404`.
- [ ] Portal klien menampilkan hanya invoice klien tersebut; draf, invoice terhapus, dan klien lain
      tidak muncul; tautan lama mati setelah "Perbarui tautan".
- [ ] Ekspor klien/proyek/invoice menghasilkan CSV yang terbuka benar di Excel, hanya berisi
      workspace aktif, dan tercatat sebagai `data.exported`.
- [ ] Ekspor laporan CSV/PDF mengikuti periode terpilih, hanya berisi workspace aktif, dan tercatat
      sebagai `report.exported`; anggota tidak melihat tombol dan mendapat `403` bila memanggil route.
- [ ] Impor klien dari template berhasil; file dengan satu baris salah ditolak seluruhnya dan
      tidak meninggalkan data parsial.
- [ ] Impor proyek dari template berhasil; klien dari workspace lain atau nama ambigu ditolak dan
      tidak ada proyek yang tertulis sebagian.
- [ ] Impor invoice dari template menghasilkan draf tanpa `public_token`; file dengan satu baris
      salah ditolak seluruhnya dan kuota invoice bulanan tidak terlampaui.
- [ ] Produk dibuat dengan stok 0; stok masuk/keluar/koreksi memperbarui jumlah dan menulis baris
      ledger serta audit `product.stock_recorded`.
- [ ] Stok tidak dapat menjadi negatif; jasa menolak pencatatan stok; produk berstok tidak dapat
      dihapus atau diubah menjadi jasa sebelum stok 0.
- [ ] Produk lintas workspace mengembalikan `404`; anggota dapat mencatat stok tetapi tidak dapat
      menghapus produk.
- [ ] Penjualan mencatat item dengan harga katalog, mengurangi stok produk berstok, dan tidak
      menggerakkan stok jasa; stok kurang membatalkan seluruh penjualan.
- [ ] Nomor penjualan berurutan `SAL/YYYYMM/0001` per workspace dan tidak berbagi nomor antar
      workspace.
- [ ] Membuat invoice dari penjualan menghasilkan draf tanpa `public_token`, hanya sekali, dan
      ditolak untuk penjualan tanpa klien atau oleh anggota; aksi tercatat `sale.invoiced`.
- [ ] Penjualan lintas workspace mengembalikan `404` dan produk/klien asing ditolak.
- [ ] Pengeluaran dapat dicatat, difilter per kategori/bulan, dan di-soft-delete oleh owner/admin;
      anggota hanya dapat melihat; jumlah non-positif dan tanggal masa depan ditolak.
- [ ] Pengeluaran lintas workspace mengembalikan `404`; setiap mutasi menulis audit `expense.*`.
- [ ] Laporan laba hanya mengakui invoice lunas pada tanggal pembayaran terakhir, mengurangi
      pengeluaran periode, dan menampilkan peringatan bila ada item tanpa snapshot modal.
- [ ] Retur pada invoice lunas mengurangi pendapatan dan HPP pada `return_date`; retur pada invoice
      belum lunas muncul sebagai disclosure dan tidak mengurangi pendapatan.
- [ ] Retur di luar periode tidak mengubah laba periode berjalan, dan item retur tanpa snapshot modal
      ditampilkan sebagai peringatan.
- [ ] Margin historis tidak berubah setelah `products.cost_price` diedit, dan data tenant lain tidak
      ikut terhitung.
- [ ] Retur parsial mengembalikan stok produk yang dilacak, mencatat nilai retur, dan menolak
      kuantitas melebihi sisa; anggota dapat mencatat, retur lintas workspace `404`.
- [ ] Retur tidak mengubah penjualan/invoice asal dan refund manual tercatat sebagai pengeluaran.
- [ ] Void penjualan tanpa invoice/retur mengembalikan stok terlacak lewat ledger, menulis
      `sale.voided`, dan menolak void ulang, invoice, atau retur pada penjualan void; anggota dan
      penjualan lintas workspace ditolak.
- [ ] Penjualan dengan invoice atau retur tidak dapat di-void; statistik penjualan aktif tidak
      menghitung dokumen void.
- [ ] Kirim invoice ke email nyata berhasil dan muncul di `audit_logs` sebagai `invoice.sent`.
- [ ] `invoices:send-reminders --dry-run` menampilkan kandidat yang benar; pengingat nyata terkirim
      pada H-3/hari-H dan tidak terkirim dua kali pada hari yang sama.
- [ ] Limit paket Gratis diuji (klien, proyek, invoice bulanan, kursi anggota).
- [ ] Undangan anggota terkirim, diterima, dan kursi bertambah/berkurang sesuai harapan.
- [ ] Transfer kepemilikan workspace hanya dapat dilakukan owner, meminta kata sandi saat ini,
      memindahkan peran owner/admin, menulis audit, dan menolak admin/self/non-member.
- [ ] Kebijakan privasi, syarat & ketentuan, dan kebijakan pengembalian ditinjau serta kontak
      dukungan/penagihan aktif.
- [ ] Audit akses peran owner/admin/member diverifikasi di staging.
- [ ] 2FA diuji di staging: aktivasi dengan QR/manual secret, login dua langkah, satu kode pemulihan
      sekali pakai, regenerasi kode dengan kata sandi, penonaktifan, dan rate limit percobaan kode.
- [ ] Secret dan kode pemulihan 2FA tidak muncul di respons JSON/serialisasi maupun log.
- [ ] Workflow CI `.github/workflows/ci.yml` berjalan hijau di remote GitHub: Pint, build aset,
      kompilasi Blade, dan seluruh test dengan MySQL 8.4.
- [ ] Tidak ada bug kritis yang masih terbuka.

## 13. Batasan yang masih terbuka

Hal berikut **belum** diselesaikan dan harus diperhitungkan sebelum peluncuran komersial:

- Belum ada remote repository resmi atau environment staging otomatis. Workflow CI sudah disiapkan
  di `.github/workflows/ci.yml`, tetapi belum pernah dijalankan.
- Belum ada manajemen sesi per perangkat atau alur perubahan email. 2FA TOTP sudah tersedia, tetapi
  belum ada kebijakan wajib 2FA per peran/workspace.
- Ada UI undangan dan manajemen peran; transfer kepemilikan workspace tersedia untuk owner dengan
  konfirmasi kata sandi, tetapi belum diuji di staging.
- Billing masih manual; belum ada payment gateway, rekonsiliasi otomatis, atau penagihan berulang.
- Harga Pro dan durasi masa coba masih usulan; tinjau sebelum mengaktifkan paket berbayar.
- Email produksi bergantung pada penyedia SMTP yang harus dikonfigurasi dan diuji.
- CSP masih mengizinkan inline script/style dan `unsafe-eval` demi kompatibilitas Alpine.js; ini
  bukan CSP ketat.
- Penjualan bersifat append-only: belum ada edit atau hapus. Void tersedia untuk penjualan tanpa
  invoice dan tanpa retur; penjualan yang sudah berinvoice atau memiliki retur harus dikoreksi lewat
  retur, dan refund tetap manual. Produk yang sudah dihapus tidak dapat menerima pengembalian stok
  saat void.
- Laporan laba mengandalkan snapshot modal; invoice yang dibuat langsung tanpa penjualan tertaut
  tidak memiliki HPP sehingga margin kotornya dapat terlihat lebih tinggi. Item retur tanpa snapshot
  modal juga dihitung Rp 0 dan hanya dilaporkan sebagai peringatan.
- Retur pada invoice belum lunas tidak mengurangi pendapatan karena kasnya belum diakui; nilainya
  hanya ditampilkan sebagai disclosure. Refund manual tetap harus dicatat sebagai pengeluaran.
- Retur diakui pada tanggal retur, sehingga HPP neto dapat negatif bila retur periode ini berasal
  dari penjualan periode sebelumnya; ini adalah koreksi, bukan kesalahan data.
- Ekspor laporan masih manual (CSV/PDF). Laporan terjadwal dan pengiriman laporan lewat email belum
  tersedia.
