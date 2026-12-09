# UsahaFlow

Aplikasi operasional usaha untuk freelancer, toko kecil, dan tim kecil: kelola klien,
proyek, tugas, invoice, produk dan stok, penjualan, pengeluaran, serta laporan dalam satu
tempat. Setiap usaha memiliki workspace sendiri, sehingga data antar pelanggan tidak
bercampur.

Dibangun dengan Laravel 13, PHP 8.4, MySQL 8, Blade, Tailwind CSS 4, dan Alpine.js.

**Daftar isi**

- [Status](#status)
- [Fitur](#fitur)
- [Paket](#paket)
- [Kebutuhan server](#kebutuhan-server)
- [Tutorial menjalankan di komputer](#tutorial-menjalankan-di-komputer)
- [Yang harus Anda lakukan](#yang-harus-anda-lakukan)
- [Perintah penting](#perintah-penting)
- [Update dan rollback](#update-dan-rollback)
- [Masalah umum](#masalah-umum)
- [Biaya](#biaya)
- [Dokumentasi](#dokumentasi)

## Status

| Hal | Status |
| --- | --- |
| Fitur P0–P4 | Selesai |
| Test otomatis | 490 test, 2.362 assertion, semuanya lulus |
| Repo & CI | GitHub privat, workflow berjalan setiap push ke `main` |
| Server produksi | Belum |
| Email (SMTP) nyata | Belum |
| Tinjauan hukum | Belum |
| Payment gateway | Belum — aktivasi paket Pro masih manual |

Aplikasi **belum online**. Bagian [Yang harus Anda lakukan](#yang-harus-anda-lakukan)
berisi daftar tugas dan tutorialnya.

## Fitur

- **Akun & keamanan** — registrasi, verifikasi email, lupa/reset kata sandi, 2FA TOTP
  dengan kode pemulihan sekali pakai, rate limit login.
- **Workspace & peran** — owner/admin/member, undangan lewat email, transfer kepemilikan,
  isolasi data antar workspace.
- **Klien** — CRUD, arsip/pulihkan, catatan, pencarian, impor CSV.
- **Proyek & tugas** — status, prioritas, penanggung jawab, progres otomatis dari tugas
  selesai, daftar tugas lintas proyek.
- **Invoice** — item dinamis, pajak, nomor unik per workspace, PDF, tautan publik bertoken,
  kirim ke email klien, pengingat jatuh tempo otomatis, pembayaran manual (parsial/penuh),
  portal riwayat invoice untuk klien.
- **Produk & stok** — produk/jasa, ledger stok append-only, stok tidak boleh negatif.
- **Penjualan** — potong stok otomatis, retur parsial, void, konversi ke invoice draf.
- **Keuangan** — pengeluaran, laporan laba berbasis kas yang sadar retur, ekspor CSV/PDF.
- **Langganan** — paket Gratis/Pro dengan batas pemakaian, pengajuan upgrade, aktivasi
  manual oleh admin platform.
- **Operasional** — health check `/up` dan `/health`, heartbeat scheduler, skrip backup.

## Paket

| Paket | Harga | Batas |
| --- | --- | --- |
| Gratis | Rp 0 | 5 klien, 5 proyek, 10 invoice/bulan, 1 anggota |
| Pro | Rp 99.000/bulan atau Rp 990.000/tahun | Klien, proyek, dan invoice tanpa batas, maksimal 10 anggota |

Harga dan masa coba diatur lewat `.env` (`BILLING_PRO_PRICE_MONTHLY`,
`BILLING_PRO_PRICE_YEARLY`, `BILLING_TRIAL_DAYS`). Masa coba default `0` hari. Pembayaran
masih manual: pemilik mengajukan paket, admin platform menandai invoice lunas, lalu paket
aktif.

## Kebutuhan server

| Komponen | Kebutuhan |
| --- | --- |
| PHP | 8.4 dengan ekstensi `bcmath`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml`, `gd`, `intl` |
| Database | MySQL 8.0 atau lebih baru |
| Composer | 2.8+ |
| Node.js | 22 (hanya untuk build aset) |
| Web server | Nginx atau Apache dengan HTTPS |
| Cron | Untuk scheduler Laravel |
| Server | Minimal 1 vCPU, 2 GB RAM, 20 GB disk |

`bcmath` wajib karena semua perhitungan uang memakai `App\Support\Money`, bukan float.

## Tutorial menjalankan di komputer

Bagian ini untuk menjalankan aplikasi di komputer Anda sendiri, bukan di server. Ikuti
berurutan. Di mesin proyek ini semua alat sudah terpasang di `D:\tools`, sehingga perintah
memakai path lengkap.

### Yang perlu disiapkan

| Alat | Cara cek | Lokasi di mesin ini |
| --- | --- | --- |
| PHP 8.4 | `D:\tools\php84\php.exe -v` | `D:\tools\php84\php.exe` |
| Composer | `D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar --version` | `C:\ProgramData\ComposerSetup\bin\composer.phar` |
| Node.js 22 | `node -v` | sudah ada di `PATH` |
| MySQL 8.4 | `D:\tools\mysql84\bin\mysqladmin.exe --version` | `D:\tools\mysql84\bin\mysqld.exe` |

Penting: perintah `php` di `PATH` adalah PHP 8.2 dari XAMPP dan akan gagal. Selalu tulis
path lengkap `D:\tools\php84\php.exe`.

### Langkah 1 — Buka terminal di folder proyek

Buka **PowerShell**, lalu:

```powershell
Set-Location D:\usahaflow
```

Semua perintah di bawah dijalankan di jendela ini, kecuali Langkah 2.

### Langkah 2 — Nyalakan MySQL

Buka **jendela PowerShell kedua** (biarkan jendela pertama tetap di folder proyek), lalu:

```powershell
D:\tools\mysql84\bin\mysqld.exe --defaults-file=D:\tools\mysql84\my.ini
```

Biarkan jendela ini terbuka selama aplikasi dipakai. Jika ditutup, aplikasi akan error
`Connection refused`. Jangan tekan Ctrl+C kecuali memang ingin mematikan database.

Jika `migrate:status` di bawah sudah berhasil, artinya MySQL sudah menyala; jangan
menjalankan `mysqld` lagi karena portnya akan bentrok.

Cek koneksi dari jendela pertama:

```powershell
D:\tools\php84\php.exe artisan migrate:status
```

Jika muncul daftar migrasi, MySQL sudah benar.

### Langkah 3 — Siapkan file .env (sekali saja)

File `.env` menyimpan konfigurasi dan kata sandi. **Jika file ini sudah ada, lewati
langkah ini.** Menimpanya akan menghapus `APP_KEY`, dan data yang terenkripsi (misalnya
secret 2FA) tidak bisa dibaca lagi.

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
D:\tools\php84\php.exe artisan key:generate
```

`key:generate` juga hanya perlu sekali. Jangan jalankan ulang setelah aplikasi dipakai.

### Langkah 4 — Pasang dependency (sekali saja atau setelah ada perubahan)

```powershell
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
npm install
```

### Langkah 5 — Siapkan database dan aset

```powershell
D:\tools\php84\php.exe artisan migrate
npm run build
```

`migrate` aman dijalankan berulang; migrasi yang sudah jalan akan dilewati. `npm run build`
membuat file CSS/JS di `public/build`.

Jika memakai komputer lain dan database belum ada, buat dulu:

```sql
CREATE DATABASE usahaflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'usahaflow'@'localhost' IDENTIFIED BY 'kata-sandi-anda';
GRANT ALL PRIVILEGES ON usahaflow.* TO 'usahaflow'@'localhost';
FLUSH PRIVILEGES;
```

Lalu samakan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

### Langkah 6 — Jalankan aplikasi

```powershell
D:\tools\php84\php.exe artisan serve
```

Akan muncul:

```text
INFO  Server running on [http://127.0.0.1:8000].
```

Buka `http://127.0.0.1:8000` di browser. Hentikan server dengan Ctrl+C. Jika port 8000
sedang dipakai, jalankan `... artisan serve --port=8001`.

### Langkah 7 — Buat akun pertama

1. Buka `http://127.0.0.1:8000/register`.
2. Isi nama, email, kata sandi (minimal 8 karakter, mengandung huruf dan angka), dan nama
   usaha.
3. Setelah mendaftar, aplikasi meminta verifikasi email.

Di komputer lokal, email tidak benar-benar dikirim; isinya ditulis ke log:

```powershell
Select-String -Path storage\logs\laravel.log -Pattern "verify" | Select-Object -Last 5
```

Cari URL `http://127.0.0.1:8000/email/verify/...` pada baris tersebut, salin ke browser,
lalu buka. Setelah terverifikasi, Anda masuk ke dashboard.

Alternatif cepat tanpa membuka log:

```powershell
D:\tools\php84\php.exe artisan tinker --execute 'App\Models\User::where("email", "email@anda.com")->first()->markEmailAsVerified();'
```

Ganti `email@anda.com` dengan email akun Anda.

### Langkah 8 — Coba alur pertama

1. **Klien** → Tambah klien.
2. **Proyek** → Tambah proyek dan pilih klien tadi.
3. **Tugas** → Tambah tugas, tandai selesai, lalu lihat progres proyek berubah.
4. **Invoice** → Buat invoice, tambah item, terbitkan, lalu unduh PDF.
5. **Pembayaran** → Catat pembayaran dan lihat status invoice berubah.
6. **Laporan** → Buka laporan laba dan ganti filter periode.
7. **Pengaturan** → Undang anggota; email undangan juga masuk ke log yang sama.

### Menghentikan dan menjalankan lagi

| Ingin | Lakukan |
| --- | --- |
| Menghentikan aplikasi | Ctrl+C di jendela server |
| Menjalankan aplikasi lagi | `D:\tools\php84\php.exe artisan serve` |
| Menghentikan MySQL | Ctrl+C di jendela MySQL |
| Menyalakan MySQL | Ulangi Langkah 2 |
| Melihat perubahan tampilan | `npm run build`, lalu refresh browser |

### Mode pengembangan (opsional)

Untuk mengubah tampilan dengan hot reload:

```powershell
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar dev
```

Perintah ini menjalankan server Laravel, Vite, dan queue listener sekaligus. Tekan Ctrl+C
untuk berhenti.

### Linux/macOS

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

### Jika ada masalah saat menjalankan

| Gejala | Solusi |
| --- | --- |
| `Connection refused` atau `SQLSTATE` | MySQL belum menyala; ulangi Langkah 2 |
| `could not find driver` | PHP yang dipanggil bukan 8.4; pakai path lengkap |
| `Vite manifest not found` | Jalankan `npm run build` |
| Halaman 500 | Baca `storage\logs\laravel.log` |
| Email verifikasi tidak ditemukan | Cari di log atau pakai perintah tinker di Langkah 7 |
| Port 8000 sedang dipakai | `artisan serve --port=8001` |
| Lupa kata sandi lokal | Buka `/forgot-password`; tautan reset ada di log |

### Perintah harian

```bash
php artisan test --compact     # seluruh test (butuh database usahaflow_test)
composer dev                   # server + queue listener + Vite sekaligus
php artisan schedule:list      # daftar tugas terjadwal
php artisan about              # ringkasan environment
```

Di Windows, ganti `php` dan `composer` dengan path eksplisit yang dipakai di bagian
sebelumnya (`D:\tools\php84\php.exe` dan
`D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar`).

### Menjadikan akun sebagai admin platform

Panel `/platform` untuk mengaktifkan paket berbayar hanya bisa diakses admin platform.

```bash
php artisan platform:make-admin admin@contoh.id
php artisan platform:make-admin admin@contoh.id --revoke   # cabut akses
```

## Yang harus Anda lakukan

Urutan di bawah adalah jalur termurah yang sudah diverifikasi untuk aplikasi ini: satu VPS
Linux dengan Nginx, PHP 8.4, MySQL, dan Let's Encrypt. Perkiraan biaya ada di
[Biaya](#biaya).

| # | Tugas | Perkiraan waktu | Tutorial |
| --- | --- | --- | --- |
| 1 | Beli domain dan atur DNS | 30 menit | Tutorial 1 |
| 2 | Sewa VPS Ubuntu 24.04 | 15 menit | Tutorial 2 |
| 3 | Pasang Nginx, PHP 8.4, MySQL, Node, Composer | 30 menit | Tutorial 3 |
| 4 | Deploy kode dan isi `.env` produksi | 45 menit | Tutorial 4 |
| 5 | Pasang domain di Nginx dan aktifkan HTTPS | 20 menit | Tutorial 5 |
| 6 | Aktifkan scheduler | 10 menit | Tutorial 6 |
| 7 | Siapkan SMTP dan uji email | 30 menit | Tutorial 7 |
| 8 | Jadwalkan backup dan uji restore | 30 menit | Tutorial 8 |
| 9 | Pasang monitoring uptime | 15 menit | Tutorial 9 |
| 10 | Uji terima sebelum diumumkan | 60 menit | Tutorial 10 |

Keputusan yang hanya bisa Anda ambil:

- **Domain dan kontak dukungan** — alamat email yang tampil di halaman legal dan email
  invoice.
- **Harga Pro dan masa coba** — default Rp 99.000/bulan, Rp 990.000/tahun, tanpa masa coba.
- **Tinjauan hukum** — kebijakan privasi, syarat & ketentuan, dan kebijakan pengembalian
  perlu dibaca dan disetujui. Isinya ada di `resources/views/pages/legal`.

---

## Tutorial 1 — Domain dan DNS

1. Beli domain di registrar pilihan Anda (mis. Rumahweb, Namecheap, Cloudflare). Cukup
   satu domain, misalnya `usahaflow.id`.
2. Buka pengaturan DNS domain, lalu tambahkan:

   | Tipe | Nama | Nilai | TTL |
   | --- | --- | --- | --- |
   | A | `@` | IP VPS Anda | 300 |
   | CNAME | `www` | `usahaflow.id` | 300 |

3. Tunggu 5–30 menit, lalu cek dari komputer Anda:

   ```bash
   nslookup usahaflow.id
   ```

   Pastikan IP yang muncul sama dengan IP VPS.

Jika memakai Cloudflare, pilih mode **DNS only** (awan abu-abu) untuk tahap awal. Mode
proxy (awan oranye) memerlukan pengaturan `TRUSTED_PROXIES` tambahan.

## Tutorial 2 — Sewa VPS

1. Pilih penyedia VPS. Contoh: IDCloudHost, Biznet Gio, Rumahweb, Contabo, atau Hetzner.
   Pilih region **Singapore** atau **Jakarta** agar latensi ke Indonesia rendah.
2. Pilih spesifikasi minimal **1 vCPU, 2 GB RAM, 20 GB disk**, sistem operasi
   **Ubuntu 24.04 LTS**.
3. Saat membuat server, tempel **SSH public key** Anda. Di Windows, buat kunci dengan:

   ```powershell
   ssh-keygen -t ed25519 -C "usahaflow"
   Get-Content $env:USERPROFILE\.ssh\id_ed25519.pub
   ```

   Salin isi file `.pub` ke form penyedia. Simpan file tanpa `.pub` baik-baik.
4. Setelah server aktif, catat **IP address**-nya, lalu masuk:

   ```bash
   ssh root@IP_VPS
   ```

Jika penyedia hanya memberi kata sandi root, masuk dengan kata sandi tersebut, lalu
pasang kunci SSH Anda:

```bash
mkdir -p ~/.ssh && chmod 700 ~/.ssh
echo "ISI_PUBLIC_KEY_ANDA" >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
```

Uji dengan keluar lalu `ssh root@IP_VPS` lagi. Jika tidak diminta kata sandi, kunci sudah
aktif.

## Tutorial 3 — Siapkan server

Semua perintah dijalankan sebagai `root` lewat SSH.

```bash
# 1. Perbarui sistem
apt update && apt upgrade -y

# 2. Paket dasar
apt install -y nginx mysql-server git unzip curl ca-certificates software-properties-common

# 3. PHP 8.4 dari PPA resmi Ondrej
add-apt-repository ppa:ondrej/php -y
apt update
apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-gd php8.4-bcmath php8.4-intl

# 4. Node.js 22 (untuk build aset)
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt install -y nodejs

# 5. Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# 6. Firewall
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
```

Cek hasil instalasi:

```bash
php -v            # harus PHP 8.4.x
composer --version
node -v           # harus v22.x
mysql --version
```

Buat database dan user MySQL khusus aplikasi (jangan memakai `root`):

```bash
mysql
```

Di prompt MySQL, jalankan (ganti `KATA_SANDI_KUAT`):

```sql
CREATE DATABASE usahaflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'usahaflow'@'localhost' IDENTIFIED BY 'KATA_SANDI_KUAT';
GRANT ALL PRIVILEGES ON usahaflow.* TO 'usahaflow'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## Tutorial 4 — Deploy aplikasi

Repo bersifat privat, jadi server memerlukan **deploy key** GitHub (hanya baca).

```bash
# 1. Buat kunci khusus server
ssh-keygen -t ed25519 -C "usahaflow-server" -f /root/.ssh/usahaflow_deploy -N ""

# 2. Tampilkan public key
cat /root/.ssh/usahaflow_deploy.pub
```

Buka repo GitHub → **Settings → Deploy keys → Add deploy key**, tempel public key di atas,
centang **Allow read access** (jangan centang write access), lalu simpan.

```bash
# 3. Clone kode
GIT_SSH_COMMAND="ssh -i /root/.ssh/usahaflow_deploy" \
  git clone git@github.com:Muhamadkhusnanzakaria/usahaflow.git /var/www/usahaflow
cd /var/www/usahaflow

# 4. Simpan konfigurasi SSH agar update berikutnya tidak perlu env var
git config core.sshCommand "ssh -i /root/.ssh/usahaflow_deploy"

# 5. Dependency PHP dan aset
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

# 6. Konfigurasi produksi
cp .env.production.example .env
php artisan key:generate --force
chown root:www-data .env
chmod 640 .env
nano .env
```

Isi nilai wajib di `.env`:

```dotenv
APP_URL=https://usahaflow.id

DB_DATABASE=usahaflow
DB_USERNAME=usahaflow
DB_PASSWORD=KATA_SANDI_KUAT

MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_SCHEME=tls
MAIL_USERNAME=akun@email-anda.com
MAIL_PASSWORD=KATA_SANDI_SMTP
MAIL_FROM_ADDRESS="no-reply@usahaflow.id"

BILLING_PRO_PRICE_MONTHLY=99000
BILLING_PRO_PRICE_YEARLY=990000
BILLING_TRIAL_DAYS=0
```

`TRUSTED_PROXIES` biarkan kosong jika Nginx langsung menangani HTTPS. Isi hanya jika ada
Cloudflare/load balancer di depan server.

```bash
# 7. Migrasi database (sekaligus meng-seed paket Gratis/Pro)
php artisan migrate --force

# 8. Cache konfigurasi, route, dan view
php artisan optimize

# 9. Izin tulis
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# 10. Buat akun admin platform (akun harus sudah terdaftar di aplikasi)
php artisan platform:make-admin admin@usahaflow.id
```

Jika nanti harga paket diubah, sinkronkan ulang:

```bash
php artisan db:seed --class=PlanSeeder --force
```

## Tutorial 5 — Nginx dan HTTPS

Buat konfigurasi situs:

```bash
nano /etc/nginx/sites-available/usahaflow
```

Isi (ganti `usahaflow.id`):

```nginx
server {
    listen 80;
    server_name usahaflow.id www.usahaflow.id;
    root /var/www/usahaflow/public;

    index index.php;
    charset utf-8;
    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan dan uji:

```bash
ln -s /etc/nginx/sites-available/usahaflow /etc/nginx/sites-enabled/usahaflow
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx
```

Pasang sertifikat gratis:

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d usahaflow.id -d www.usahaflow.id
```

Certbot menambahkan HTTPS dan redirect otomatis. Uji:

```bash
curl -I https://usahaflow.id/login
```

Harus muncul `HTTP/2 200` (atau `301` ke HTTPS bila memanggil versi `http://`).

## Tutorial 6 — Scheduler

Scheduler mengirim pengingat invoice, menyinkronkan langganan kedaluwarsa, dan menulis
heartbeat monitoring. Tambahkan cron untuk user `www-data`:

```bash
crontab -u www-data -e
```

Tambahkan satu baris:

```cron
* * * * * cd /var/www/usahaflow && /usr/bin/php8.4 artisan schedule:run >> /dev/null 2>&1
```

Verifikasi:

```bash
cd /var/www/usahaflow
php artisan schedule:list
sudo -u www-data /usr/bin/php8.4 artisan app:heartbeat
curl -s https://usahaflow.id/health
```

`/health` harus mengembalikan `{"status":"ok"}`. Jika `503`, cek database, cache, dan izin
`storage`.

Queue worker **belum wajib** karena email dikirim sinkron dan belum ada job antrean. Jika
nanti ditambahkan, ikuti bagian 8 di [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Tutorial 7 — Email (SMTP)

Tanpa SMTP nyata, email verifikasi, undangan, invoice, dan pengingat hanya masuk log.

Pilihan penyedia dengan kuota gratis:

- **Brevo** — `smtp-relay.brevo.com`, port `587`, TLS. Login memakai email akun, password
  berupa SMTP key dari dashboard.
- **Resend** — `smtp.resend.com`, port `587`, TLS. Username `resend`, password berupa API
  key.
- **Google Workspace** — `smtp.gmail.com`, port `587`, memakai App Password.

Contoh konfigurasi Brevo:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=akun@email-anda.com
MAIL_PASSWORD=password-smtp-dari-brevo
MAIL_FROM_ADDRESS="no-reply@usahaflow.id"
MAIL_FROM_NAME="UsahaFlow"
```

Setelah mengubah `.env`:

```bash
php artisan optimize:clear
php artisan optimize
```

Uji nyata: buka `https://usahaflow.id/forgot-password`, masukkan email Anda, lalu pastikan
email masuk. Jika gagal, cek `storage/logs/laravel-*.log`.

Agar email tidak masuk spam, tambahkan record **SPF** dan **DKIM** yang diberikan penyedia
SMTP ke DNS domain Anda. Alamat `MAIL_FROM_ADDRESS` harus memakai domain yang sudah
diverifikasi di penyedia.

## Tutorial 8 — Backup

Buat file kredensial agar cron tidak meminta kata sandi:

```bash
cat > /root/.my.cnf <<'EOF'
[client]
user=usahaflow
password=KATA_SANDI_KUAT
EOF
chmod 600 /root/.my.cnf
```

Uji backup manual:

```bash
mkdir -p /var/backups/usahaflow
mysqldump --defaults-file=/root/.my.cnf --single-transaction --quick --routines --triggers \
  --no-tablespaces usahaflow | gzip > /var/backups/usahaflow/usahaflow-$(date +%F-%H%M).sql.gz
ls -lh /var/backups/usahaflow
```

Jadwalkan harian pukul 02.00 dan simpan 14 hari terakhir:

```bash
crontab -e
```

```cron
0 2 * * * mkdir -p /var/backups/usahaflow && mysqldump --defaults-file=/root/.my.cnf --single-transaction --quick --routines --triggers --no-tablespaces usahaflow | gzip > /var/backups/usahaflow/usahaflow-$(date +\%F-\%H\%M).sql.gz && find /var/backups/usahaflow -type f -mtime +14 -delete
```

Uji restore ke database terpisah (jangan ke database produksi):

```bash
mysql -e "CREATE DATABASE usahaflow_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gunzip < /var/backups/usahaflow/usahaflow-TANGGAL.sql.gz | mysql usahaflow_restore_test
mysql -e "SHOW TABLES FROM usahaflow_restore_test" | wc -l
mysql -e "DROP DATABASE usahaflow_restore_test"
```

Backup di disk yang sama akan hilang jika VPS rusak. Salin juga ke lokasi lain, misalnya
object storage S3-compatible atau Google Drive lewat `rclone`, minimal sekali sehari.

## Tutorial 9 — Monitoring

1. Daftar di UptimeRobot (atau layanan serupa).
2. Buat monitor **HTTPS** dengan URL `https://usahaflow.id/health`, interval 5 menit.
3. Aktifkan notifikasi email/WhatsApp ke kontak Anda.
4. Pastikan status monitor hijau. Endpoint mengembalikan `503` bila database, cache, atau
   storage bermasalah.

Untuk pemeriksaan internal (backlog antrean dan heartbeat scheduler):

```bash
cd /var/www/usahaflow
php artisan app:health-check --json
```

Perintah keluar dengan kode non-zero bila ada pemeriksaan gagal. Anda bisa memanggilnya
dari cron dan mengirim alert, misalnya:

```cron
*/10 * * * * cd /var/www/usahaflow && /usr/bin/php8.4 artisan app:health-check --json >/dev/null 2>&1 || echo "UsahaFlow health check gagal" | mail -s "ALERT UsahaFlow" admin@usahaflow.id
```

Baris di atas membutuhkan paket `mailutils` dan relay email lokal. Jika tidak ada, cukup
andalkan UptimeRobot pada `/health`.

## Tutorial 10 — Uji terima

Lakukan di server produksi dengan akun uji, sebelum domain diumumkan:

- [ ] Registrasi akun baru, email verifikasi masuk, dan login berhasil.
- [ ] Lupa kata sandi mengirim email dan tautan reset berfungsi.
- [ ] Buat klien, proyek, dan tugas; progres proyek berubah saat tugas diselesaikan.
- [ ] Buat invoice, unduh PDF, lalu buka tautan publiknya di jendela incognito.
- [ ] Kirim invoice ke email nyata dan pastikan masuk.
- [ ] Catat pembayaran, status invoice berubah menjadi lunas/parsial.
- [ ] Aktifkan 2FA, logout, login lagi dengan kode TOTP, lalu coba satu kode pemulihan.
- [ ] Buat produk, catat stok masuk, buat penjualan, dan pastikan stok berkurang.
- [ ] Catat pengeluaran dan buka laporan laba; angka masuk akal.
- [ ] Undang anggota kedua, terima undangan, dan pastikan batas paket bekerja.
- [ ] Ajukan paket Pro, aktifkan lewat `/platform`, dan pastikan batas berubah.
- [ ] `https://usahaflow.id/health` mengembalikan `200` dan scheduler berjalan.

Jika semua lolos, aplikasi siap diumumkan secara terbatas. Pantau log dan monitor selama
beberapa hari pertama.

## Perintah penting

| Perintah | Fungsi |
| --- | --- |
| `php artisan migrate --force` | Menjalankan migrasi produksi |
| `php artisan optimize` | Cache config, route, event, dan view |
| `php artisan optimize:clear` | Membersihkan cache saat debugging |
| `php artisan schedule:list` | Melihat jadwal tugas |
| `php artisan app:health-check --json` | Pemeriksaan kesehatan lengkap |
| `php artisan invoices:send-reminders --dry-run` | Melihat kandidat pengingat tanpa mengirim |
| `php artisan subscriptions:sync` | Menyinkronkan langganan kedaluwarsa |
| `php artisan platform:make-admin email` | Menjadikan akun admin platform |
| `php artisan test --compact` | Menjalankan seluruh test |

## Update dan rollback

Setiap kali ada perubahan kode:

```bash
cd /var/www/usahaflow
php artisan down --retry=60
git pull
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
php artisan up
```

Rollback:

```bash
php artisan down --retry=60
git log --oneline -5          # cari commit terakhir yang stabil
git checkout <commit-atau-tag>
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan optimize
php artisan up
```

Jangan rollback migrasi yang menghapus kolom tanpa backup terbaru.

## Masalah umum

| Gejala | Penyebab dan solusi |
| --- | --- |
| Halaman 500 | Baca `storage/logs/laravel-*.log`; biasanya `.env` salah atau izin `storage` |
| `Vite manifest not found` | Jalankan `npm run build` |
| CSS/JS tidak berubah | Jalankan `npm run build`, lalu hard refresh browser |
| 419 Page Expired | `APP_URL` tidak sesuai domain, atau cookie sesi diblokir; cek `SESSION_*` |
| Email tidak terkirim | Cek `MAIL_*`; lihat log; pastikan domain pengirim terverifikasi |
| `Permission denied` di storage | `chown -R www-data:www-data storage bootstrap/cache` |
| Scheduler tidak jalan | Cek `crontab -u www-data -l`, lalu `php artisan schedule:list` |
| `/health` 503 | Cek database, cache, dan izin tulis `storage` |
| Clone repo ditolak | Deploy key belum ditambahkan atau salah repo |
| 502 Bad Gateway | PHP-FPM mati: `systemctl status php8.4-fpm` |

## Biaya

Perkiraan Desember 2026; harga aktual dapat berubah.

| Komponen | Perkiraan biaya |
| --- | --- |
| Domain `.id`/`.com` | Rp 150.000–250.000 per tahun |
| VPS 1 vCPU / 2 GB | Rp 70.000–150.000 per bulan (lokal) atau sekitar €5–6 (Singapura) |
| SMTP Brevo/Resend | Gratis dalam kuota harian/bulanan |
| Sertifikat HTTPS | Gratis (Let's Encrypt) |
| Backup offsite 10 GB | Rp 20.000–30.000 per bulan (opsional) |

Total minimal sekitar **Rp 100.000 per bulan** ditambah domain tahunan.

Perbandingan jalur deployment:

| Cara | Biaya | Catatan |
| --- | --- | --- |
| VPS + Nginx | Paling murah | Kontrol penuh, perlu mengurus server (panduan ini) |
| Shared hosting | Murah | Sering masih PHP 8.2/8.3 dan tanpa Node; scheduler tiap menit sering dibatasi |
| Railway/Render/Fly.io | Menengah | Deploy mudah, tetapi cron dan biaya perlu dipantau |
| Laravel Cloud | Paling mahal | Paling sedikit urusan operasional |

## Dokumentasi

- [Arsitektur](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Keamanan](docs/SECURITY.md)
- [Pengembangan](docs/DEVELOPMENT.md)
- [Deployment lengkap](docs/DEPLOYMENT.md)
- [Changelog](docs/CHANGELOG.md)
- [Progres](docs/PROGRESS.md)

## Catatan keamanan

- `.env` tidak di-commit dan berisi kredensial. Jangan pernah membagikannya.
- Simpan `APP_KEY` dengan aman. Mengganti `APP_KEY` membuat secret 2FA dan kode pemulihan
  tidak dapat didekripsi.
- Gunakan user database khusus aplikasi, bukan `root`.
- Jangan mengaktifkan `APP_DEBUG=true` di produksi.
- Tinjau kebijakan privasi, syarat & ketentuan, dan kebijakan pengembalian sebelum
  menerima pembayaran.
