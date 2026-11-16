# Progres Proyek

Terakhir diperbarui: **16 November 2026**

## Status fase

| Fase | Cakupan | Status |
| --- | --- | --- |
| 1 | Fondasi aplikasi, database, design system, pengujian, dokumentasi | **Selesai — menunggu persetujuan** |
| 2 | Autentikasi, workspace, peran dasar | Belum dimulai |
| 3 | Modul penjualan dan pelanggan | Belum dimulai |
| 4 | Keuangan dan inventori | Belum dimulai |
| 5 | Laporan, audit, integrasi | Belum dimulai |

Fase 2 tidak dimulai sebelum hasil Fase 1 disetujui.

## Checklist Fase 1

| Item | Bukti | Status |
| --- | --- | --- |
| Laravel 13 terpasang | `php artisan --version` → 13.42.0 | Selesai |
| PHP 8.4 aktif untuk proyek | `artisan about` → PHP 8.4.27 | Selesai |
| MySQL 8.4 berjalan | `mysqladmin ping` → `mysqld is alive` | Selesai |
| Database & user terisolasi | `usahaflow` + `usahaflow_test`, user `usahaflow` | Selesai |
| Koneksi aplikasi ke MySQL | `php artisan db:show` → MySQL 8.4.7 | Selesai |
| Migrasi berjalan | 3 migrasi, 9 tabel | Selesai |
| Konfigurasi test MySQL | `phpunit.xml` → `usahaflow_test` | Selesai |
| Asset pipeline | `npm run build` berhasil, manifest tersedia | Selesai |
| Layout Blade responsif | Sidebar desktop, drawer mobile, topbar, footer | Selesai |
| Design token light/dark | `resources/css/app.css` + `@theme inline` | Selesai |
| Tema tersimpan & bebas flash | Skrip pra-paint + `usahaflow.theme` | Selesai |
| Font lokal | Inter & Plus Jakarta Sans dari fontsource | Selesai |
| Komponen UI dasar | button, card, stat-card, badge, input, nav-link, sidebar, ikon | Selesai |
| Halaman fondasi | `/` dengan status runtime nyata | Selesai |
| Halaman design system | `/design` | Selesai |
| Pengujian fitur | 8 test, 34 assertion, semua lolos | Selesai |
| Gaya kode | Pint lolos untuk file yang diubah | Selesai |
| Dokumentasi | README + 6 dokumen di `docs/` | Selesai |
| Repository Git | `git init`, commit awal | Selesai |

## Verifikasi terakhir

Dijalankan pada 16 November 2026:

```text
php artisan test --compact
→ 8 test, 8 passed, 34 assertions, ±1,3 detik

vendor\bin\pint --dirty --format agent
→ passed

npm run build
→ built in ±0,5 detik, manifest + CSS/JS/font di public/build

php artisan db:show
→ MySQL 8.4.7, database usahaflow, 9 tabel
```

Pemeriksaan visual dilakukan dengan screenshot headless Edge pada lebar 1440 px dan 390 px,
tema terang dan gelap. Tidak ditemukan overflow horizontal (`scrollWidth` = `innerWidth`) pada
kedua lebar. Screenshot tidak di-commit.

## Yang belum ada

- Autentikasi, registrasi, reset kata sandi, verifikasi email.
- Workspace, undangan anggota, perpindahan workspace.
- Tabel dan modul bisnis (penjualan, keuangan, inventori, pelanggan).
- Peran/izin granular, audit log, laporan, integrasi pembayaran.
- CI/CD, remote GitHub, dan environment staging/produksi.
- Audit keamanan formal dan uji beban.

## Risiko dan catatan

1. **Toolchain tidak ada di `PATH`.** `php`, `composer`, `git`, dan `mysql` harus dipanggil
   dengan path lengkap. Jika lupa, perintah akan memakai PHP 8.2 XAMPP dan gagal.
2. **MySQL tidak berjalan otomatis.** Setelah reboot, jalankan `mysqld` manual.
3. **Belum ada isolasi tenant.** Jangan menambahkan data bisnis sebelum scope, policy, dan test
   isolasi tersedia (lihat `docs/SECURITY.md`).
4. **Identitas Git lokal.** Commit awal memakai identitas lokal proyek; ganti dengan identitas
   Anda sebelum mendorong ke remote.
5. **Belum ada remote.** Repository masih lokal di `D:\usahaflow`.
6. **Halaman fondasi publik.** `/` dan `/design` belum dilindungi; wajar untuk fase ini, tetapi
   jangan deploy ke produksi sebagai aplikasi final.

## Langkah berikutnya (Fase 2 — setelah persetujuan)

1. Pasang Breeze (Blade) atau setara; aktifkan registrasi, login, verifikasi email, reset sandi.
2. Buat tabel `workspaces`, `workspace_user`, `workspace_invitations` beserta factory dan seeder.
3. Terapkan middleware workspace aktif, global scope, dan policy keanggotaan.
4. Tambahkan test isolasi tenant (akses lintas workspace harus gagal).
5. Ganti halaman fondasi dengan dashboard workspace yang memakai data nyata.
6. Perbarui `ARCHITECTURE.md`, `DATABASE.md`, `SECURITY.md`, dan dokumen ini.

## Riwayat

Lihat [CHANGELOG.md](CHANGELOG.md).
