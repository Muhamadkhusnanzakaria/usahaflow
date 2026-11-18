# Keamanan

Dokumen ini memisahkan **kondisi nyata Fase 4** dari **kebijakan yang wajib diterapkan** saat
modul bisnis ditambahkan. Jangan menganggap fitur yang belum ada sebagai perlindungan.

## 1. Postur Fase 4

Yang sudah berlaku:

- Registrasi, login, logout, verifikasi email, dan reset kata sandi sudah aktif.
- Kata sandi di-hash dengan cast `hashed` Laravel (bcrypt, `BCRYPT_ROUNDS` dari `.env`).
- Email wajib diverifikasi sebelum mengakses dashboard, pelanggan, dan design system.
- Tautan verifikasi memakai signed URL dan mencocokkan id pengguna serta hash email.
- Login dibatasi 5 percobaan per menit per kombinasi email + IP; pesan gagal tidak membedakan
  email yang tidak ada dan kata sandi yang salah.
- Permintaan reset kata sandi dan pengiriman ulang verifikasi dibatasi `throttle:6,1`.
- Sesi diregenerasi setelah login; logout menginvalidasi sesi dan meregenerasi token CSRF.
- Semua form web memakai CSRF middleware; layout menyediakan meta `csrf-token`.
- Session memakai driver `database`, cookie `HttpOnly`, dan `SameSite=Lax` (default konfigurasi).
- Semua output Blade di-escape secara default (`{{ }}`); tidak ada `{!! !!}` pada data pengguna.
- `.env` diabaikan Git; hanya `.env.example` yang di-commit dan tidak memuat rahasia.
- `APP_DEBUG=true` hanya untuk lingkungan lokal; produksi wajib `false`.
- Isolasi tenant diterapkan dan diuji (lihat bagian 3).
- Aksi klien dan proyek destruktif (hapus) dibatasi peran owner/admin, konfirmasi di UI, dan
  soft delete sehingga baris tetap dapat dipulihkan dari database. Archive/restore klien tidak
  menghapus apa pun: hanya mengubah kolom `status` dan tetap tunduk pada policy serta scope
  workspace. Penghapusan tugas lembut dan terbuka untuk semua anggota workspace.

Keterbatasan yang harus disadari:

- **Registrasi belum memiliki rate limit khusus.** Endpoint `POST /register` hanya dilindungi
  validasi dan unique email. Pertimbangkan `throttle` sebelum produksi.
- **Belum ada 2FA**, audit log, atau pembatasan sesi per perangkat.
- **Reset kata sandi tidak mengakhiri sesi lain.** `remember_token` diperbarui, tetapi cookie
  sesi yang masih aktif di perangkat lain tidak langsung dicabut.
- Belum ada alur perubahan email dengan verifikasi ulang.
- Belum ada security header produksi (CSP/HSTS), HTTPS lokal, atau nonce untuk skrip tema inline.
- Belum ada audit dependensi formal, uji beban, atau pengujian penetrasi.
- Peran hanya dapat diubah lewat kode/database; belum ada UI undangan atau manajemen anggota.

## 2. Rahasia dan konfigurasi

- Jangan pernah commit `.env`, `auth.json`, kunci privat, atau dump database.
- `APP_KEY` adalah rahasia; regenerasi hanya dengan konsekuensi data terenkripsi lama tidak terbaca.
- Kata sandi MySQL lokal saat ini tercatat di `.env` mesin pengembangan. Ganti sebelum
  environment dibagikan, dan gunakan kata sandi berbeda untuk produksi.
- Jangan menaruh kredensial di dokumentasi, screenshot, issue, atau pesan commit.
- Untuk produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan secret manager
  (bukan file yang dibagikan lewat chat).
- Konfigurasi cookie produksi: `Secure`, `HttpOnly`, `SameSite=Lax` (atau `Strict` bila alur
  mengizinkan), serta `SESSION_ENCRYPT=true` bila data sesi dianggap sensitif.

## 3. Isolasi tenant

Setiap tabel domain memiliki `workspace_id`. Fase 2–4 menerapkan pertahanan berlapis:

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
   `workspace_id` eksplisit, bukan `Rule::exists()` polos yang melewati global scope).
8. **Test negatif** mencakup detail, ubah, hapus, archive, restore, daftar, dashboard, tambah
   tugas di proyek asing, dan policy lintas workspace.

Aturan untuk modul berikutnya:

- Jangan memakai `withoutGlobalScopes()` di jalur request kecuali untuk operasi lintas tenant
  yang eksplisit dan diotorisasi.
- Jangan menerima `workspace_id` dari request untuk menentukan tenant tujuan.
- Jangan mengandalkan UI yang menyembunyikan tombol; periksa izin di server.
- Tambahkan test isolasi untuk setiap resource baru.

## 4. Autentikasi dan sesi

- Registrasi membuat user, workspace, dan membership owner dalam satu transaksi.
- Login memakai `Auth::attempt`, meregenerasi sesi, dan menghapus `workspace_id` lama agar
  konteks dari akun sebelumnya tidak terbawa.
- Verifikasi email memakai `MustVerifyEmail`, middleware `verified`, signed URL, dan throttle.
- Reset kata sandi memakai password broker Laravel; token disimpan di `password_reset_tokens`
  dan hanya berlaku sesuai konfigurasi.
- Kebijakan kata sandi default: minimal 8 karakter, mengandung huruf dan angka.
- Logout menginvalidasi sesi dan meregenerasi token CSRF.
- Sediakan 2FA untuk peran administratif pada fase lanjutan.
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

- Hak akses diperiksa di server melalui policy; UI hanya menyembunyikan tombol.
- Aksi destruktif tetap memerlukan konfirmasi di UI dan sebaiknya audit log pada fase lanjutan.
- Owner terakhir tidak boleh dihapus atau diturunkan tanpa proses transfer kepemilikan. Alur
  transfer belum diimplementasikan pada Fase 2.

## 6. Validasi dan penyimpanan

- Input auth, klien, proyek, dan tugas melalui Form Request; aturan `exists` untuk `client_id`
  dan `assignee_id` selalu menambahkan klausa `workspace_id` agar referensi lintas workspace
  ditolak. Mass assignment dibatasi atribut yang eksplisit; `created_by`, `workspace_id`, dan
  `status` awal diisi server, bukan dari form. `workspace_id` tidak pernah berasal dari input
  pengguna.
- Validasi antar-tabel: `deadline` proyek tidak boleh mendahului `start_date`; `due_date` tugas
  tidak boleh melewati `deadline` proyek bila keduanya terisi.
- Nominal uang (fase berikutnya) memakai integer; validasi rentang dan tanda sebelum menyimpan.
- Upload file (fase berikutnya): validasi MIME/ukuran, simpan di disk non-publik, dan sajikan
  melalui controller yang memeriksa otorisasi.
- Jangan menyimpan HTML mentah dari pengguna. Jika dibutuhkan, sanitasi dengan allowlist.
- Jangan mencatat kata sandi, token reset, atau isi email verifikasi di log produksi.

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
- Email lokal memakai driver `log`; pada produksi gunakan penyedia email tepercaya dan pastikan
  tautan memakai `APP_URL` HTTPS.

## 9. Pelaporan

Belum ada saluran pelaporan publik. Untuk tahap ini, catat temuan sebagai issue privat dan
tandai sebagai `security`. Jangan membuka detail eksploitasi di issue publik.
