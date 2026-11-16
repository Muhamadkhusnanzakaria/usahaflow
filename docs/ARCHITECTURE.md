# Arsitektur UsahaFlow

Dokumen ini menjelaskan bentuk sistem yang dibangun pada Fase 1, keputusan yang sudah
ditetapkan, dan batas yang harus dijaga saat modul bisnis ditambahkan.

## 1. Tujuan dan batasan

UsahaFlow adalah SaaS multi-tenant untuk operasional usaha kecil dan menengah. Batasan produk:

- Satu aplikasi Laravel, bukan kumpulan microservice.
- Satu database MySQL bersama, bukan database per tenant.
- Server-rendered Blade + Tailwind CSS + Alpine.js; tanpa SPA React/Vue.
- Isolasi data ditegakkan di lapisan aplikasi (scope, policy, validasi), bukan di lapisan infra.
- Fase 1 hanya fondasi; belum ada data bisnis dan belum ada autentikasi.

## 2. Gaya arsitektur

**Modular monolith**: kode dijalankan sebagai satu proses Laravel, tetapi batas domain dijaga
melalui namespace, folder, dan kontrak internal. Tujuannya mendapatkan kesederhanaan operasional
monolith tanpa mencampur logika penjualan, keuangan, dan inventori dalam satu lapisan global.

**Shared schema multi-tenancy**: semua tenant memakai skema yang sama. Setiap tabel domain wajib
memiliki `workspace_id`. Isolasi bergantung pada tiga lapis pertahanan yang akan diterapkan pada
Fase 2:

1. Query scope otomatis berdasarkan workspace aktif.
2. Otorisasi per aksi melalui policy (bukan hanya menyembunyikan menu).
3. Validasi input dan route model binding yang selalu menyertakan workspace.

> Fase 1 belum memiliki tabel workspace maupun middleware tenant. Jangan menambahkan data bisnis
> sebelum ketiga lapis ini ada dan diuji.

## 3. Diagram konteks

```text
Browser
  │  HTML + CSS + Alpine (satu bundle Vite)
  ▼
Laravel 13 (PHP 8.4)
  ├── Routing web          routes/web.php
  ├── Blade components     resources/views
  ├── Support              app/Support/SystemStatus.php
  └── Eloquent             MySQL 8.4 (schema usahaflow)
                              │
                              └── usahaflow_test (pengujian)
```

Tidak ada API eksternal, queue worker wajib, atau layanan pihak ketiga pada Fase 1. Driver
`database` dipakai untuk session, cache, dan queue agar konfigurasi lokal tetap sederhana.

## 4. Struktur direktori

Struktur saat ini (hanya yang benar-benar ada):

```text
app/
  Http/Controllers/          # masih kosong; route Fase 1 memakai closure
  Models/User.php            # model bawaan Laravel
  Support/SystemStatus.php   # pengumpulan fakta runtime
resources/
  css/app.css                # token + Tailwind
  js/app.js                  # Alpine store
  views/
    components/              # komponen UI anonim
    components/layouts/      # layout aplikasi (x-layouts.app)
    pages/                   # halaman fondasi & design system
routes/web.php
database/migrations/         # 3 migrasi bawaan Laravel
tests/Feature/
```

Rencana penambahan saat modul dibangun (belum dibuat):

```text
app/Modules/
  Identity/       # akun, autentikasi, profil
  Workspaces/     # tenant, anggota, undangan, peran
  Customers/
  Sales/
  Finance/
  Inventory/
  Reporting/
```

Setiap modul nantinya memiliki controller, request, action/service, model, policy, dan test
sendiri. Modul tidak boleh mengakses model modul lain secara langsung untuk operasi tulis;
gunakan action atau kontrak yang jelas.

## 5. Alur request Fase 1

1. `routes/web.php` menerima request `GET /` atau `GET /design`.
2. Route dashboard menyuntikkan `SystemStatus` dan mengumpulkan fakta runtime:
   versi Laravel/PHP, koneksi MySQL, jumlah tabel, jumlah migrasi, dan keberadaan Vite manifest.
3. Blade merender `pages/dashboard.blade.php` di dalam `components/layouts/app.blade.php`.
4. Layout memuat tema dari `localStorage` melalui skrip inline sebelum CSS dirender, lalu memuat
   bundle Vite.
5. Alpine memulai store `theme` dan `ui`; tombol tema mengubah kelas `dark` pada `<html>`.

Kegagalan koneksi database tidak membuat halaman 500: `SystemStatus` menangkap exception dan
menampilkan status "Periksa" pada checklist.

## 6. Frontend dan design system

- **Tailwind 4** memakai konfigurasi CSS-first. Tidak ada `tailwind.config.js`.
- Token mentah `--ui-*` didefinisikan pada `:root` dan dioverride di `.dark`.
- Blok `@theme inline` memetakan token ke utilitas seperti `bg-surface`, `text-ink`, `border-line`.
- Dark mode memakai `@custom-variant dark (&:where(.dark, .dark *))`, sehingga tema hanya
  bergantung pada kelas di `<html>`.
- Font dimuat lokal dari `@fontsource-variable/*`; tidak ada request ke Google Fonts atau Bunny.
- Komponen UI adalah Blade anonim di `resources/views/components` dan tidak menyimpan state bisnis.
- Alpine dipakai untuk state klien kecil (tema, drawer); bukan untuk mengambil data.

## 7. Keputusan arsitektur

| Keputusan | Alasan | Konsekuensi |
| --- | --- | --- |
| Modular monolith | Tim kecil, rilis tunggal, operasional sederhana | Disiplin batas modul harus dijaga manual |
| Shared database + `workspace_id` | Biaya operasional rendah, migrasi sederhana | Setiap query wajib ter-scope; kebocoran data = bug kritis |
| Blade + Alpine | Cepat dibangun, SEO baik, bundel kecil | Interaksi kompleks perlu Alpine yang tertata |
| Tailwind 4 CSS-first | Token dan dark mode satu sumber | Tim harus paham sintaks `@theme` |
| MySQL | Familiar, transaksional, tooling matang | Perlu backup dan migrasi yang disiplin |
| PHPUnit | Standar Laravel, stabil | Tidak memakai Pest |

## 8. Non-goals Fase 1

- Autentikasi dan manajemen sesi pengguna.
- API publik atau mobile app.
- Realtime/broadcasting.
- Pencarian full-text, laporan, dan integrasi pembayaran.
- Optimasi performa tingkat lanjut (cache query, queue terpisah).

## 9. Gerbang sebelum Fase 2

Fase 2 tidak dimulai sebelum:

1. Seluruh test Fase 1 lolos.
2. Migrasi berjalan bersih di MySQL dari kondisi kosong.
3. Build asset produksi berhasil.
4. Dokumen ini dan `docs/PROGRESS.md` diperbarui.
5. Rencana tabel workspace serta kebijakan isolasi disetujui.

Lihat [DATABASE.md](DATABASE.md) untuk konvensi skema dan [SECURITY.md](SECURITY.md) untuk
kebijakan isolasi tenant.
