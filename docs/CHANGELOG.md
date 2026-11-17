# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

Belum ada perubahan setelah Fase 3.

## [0.3.0] — 2026-11-17

### Added

- Modul manajemen klien: daftar dengan pagination, pencarian (`nama`, `email`, `perusahaan`),
  filter tipe (individu/perusahaan), dan tab status (aktif/diarsipkan) dengan penghitung.
- Halaman detail klien berisi profil, kontak, alamat, riwayat data (dibuat/diubah/oleh siapa),
  dan catatan.
- Aksi arsip dan pulihkan: arsip hanya mengubah status menjadi `archived` tanpa menghapus data;
  pulihkan mengembalikan status ke `active`. Klien arsip tetap dapat dilihat, dicari, dan dibuka
  dari tab arsip.
- Hapus klien memakai soft delete (`deleted_at`) dan dibatasi peran owner/admin.
- Kolom klien baru: `client_type`, `company_name`, `address`, `city`, `country`, `status`,
  dan `deleted_at` beserta indeks `(workspace_id, status)` dan `(workspace_id, client_type)`.
- Migration reversibel `2026_11_17_000001_rename_customers_to_clients`: mengubah nama tabel
  `customers` menjadi `clients` dengan `down()` yang memulihkan struktur lama tanpa kehilangan
  baris data (terverifikasi rollback → migrate ulang).
- Enum `ClientType` dan `ClientStatus` dengan label Indonesia.
- Halaman tambah dan ubah klien dengan tipe klien, nama perusahaan, alamat, kota, negara, dan
  catatan; `store`/`update` kini mengarahkan ke halaman detail.
- Konfirmasi arsip dan hapus di UI (desktop dan mobile).
- Policy `ClientPolicy` dengan aksi `archive` dan `restore` yang tetap tunduk pada keanggotaan
  dan kecocokan workspace.
- Test klien: manajemen (CRUD, pencarian, filter, detail, validasi, unique lintas workspace),
  arsip/pulihkan, isolasi tenant (detail/edit/update/delete/archive/restore → `404`), dan matriks
  policy.

### Changed

- Tabel, model, controller, request, policy, route, view, factory, dan test `Customer` dipindah
  ke entitas `Client`; `Workspace::clients()`, `WorkspaceRole::canDeleteClients()`, sidebar
  "Klien", serta kartu statistik dan daftar klien terbaru pada dashboard.
- Daftar klien memakai tabel pada desktop dan kartu pada mobile, dengan empty state yang
  berbeda untuk daftar kosong, hasil pencarian kosong, dan tab arsip kosong.
- Penanda fase UI diperbarui: modul terkunci "Fase 4", status aktif "Fase 3".
- Dokumentasi (README, arsitektur, database, keamanan, pengembangan, progres) disesuaikan untuk
  Fase 3.

### Security

- Isolasi tenant diperluas ke seluruh operasi klien termasuk detail, archive, dan restore: akses
  lintas workspace menghasilkan `404` dan diuji.
- `workspace_id`, `status`, dan `created_by` klien ditentukan server, tidak pernah dari input.
- Validasi unique email per workspace mengikuti unique constraint database (termasuk klien
  arsip dan soft-deleted) untuk mencegah duplikasi pada riwayat transaksi masa depan.
- Aksi hapus klien hanya untuk owner/admin; member dapat mengarsipkan dan memulihkan.

## [0.2.0] — 2026-11-16

### Added

- Registrasi akun dengan pembuatan workspace dan membership owner secara transaksional.
- Login dengan rate limit 5 percobaan per menit, opsi "ingat saya", dan logout yang
  menginvalidasi sesi.
- Verifikasi email wajib (`MustVerifyEmail` + middleware `verified`) dengan signed URL dan
  pengiriman ulang.
- Lupa kata sandi dan reset kata sandi memakai password broker Laravel.
- Kebijakan kata sandi default: minimal 8 karakter, mengandung huruf dan angka.
- Tabel `workspaces`, pivot `workspace_user`, kolom `users.current_workspace_id`, dan tabel
  `customers` beserta factory.
- Enum `WorkspaceRole` (`owner`, `admin`, `member`) dan action `ProvisionUserWorkspace`.
- `WorkspaceContext` scoped dan middleware `ResolveWorkspaceContext` dengan urutan resolusi
  sesi → kolom user → keanggotaan tertua → provisioning otomatis.
- Perpindahan workspace dengan otorisasi keanggotaan.
- Global scope `WorkspaceScope` yang fail-closed pada model `Customer`.
- Policy `WorkspacePolicy` dan `CustomerPolicy` beserta matriks peran.
- CRUD pelanggan dengan pagination, validasi unique per workspace, dan otorisasi hapus.
- Halaman auth Indonesia: login, register, lupa sandi, reset sandi, verifikasi email.
- Dashboard workspace dan halaman pelanggan yang responsif, light/dark, serta sadar workspace.
- Berkas locale Indonesia untuk autentikasi, password, dan validasi.
- Test registrasi, login, logout, rate limit, verifikasi email, reset sandi, konteks workspace,
  perpindahan workspace, CRUD pelanggan, policy, dan isolasi tenant.
- Dokumentasi Fase 2 pada README, arsitektur, database, keamanan, pengembangan, progres, dan
  changelog.

### Changed

- `/` kini memerlukan login dan verifikasi email; halaman menampilkan workspace aktif, pelanggan,
  anggota, peran, dan kesehatan platform.
- `/design` kini berada di balik autentikasi dan verifikasi email.
- Sidebar menampilkan workspace aktif, peran, pemilih workspace, dan aksi logout.
- Layout aplikasi menampilkan status verifikasi dan identitas pengguna.
- Dashboard tidak lagi berupa ringkasan fondasi publik; data berasal dari workspace aktif.

### Security

- Isolasi tenant berlapis: global scope fail-closed, policy, route model binding `404`, dan
  unique constraint per workspace.
- Akses lintas workspace untuk baca, ubah, dan hapus ditolak dan diuji.
- Workspace dari sesi/kolom user hanya dipakai jika pengguna masih anggota.
- Verifikasi email memakai signed URL dan pencocokan hash email.
- Semua form memakai CSRF; sesi diregenerasi setelah login dan diinvalidasi saat logout.
- Validasi pelanggan tidak menerima `workspace_id` dari input pengguna.

### Fixed

- Relasi `User::workspaces()` dan `Workspace::members()` memakai pivot `workspace_user` secara
  eksplisit agar sesuai migrasi.
- Middleware `workspace` diprioritaskan sebelum `SubstituteBindings` agar implicit route model
  binding berjalan di dalam konteks tenant.
- `created_by` pelanggan diisi server dan tidak lagi hilang karena mass-assignment.

## [0.1.0] — 2026-11-16

### Added

- Proyek Laravel 13.42.0 dengan PHP 8.4.27 dan MySQL 8.4.7.
- Konfigurasi database lokal `usahaflow` dan database test `usahaflow_test`.
- Sembilan tabel bawaan Laravel melalui tiga migrasi.
- Design system Tailwind 4 berbasis token `--ui-*` dengan palet terang dan gelap.
- Tipografi Plus Jakarta Sans (heading) dan Inter (body), dimuat lokal via fontsource.
- Layout aplikasi responsif: sidebar desktop, drawer mobile, topbar, footer, skip link.
- Komponen Blade: logo, ikon, tombol, kartu, stat card, badge, input, nav link, sidebar,
  theme toggle, dan layout aplikasi.
- Sistem tema sistem/terang/gelap dengan penyimpanan `localStorage` dan skrip pra-paint.
- Halaman `/` berisi ringkasan fondasi dari data runtime nyata (tanpa metrik contoh).
- Halaman `/design` sebagai referensi warna, tipografi, komponen, form, permukaan, dan tema.
- Dukungan Alpine.js untuk tema, drawer, dan state UI dasar.
- Pengujian fitur untuk dashboard, design system, health check, database MySQL, dan aset lokal.
- Dokumentasi: README, arsitektur, database, keamanan, pengembangan, progres, dan changelog.
- Laravel Boost sebagai dev dependency beserta pedoman `AGENTS.md` dan skill pengembangan.

### Changed

- Nama aplikasi menjadi UsahaFlow; locale aplikasi `id` dan Faker `id_ID`.
- Konfigurasi default database diarahkan ke MySQL (bukan SQLite).
- Vite tidak lagi mengunduh font dari layanan eksternal; font dibundel dari paket lokal.
- Metadata `composer.json` disesuaikan dengan proyek UsahaFlow.

### Security

- `.env` tetap diabaikan Git; `.env.example` tidak memuat kredensial.
- Ditambahkan catatan tegas bahwa autentikasi, otorisasi, dan isolasi tenant belum tersedia.
