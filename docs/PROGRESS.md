# Progres Proyek

Terakhir diperbarui: **17 November 2026**

## Status fase

| Fase | Cakupan | Status |
| --- | --- | --- |
| 1 | Fondasi aplikasi, database, design system, pengujian, dokumentasi | **Selesai** |
| 2 | Autentikasi, verifikasi email, reset sandi, workspace, peran, isolasi tenant | **Selesai** |
| 3 | Modul manajemen klien (CRUD, pencarian, filter, detail, arsip, isolasi) | **Selesai** |
| 4 | Penjualan, keuangan, dan inventori | Belum dimulai |
| 5 | Laporan, audit, integrasi | Belum dimulai |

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

## Checklist Fase 3

Evolusi `Customer` menjadi `Client` disetujui pengguna dengan ketentuan: migration lama tetap,
migration rename reversibel tanpa kehilangan data, archive/restore konsisten dengan SoftDeletes,
semua lapisan diperbarui konsisten, isolasi workspace pada seluruh operasi, modul lain tidak
disentuh, dan semua dokumentasi terdampak diperbarui.

| Item | Bukti | Status |
| --- | --- | --- |
| Migration rename reversibel | `2026_11_17_000001_rename_customers_to_clients`; `down()` mengembalikan struktur `customers`, baris data terbukti utuh saat rollback → migrate ulang | Selesai |
| Kolom klien baru | `client_type`, `company_name`, `address`, `city`, `country`, `status`, `softDeletes` + indeks `(workspace_id,status)`, `(workspace_id,client_type)` | Selesai |
| Enum tipe & status | `ClientType` (individual/company), `ClientStatus` (active/archived) dengan label Indonesia | Selesai |
| Model `Client` | SoftDeletes, global scope fail-closed, cast enum, relasi workspace/creator | Selesai |
| CRUD + detail | Index dengan pagination, halaman detail, create, edit, update, destroy (soft delete) | Selesai |
| Pencarian & filter | `?q=` (nama/email/perusahaan), `?type=`, tab `?status=active\|archived` | Selesai |
| Arsip & pulihkan | `POST clients/{id}/archive`, `POST clients/{id}/restore`; data tidak hilang, tab arsip dapat diakses dan dicari | Selesai |
| Validasi | Nama wajib, tipe enum, email valid + unique per workspace (diuji lintas workspace), optional fields dinormalisasi | Selesai |
| `workspace_id` server-side | Diambil dari `WorkspaceContext`, tidak pernah dari input (diuji dengan `workspace_id` asing di payload) | Selesai |
| Policy & peran | `view/viewAny/create/update/archive/restore` untuk semua peran; `delete` hanya owner/admin; outsider ditolak | Selesai |
| Isolasi tenant | Detail, edit, update, delete, archive, restore, daftar, dashboard lintas workspace → `404`; scope fail-closed | Selesai |
| UI responsif light/dark | Index (tabel desktop/kartu mobile), detail, create, edit, tab arsip, empty state, konfirmasi arsip/hapus | Selesai |
| Integrasi UI | Sidebar "Klien", dashboard (kartu statistik + klien terbaru), penanda fase Fase 3/Fase 4 | Selesai |
| Pengujian total | 77 test, 338 assertion, semua lolos | Selesai |
| Gaya kode | Pint lolos | Selesai |
| Build asset | `npm run build` berhasil | Selesai |
| Rollback diverifikasi | `migrate:rollback --step=1` → tabel kembali `customers` dengan data utuh; `migrate` ulang → data masih ada | Selesai |
| Pemeriksaan visual | Desktop 1440 px + mobile 390 px, light/dark, tanpa overflow di semua halaman klien | Selesai |
| Dokumentasi | README + 6 dokumen diperbarui untuk Fase 3 | Selesai |

## Verifikasi terakhir

Dijalankan pada 17 November 2026:

```text
D:\tools\php84\php.exe artisan test --compact
→ 77 test, 77 passed, 338 assertions, ±9–14 detik

D:\tools\php84\php.exe vendor\bin\pint --format agent
→ passed

npm run build
→ built; CSS 94,79 kB, JS 55,50 kB, font lokal di public/build

D:\tools\php84\php.exe artisan migrate
→ 8 migrasi; 13 tabel di database usahaflow

D:\tools\php84\php.exe artisan migrate:rollback --step=1 && artisan migrate
→ verifikasi reversibilitas migration rename; data baris uji tetap utuh
```

Pemeriksaan visual dilakukan dengan headless Chrome pada lebar 1440 px dan 390 px, tema terang
dan gelap, untuk halaman daftar klien (aktif, arsip, hasil pencarian+filter, pencarian kosong),
detail klien aktif, detail klien arsip, tambah klien, dan ubah klien. Tidak ditemukan overflow
horizontal (`scrollWidth` = `innerWidth`) di seluruh halaman. Data demo yang dipakai untuk
pemeriksaan dihapus kembali setelah selesai; screenshot tidak di-commit.

## Yang belum ada

- Undangan anggota, pengelolaan peran lewat UI, transfer kepemilikan.
- Modul penjualan, keuangan, inventori, laporan, dan integrasi pembayaran.
- 2FA, audit log, pembatasan sesi per perangkat, dan alur perubahan email.
- Rate limit registrasi dan pembatasan tambahan pada endpoint workspace.
- CI/CD, remote GitHub, dan environment staging/produksi.
- Audit keamanan formal, uji beban, dan security header produksi.## Risiko dan catatan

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

## Langkah berikutnya (Fase 4)

1. Finalkan matriks peran dan alur undangan anggota.
2. Rancang tabel `products`, `sales`, `sale_items`, `expenses` dengan `workspace_id` dan indeks
   komposit, mengikuti pola `clients`.
3. Terapkan scope, policy, dan test isolasi untuk setiap tabel baru, termasuk pola
   arsip berbasis `status` bila relevan.
4. Bangun UI penjualan/keuangan/inventori yang konsisten dengan design system Fase 1–3.
5. Tambahkan audit log untuk aksi sensitif dan rate limit registrasi.
6. Perbarui `ARCHITECTURE.md`, `DATABASE.md`, `SECURITY.md`, dan dokumen ini.

## Riwayat

Lihat [CHANGELOG.md](CHANGELOG.md).
