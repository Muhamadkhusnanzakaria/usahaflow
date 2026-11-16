# Keamanan

Dokumen ini memisahkan **kondisi nyata Fase 1** dari **kebijakan yang wajib diterapkan** sebelum
data bisnis dan autentikasi ditambahkan. Jangan menganggap fitur yang belum ada sebagai perlindungan.

## 1. Postur Fase 1

Yang sudah berlaku:

- Tidak ada data bisnis, akun pengguna, atau endpoint tulis. Permukaan serangan sangat kecil.
- `.env` diabaikan Git; hanya `.env.example` yang di-commit dan tidak memuat rahasia.
- Semua output Blade di-escape secara default (`{{ }}`); tidak ada `{!! !!}` pada data pengguna.
- Form/request web dilindungi CSRF middleware Laravel; layout menyediakan meta `csrf-token`.
- Session memakai driver `database`, cookie `HttpOnly`, dan `SameSite=Lax` (default konfigurasi).
- Kata sandi database hanya berada di `.env` dan di luar repository.
- `APP_DEBUG=true` hanya untuk lingkungan lokal.

Keterbatasan yang harus disadari:

- **Belum ada autentikasi maupun otorisasi.** Halaman `/` dan `/design` bersifat publik.
- **Belum ada isolasi tenant.** Belum ada tabel workspace atau middleware tenant.
- Belum ada rate limiting khusus, audit log, 2FA, verifikasi email, atau kebijakan kata sandi.
- Belum ada security header produksi (CSP/HSTS) dan belum ada HTTPS lokal.
- Belum ada audit dependensi formal atau pengujian penetrasi.

## 2. Rahasia dan konfigurasi

- Jangan pernah commit `.env`, `auth.json`, kunci privat, atau dump database.
- `APP_KEY` adalah rahasia; regenerasi hanya dengan konsekuensi data terenkripsi lama tidak terbaca.
- Kata sandi MySQL lokal saat ini tercatat di `.env` mesin pengembangan. Ganti sebelum
  environment dibagikan, dan gunakan kata sandi berbeda untuk produksi.
- Jangan menaruh kredensial di dokumentasi, screenshot, issue, atau pesan commit.
- Untuk produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan secret manager
  (bukan file yang dibagikan lewat chat).

## 3. Isolasi tenant (wajib sebelum Fase 2 dianggap selesai)

Setiap tabel domain memiliki `workspace_id`. Perlindungan harus berlapis:

1. **Aktifkan workspace secara eksplisit** dari sesi/route, bukan dari input pengguna.
2. **Global scope** Eloquent untuk menyaring `workspace_id` pada semua query baca.
3. **Policy** memeriksa keanggotaan dan peran untuk setiap aksi, termasuk aksi tulis.
4. **Validasi** memastikan foreign key (`customer_id`, `product_id`) berasal dari workspace yang sama.
5. **Unique constraint** selalu menyertakan `workspace_id`.
6. **Test negatif**: pengguna workspace A tidak boleh membaca/mengubah resource workspace B,
   termasuk melalui ID yang ditebak (IDOR).

Route model binding tidak cukup sebagai satu-satunya kontrol. Terapkan scope pada query dan
kembalikan `404` untuk resource di luar workspace agar keberadaannya tidak bocor.

## 4. Autentikasi dan sesi (rencana Fase 2)

- Gunakan Breeze (Blade) atau implementasi setara dengan hashing bcrypt/argon2.
- Wajibkan verifikasi email sebelum mengundang anggota atau mengakses data sensitif.
- Terapkan rate limit pada login, registrasi, reset kata sandi, dan undangan.
- Regenerasi session setelah login; invalidasi session setelah logout dan perubahan kata sandi.
- Cookie produksi: `Secure`, `HttpOnly`, `SameSite=Lax` (atau `Strict` bila alur mengizinkan).
- Sediakan 2FA untuk peran administratif pada fase lanjutan.
- Reset kata sandi memakai token sekali pakai dengan masa berlaku pendek.

## 5. Otorisasi dan peran

- Peran awal yang direncanakan: `owner`, `admin`, `staff`, `viewer`.
- Hak akses diperiksa di server melalui policy/gate; UI hanya menyembunyikan, bukan melindungi.
- Aksi destruktif (hapus workspace, ubah peran, ekspor data) memerlukan konfirmasi dan audit log.
- Owner terakhir tidak boleh dihapus atau diturunkan tanpa proses transfer kepemilikan.

## 6. Validasi dan penyimpanan

- Semua input melalui Form Request; gunakan aturan `exists` yang dibatasi workspace.
- Gunakan mass-assignment protection (`$fillable`/`$guarded`) dan DTO bila form kompleks.
- Nominal uang memakai integer; validasi rentang dan tanda sebelum menyimpan.
- Upload file (fase berikutnya): validasi MIME/ukuran, simpan di disk non-publik, dan sajikan
  melalui controller yang memeriksa otorisasi.
- Jangan menyimpan HTML mentah dari pengguna. Jika dibutuhkan, sanitasi dengan allowlist.

## 7. Header dan transport produksi

Konfigurasi minimum saat deploy:

- HTTPS wajib, redirect HTTP → HTTPS, HSTS setelah domain stabil.
- Content-Security-Policy yang kompatibel dengan bundle Vite (hindari `unsafe-inline` untuk
  script baru; skrip tema saat ini inline sehingga perlu nonce/hash bila CSP ketat diterapkan).
- `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`,
  `X-Frame-Options: DENY` atau CSP `frame-ancestors 'none'`.
- Cache control yang tepat untuk halaman berisi data pengguna (`no-store`).

## 8. Dependensi dan operasional

- Commit `composer.lock` dan `package-lock.json`; deploy memakai versi terkunci.
- Jalankan `composer audit` dan `npm audit` secara berkala serta sebelum rilis.
- Ikuti patch Laravel/PHP; PHP 8.4 menerima patch keamanan.
- Batasi akses MySQL ke `127.0.0.1`; jangan buka port 3306 ke jaringan publik.
- Backup terenkripsi dan uji restore; batasi akses ke dump database.
- Log tidak boleh memuat kata sandi, token, atau data pribadi lengkap.

## 9. Pelaporan

Belum ada saluran pelaporan publik. Untuk tahap ini, catat temuan sebagai issue privat dan
tandai sebagai `security`. Jangan membuka detail eksploitasi di issue publik.
