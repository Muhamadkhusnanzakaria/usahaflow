# Progres Proyek

Terakhir diperbarui: **16 November 2026**

## Status fase

| Fase | Cakupan | Status |
| --- | --- | --- |
| 1 | Fondasi aplikasi, database, design system, pengujian, dokumentasi | **Selesai** |
| 2 | Autentikasi, verifikasi email, reset sandi, workspace, peran, isolasi tenant | **Selesai — menunggu persetujuan** |
| 3 | Modul penjualan dan pelanggan lanjutan | Belum dimulai |
| 4 | Keuangan dan inventori | Belum dimulai |
| 5 | Laporan, audit, integrasi | Belum dimulai |

Fase 3 tidak dimulai sebelum hasil Fase 2 disetujui.

## Checklist Fase 1

| Item | Bukti | Status |
| --- | --- | --- |
| Laravel 13 terpasang | `php artisan --version` → 13.42.0 | Selesai |
| PHP 8.4 aktif untuk proyek | `artisan about` → PHP 8.4.27 | Selesai |
| MySQL 8.4 berjalan | `mysqladmin ping` → `mysqld is alive` | Selesai |
| Database & user terisolasi | `usahaflow` + `usahaflow_test`, user `usahaflow` | Selesai |
| Migrasi awal berjalan | 3 migrasi, 9 tabel | Selesai |
| Konfigurasi test MySQL | `phpunit.xml` → `usahaflow_test` | Selesai |
| Asset pipeline | `npm run build` berhasil, manifest tersedia | Selesai |
| Layout Blade responsif | Sidebar desktop, drawer mobile, topbar, footer | Selesai |
| Design token light/dark | `resources/css/app.css` + `@theme inline` | Selesai |
| Tema tersimpan & bebas flash | Skrip pra-paint + `usahaflow.theme` | Selesai |
| Font lokal | Inter & Plus Jakarta Sans dari fontsource | Selesai |
| Komponen UI dasar | button, card, stat-card, badge, input, nav-link, sidebar, ikon | Selesai |
| Dokumentasi | README + 6 dokumen di `docs/` | Selesai |
| Repository Git | `git init`, commit awal | Selesai |

## Checklist Fase 2

| Item | Bukti | Status |
| --- | --- | --- |
| Registrasi | Form + validasi + user/workspace/owner dalam satu transaksi | Selesai |
| Login & logout | Rate limit 5/menit, regenerasi sesi, invalidasi saat logout | Selesai |
| Verifikasi email | `MustVerifyEmail`, middleware `verified`, signed URL, kirim ulang | Selesai |
| Lupa/reset kata sandi | Password broker Laravel + throttle + locale Indonesia | Selesai |
| Kebijakan kata sandi | Minimal 8 karakter, huruf dan angka | Selesai |
| Tabel workspace | `workspaces`, `workspace_user`, `users.current_workspace_id` | Selesai |
| Workspace otomatis | Registrasi dan provisioning saat user tidak punya workspace | Selesai |
| Resolusi konteks | Sesi → kolom user → keanggotaan tertua, dengan validasi membership | Selesai |
| Perpindahan workspace | `POST /workspaces/{workspace}/switch` + policy | Selesai |
| Peran | `owner`, `admin`, `member` + policy workspace/pelanggan | Selesai |
| CRUD pelanggan | Index, create, edit, update, delete, pagination | Selesai |
| Isolasi tenant | Global scope fail-closed, policy, binding `404`, unique per workspace | Selesai |
| UI auth | Login, register, lupa sandi, reset sandi, verifikasi (light/dark) | Selesai |
| UI aplikasi | Dashboard workspace, daftar pelanggan, form pelanggan | Selesai |
| Test isolasi | Baca, ubah, hapus, daftar, dashboard, policy | Selesai |
| Pengujian total | 64 test, 262 assertion, semua lolos | Selesai |
| Gaya kode | Pint lolos | Selesai |
| Build asset | `npm run build` berhasil | Selesai |
| Pemeriksaan visual | Desktop 1440 px + mobile 390 px, light/dark, tanpa overflow | Selesai |
| Dokumentasi | README + 6 dokumen diperbarui untuk Fase 2 | Selesai |

## Verifikasi terakhir

Dijalankan pada 16 November 2026:

```text
D:\tools\php84\php.exe artisan test --compact
→ 64 test, 64 passed, 262 assertions, ±6,3 detik

D:\tools\php84\php.exe vendor\bin\pint --format agent
→ passed

npm run build
→ built in ±0,6 detik; CSS 94,04 kB, JS 55,50 kB, font lokal di public/build

D:\tools\php84\php.exe artisan migrate
→ 7 migrasi; 12 tabel di database usahaflow
```

Pemeriksaan visual dilakukan dengan headless Chrome pada lebar 1440 px dan 390 px, tema terang
dan gelap, untuk halaman login, register, lupa sandi, reset sandi, dashboard, daftar pelanggan,
tambah pelanggan, dan ubah pelanggan. Tidak ditemukan overflow horizontal
(`scrollWidth` = `innerWidth`) di seluruh halaman. Data demo yang dipakai untuk pemeriksaan
dihapus kembali setelah selesai; screenshot tidak di-commit.

## Yang belum ada

- Undangan anggota, pengelolaan peran lewat UI, transfer kepemilikan.
- Modul penjualan, keuangan, inventori, laporan, dan integrasi pembayaran.
- 2FA, audit log, pembatasan sesi per perangkat, dan alur perubahan email.
- Rate limit registrasi dan pembatasan tambahan pada endpoint workspace.
- CI/CD, remote GitHub, dan environment staging/produksi.
- Audit keamanan formal, uji beban, dan security header produksi.

## Risiko dan catatan

1. **Toolchain tidak ada di `PATH`.** `php`, `composer`, `git`, dan `mysql` harus dipanggil
   dengan path lengkap. Jika lupa, perintah akan memakai PHP 8.2 XAMPP dan gagal.
2. **MySQL tidak berjalan otomatis.** Setelah reboot, jalankan `mysqld` manual.
3. **Isolasi tenant bergantung pada scope dan policy.** Jangan memakai
   `withoutGlobalScopes()` di jalur request tanpa alasan dan test eksplisit.
4. **Urutan middleware penting.** `workspace` harus berjalan sebelum `SubstituteBindings`;
   jika tidak, record milik workspace aktif sendiri akan menghasilkan `404`.
5. **Belum ada UI anggota.** Selain pemilik, anggota hanya dapat ditambahkan lewat kode/test.
6. **Registrasi belum di-throttle.** Pertimbangkan rate limit sebelum produksi.
7. **Reset sandi tidak mencabut sesi lain.** Perlu kebijakan sesi tambahan untuk produksi.
8. **Identitas Git lokal.** Commit memakai identitas lokal proyek; ganti sebelum mendorong.
9. **Belum ada remote.** Repository masih lokal di `D:\usahaflow`.
10. **Email lokal memakai driver `log`.** Jangan menganggap email benar-benar terkirim.

## Langkah berikutnya (Fase 3 — setelah persetujuan)

1. Finalkan matriks peran dan alur undangan anggota.
2. Rancang tabel `products`, `sales`, `sale_items` dengan `workspace_id` dan indeks komposit.
3. Terapkan scope, policy, dan test isolasi untuk setiap tabel baru.
4. Bangun UI penjualan yang konsisten dengan design system Fase 2.
5. Tambahkan audit log untuk aksi sensitif dan rate limit registrasi.
6. Perbarui `ARCHITECTURE.md`, `DATABASE.md`, `SECURITY.md`, dan dokumen ini.

## Riwayat

Lihat [CHANGELOG.md](CHANGELOG.md).
