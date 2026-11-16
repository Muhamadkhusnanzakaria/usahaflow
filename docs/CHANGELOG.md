# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

Belum ada perubahan setelah Fase 1.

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
