# Pengembangan

Panduan ini mengasumsikan Windows 11 dan toolchain portable di `D:\tools`. PHP 8.2 dari XAMPP
masih berada di `PATH`, jadi perintah `php` tanpa path akan memakai versi yang salah.

## 1. Toolchain

| Alat | Lokasi | Versi |
| --- | --- | --- |
| PHP CLI | `D:\tools\php84\php.exe` | 8.4.27 |
| Composer | `C:\ProgramData\ComposerSetup\bin\composer.phar` | 2.8.4 |
| MySQL | `D:\tools\mysql84\bin\mysqld.exe` | 8.4.7 |
| Git | `D:\tools\git\cmd\git.exe` | 2.56.1 |
| Node/npm | terpasang di sistem | dipakai oleh Vite 8 |
| Editor | VS Code | — |

Composer dijalankan melalui PHP 8.4:

```bat
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar --version
```

## 2. Menjalankan MySQL

Jika MySQL belum berjalan:

```bat
D:\tools\mysql84\bin\mysqld.exe --defaults-file=D:\tools\mysql84\my.ini
```

Biarkan terminal tersebut terbuka, atau jalankan sebagai background process. Periksa koneksi:

```bat
D:\tools\mysql84\bin\mysqladmin.exe -u root -h 127.0.0.1 ping
```

Menghentikan server dengan rapi:

```bat
D:\tools\mysql84\bin\mysqladmin.exe -u root -h 127.0.0.1 shutdown
```

Urutan argumen penting: `--defaults-file` harus menjadi argumen pertama `mysqld.exe`.

## 3. Setup pertama kali

```bat
copy .env.example .env
D:\tools\php84\php.exe artisan key:generate
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
npm install
D:\tools\php84\php.exe artisan migrate
npm run build
```

Isi `.env`:

- `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=usahaflow`.
- `DB_USERNAME=usahaflow` dan `DB_PASSWORD` sesuai kredensial lokal (jangan di-commit).
- `APP_URL=http://localhost:8000` (atau `http://127.0.0.1:8000`).

Database dan user dibuat sekali; lihat [DATABASE.md](DATABASE.md) bagian bootstrap.

## 4. Alur kerja harian

Cara termudah, menjalankan server + queue + Vite sekaligus:

```bat
D:\tools\php84\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar dev
```

Atau terpisah:

```bat
:: Terminal 1 — Laravel
D:\tools\php84\php.exe artisan serve

:: Terminal 2 — Vite dengan hot reload
npm run dev
```

Setelah mengubah `.env`, bersihkan cache konfigurasi:

```bat
D:\tools\php84\php.exe artisan config:clear
```

Jika perubahan Blade/CSS tidak muncul:

```bat
D:\tools\php84\php.exe artisan view:clear
npm run build
```

## 5. Pengujian

```bat
:: Semua test
D:\tools\php84\php.exe artisan test --compact

:: Satu file
D:\tools\php84\php.exe artisan test --compact tests/Feature/FoundationPagesTest.php

:: Satu test
D:\tools\php84\php.exe artisan test --compact --filter=test_dashboard_renders_runtime_status_from_mysql
```

Test memakai database `usahaflow_test` dan `RefreshDatabase`. Jangan mengubah `phpunit.xml`
menunjuk ke database pengembangan.

Menambah test:

```bat
D:\tools\php84\php.exe artisan make:test --phpunit NamaFiturTest
```

Gunakan factory jika model sudah tersedia; hindari membuat data langsung dengan SQL di test.

## 6. Gaya kode

Proyek memakai Laravel Pint (preset Laravel):

```bat
D:\tools\php84\php.exe vendor\bin\pint --dirty --format agent
```

`--dirty` memerlukan repository Git dan hanya memeriksa file berubah. Untuk seluruh proyek:

```bat
D:\tools\php84\php.exe vendor\bin\pint --format agent
```

Aturan tambahan ada di `AGENTS.md` (dihasilkan Laravel Boost): tipe parameter/return, kurung
kurawal eksplisit, PHPDoc untuk array kompleks, dan penamaan deskriptif.

## 7. Build asset

```bat
npm run build      :: produksi ke public/build
npm run dev        :: hot reload
```

`public/build` diabaikan Git. Jika muncul "Unable to locate file in Vite manifest", jalankan
`npm run build` atau pastikan `npm run dev` aktif.

Font tidak diambil dari CDN. Paket `@fontsource-variable/inter` dan
`@fontsource-variable/plus-jakarta-sans` diimpor dari `resources/css/app.css`, sehingga build
menghasilkan file `.woff2` di `public/build/assets`.

## 8. Struktur kerja dan Git

Repository belum memiliki remote. Konfigurasi identitas lokal:

```bat
D:\tools\git\cmd\git.exe config user.name "Nama Anda"
D:\tools\git\cmd\git.exe config user.email "email@contoh.id"
```

Alur yang disarankan:

1. Buat branch dari `main`: `feat/workspace-foundation`, `fix/theme-flash`, dan sejenisnya.
2. Commit kecil dan fokus; jelaskan alasan perubahan.
3. Jalankan test dan Pint sebelum commit.
4. Jangan commit `.env`, dump database, atau `public/build`.
5. Jangan memakai `git reset --hard`/`clean -fd` pada pekerjaan yang belum di-commit.

Contoh pesan commit:

```text
feat(design-system): add theme-aware card and badge components
fix(theme): resolve stored preference before paint
docs(database): document tenant index conventions
```

## 9. Laravel Boost

`laravel/boost` terpasang sebagai dev dependency dan menghasilkan `AGENTS.md` serta skill di
`.ai`/`.opencode`. Boost menyediakan MCP tool untuk inspeksi skema, query baca, dokumentasi
Laravel, dan log browser. Manfaatkan `database-schema`/`database-query` sebelum menulis migrasi.

Pada mode `local` dengan Boost aktif, layout menerima script browser logger tambahan. Script itu
tidak ikut ke build produksi dan tidak memengaruhi test.

## 10. Troubleshooting

| Gejala | Penyebab umum | Tindakan |
| --- | --- | --- |
| `php` melaporkan 8.2 | XAMPP lebih dulu di `PATH` | Panggil `D:\tools\php84\php.exe` |
| Composer gagal versi PHP | Composer memakai PHP 8.2 | Jalankan lewat PHP 8.4 seperti di atas |
| `SQLSTATE[HY000] [2002]` | MySQL belum berjalan | Jalankan `mysqld` dengan `--defaults-file` |
| Port 3306 dipakai | Instance MySQL lain aktif | Hentikan instance tersebut; jangan membunuh proses tanpa memastikan pemiliknya |
| `Vite manifest not found` | Belum build / dev server mati | `npm run build` atau `npm run dev` |
| Perubahan `.env` tidak terbaca | Config ter-cache | `php artisan config:clear` |
| Halaman error setelah edit Blade | View ter-cache | `php artisan view:clear` |
| MySQL gagal start setelah reboot | Server tidak otomatis berjalan | Jalankan manual; belum dipasang sebagai service |

## 11. Checklist sebelum menyerahkan pekerjaan

- [ ] `php artisan test --compact` lolos.
- [ ] `vendor\bin\pint --dirty --format agent` bersih.
- [ ] `npm run build` berhasil.
- [ ] Halaman dicek di lebar desktop dan mobile, tema terang dan gelap.
- [ ] Dokumentasi terkait diperbarui (`PROGRESS.md`, `CHANGELOG.md`).
- [ ] Tidak ada rahasia atau file build yang ikut ter-stage.
