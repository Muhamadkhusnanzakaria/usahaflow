# Progres Proyek

Terakhir diperbarui: **8 Desember 2026**

## Status fase

| Fase | Cakupan | Status |
| --- | --- | --- |
| 1 | Fondasi aplikasi, database, design system, pengujian, dokumentasi | **Selesai** |
| 2 | Autentikasi, verifikasi email, reset sandi, workspace, peran, isolasi tenant | **Selesai** |
| 3 | Modul manajemen klien (CRUD, pencarian, filter, detail, arsip, isolasi) | **Selesai** |
| 4 | Modul manajemen proyek & tugas (CRUD, filter, penugasan, progres, isolasi) | **Selesai** |
| 5 | Invoice & pembayaran (item, snapshot, pajak, PDF, pembayaran parsial, audit) | **Selesai** |
| 6 | Dashboard & laporan (metrik aktual, filter periode, tren, piutang, jatuh tempo) | **Selesai** |
| 7 | Audit MVP menyeluruh + hardening produksi (tanpa modul bisnis baru) | **Selesai** |
| P0 | Fondasi komersial: paket, langganan manual, entitlement, pengaturan workspace, undangan, halaman legal | **Selesai** |
| P1 | Link invoice publik, email, pengingat, portal klien, ekspor/impor data, monitoring | **Selesai** |
| P2 | Penjualan & inventori: produk, stok, penjualan | **Selesai** |
| P3 | Keuangan operasional: pengeluaran, laporan laba, koreksi penjualan, ekspor laporan | **Selesai** (pengeluaran, laporan laba sadar retur, retur parsial, ekspor CSV/PDF, void penjualan tanpa invoice) |
| P4 | Keamanan akun: autentikasi dua faktor TOTP dan kode pemulihan | **Selesai** |
| Pasca-P4 | Daftar tugas lintas proyek dan transfer kepemilikan workspace | **Selesai** |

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

## Checklist Fase 4

Modul proyek & tugas disetujui pengguna dengan PRD Fase 4: relasi klien–proyek–tugas yang valid
satu workspace, penugasan tugas ke anggota workspace, status/prioritas berbasis enum, tenggat
tervalidasi, progres dihitung dari tugas (bukan angka manual), dan isolasi workspace pada seluruh
operasi.

| Item | Bukti | Status |
| --- | --- | --- |
| Tabel & migrasi | `projects` dan `tasks` (2 migrasi reversibel) dengan FK `client_id`, `project_id`, `assignee_id`, `created_by` + indeks komposit | Selesai |
| Enum | `ProjectStatus` (5 nilai), `TaskStatus` (4 nilai), `TaskPriority` (4 nilai) dengan label Indonesia | Selesai |
| Model | `Project` & `Task` dengan SoftDeletes, global scope fail-closed, cast enum, relasi workspace/klien/proyek/penugasan | Selesai |
| CRUD proyek | Index dengan pagination, detail, create, edit, update, destroy (soft delete) | Selesai |
| CRUD tugas | Form create per proyek, edit, update, update status cepat, destroy (soft delete) | Selesai |
| Relasi valid | `client_id` klien wajib satu workspace; `assignee_id` wajib anggota workspace (pivot); tugas hanya di proyek workspace aktif | Selesai |
| Validasi tenggat | `deadline` ≥ `start_date` proyek; `due_date` tugas ≤ `deadline` proyek bila keduanya terisi | Selesai |
| Progres dinamis | `Project::progressPercent()` menghitung dari tugas `done`; tanpa kolom `progress`; soft delete tugas mengurangi progres | Selesai |
| Pencarian & filter | Proyek: `?q=`, `?status=`, `?client_id=`; tugas di detail proyek: `?task_status=`, `?priority=`, `?assignee_id=` | Selesai |
| `workspace_id` server-side | Tidak pernah dari input; tugas mewarisi workspace proyeknya | Selesai |
| Policy & peran | `ProjectPolicy`/`TaskPolicy` terdaftar; hapus proyek hanya owner/admin (`canDeleteProjects`), tugas semua anggota | Selesai |
| Isolasi tenant | Detail, edit, update, delete, daftar, dashboard, form tugas, tambah tugas lintas workspace → `404`; scope fail-closed | Selesai |
| Dashboard | Kartu statistik proyek, tugas lewat tenggat, proyek terbaru dengan progres nyata | Selesai |
| UI responsif light/dark | Daftar proyek (kartu/empty state), detail + daftar tugas + filter, form proyek & tugas | Selesai |
| Integrasi UI | Sidebar "Proyek", penanda fase Fase 4/Fase 5, footer, komponen `progress` | Selesai |
| Pengujian total | 138 test, 574 assertion, semua lolos | Selesai |
| Gaya kode | Pint lolos (`--dirty` memperbaiki 4 file) | Selesai |
| Build asset | `npm run build` berhasil | Selesai |
| Pemeriksaan visual | Desktop 1440 px + mobile 390 px, light/dark, 25 screenshot, tanpa overflow | Selesai |
| Dokumentasi | README + 6 dokumen diperbarui untuk Fase 4 | Selesai |

## Checklist Fase 5

Modul invoice & pembayaran disetujui pengguna dengan PRD Fase 5: invoice item, nomor unik per
workspace, snapshot billing, perhitungan desimal, alur draf/terbit, ekspor PDF, pembayaran
parsial, saldo, status otomatis, audit trail, transaksi database, serta unit dan feature test
untuk seluruh skenario keuangan. Dependensi PDF `barryvdh/laravel-dompdf` disetujui pengguna.

| Item | Bukti | Status |
| --- | --- | --- |
| Tabel & migrasi | 5 migrasi reversibel: `invoices`, `invoice_items`, `payments`, `invoice_sequences`, `audit_logs`, seluruhnya dengan `workspace_id` dan indeks komposit | Selesai |
| Enum | `InvoiceStatus` (`draft`, `issued`, `partially_paid`, `paid`) dan `PaymentMethod` dengan label Indonesia | Selesai |
| Aritmetika uang | `App\Support\Money` berbasis bcmath; `DECIMAL(18,2)` untuk nominal dan `DECIMAL(12,3)` untuk kuantitas; pembulatan half-up hanya di skala akhir; tanpa float | Selesai |
| Nomor invoice | Format `INV/{YYYYMM}/{seq}` unik per workspace; counter `invoice_sequences` dikunci `lockForUpdate` di dalam transaksi pembuatan | Selesai |
| Snapshot billing | `client_name`, `client_email`, `client_phone`, `client_address` dibekukan saat invoice dibuat; tidak dapat ditimpa payload dan tidak berubah saat klien diubah | Selesai |
| Invoice item | Baris item dengan deskripsi, kuantitas, harga satuan, dan `line_total` terhitung server; subtotal, pajak (`tax_rate` persen), dan total dihitung ulang di server | Selesai |
| Alur draf/terbit | Draf dapat diubah dan dihapus; penerbitan mengisi `issue_date`, menolak total nol dan tenggat sebelum tanggal terbit; invoice terbit tidak dapat diubah/dihapus | Selesai |
| Pembayaran manual | Pencatatan pembayaran (nominal, tanggal, metode, referensi, catatan) hanya untuk invoice terbit/parsial; kelebihan bayar ditolak | Selesai |
| Saldo & status otomatis | `paid_amount` dan `balanceDue()` dihitung dari pembayaran aktif; status berpindah otomatis `issued` → `partially_paid` → `paid` dan kembali saat pembayaran dihapus | Selesai |
| Hapus pembayaran | Soft delete pembayaran + rekalkulasi invoice dalam satu transaksi; scope soft delete tetap aktif agar pembayaran terhapus tidak terhitung | Selesai |
| Transaksi database | Pembuatan/ubah invoice, penerbitan, pencatatan, dan penghapusan pembayaran dibungkus `DB::transaction()` dengan penguncian baris | Selesai |
| Audit trail | `audit_logs` append-only; aksi `invoice.created/updated/issued/deleted`, `invoice.payment_recorded`, `invoice.payment_deleted` menyimpan aktor, workspace, subjek, dan properti | Selesai |
| PDF | Ekspor PDF via dompdf, nama file dari nomor invoice (`/` → `-`), dapat diunduh owner/admin/member di workspace yang sama | Selesai |
| Policy & peran | Semua anggota dapat melihat invoice dan PDF; buat/ubah/terbit/hapus invoice dan catat/hapus pembayaran hanya owner/admin (`canManageInvoices()`) | Selesai |
| Isolasi tenant | Detail, edit, ubah, hapus, terbit, PDF, pembayaran, dan hapus pembayaran lintas workspace → `404`; klien asing ditolak validasi | Selesai |
| Dashboard | Kartu keuangan: total belum dibayar, jumlah invoice aktif, jumlah invoice lunas, dan daftar invoice terbaru | Selesai |
| UI responsif light/dark | Daftar invoice (filter status/pencarian), detail dengan item/pembayaran/riwayat audit, form tambah/ubah, empty state, konfirmasi aksi | Selesai |
| Integrasi UI | Sidebar "Invoice", penanda fase Fase 5/Fase 6, kartu fase 5 aktif, ikon `receipt`/`wallet`/`percent` | Selesai |
| Pengujian | 190 test, 838 assertion, semua lolos; 52 test / 264 assertion baru untuk Fase 5 | Selesai |
| Unit test keuangan | `MoneyTest`: penjumlahan, pengurangan, perkalian, pembagian, persen, pembulatan half-up, perbandingan, normalisasi, penolakan input non-desimal | Selesai |
| Feature test keuangan | Buat/ubah/terbit/hapus invoice, snapshot, penomoran, pembayaran parsial/penuh/lebih, hapus pembayaran, validasi, isolasi, PDF, audit, policy | Selesai |
| Gaya kode | Pint lolos (`--dirty` memperbaiki 11 file) | Selesai |
| Build asset | `npm run build` berhasil | Selesai |
| Pemeriksaan UI | Halaman index, detail, form, dashboard, dan PDF dirender melalui feature test HTTP; audit visual screenshot belum dijalankan pada fase ini | Sebagian |
| Dokumentasi | README + 6 dokumen diperbarui untuk Fase 5 | Selesai |

## Checklist Fase 6

Fase 6 berfokus pada dashboard dan laporan berbasis data nyata. Tidak ada modul penjualan,
inventori, atau pengaturan yang dikerjakan pada fase ini.

| Item | Bukti | Status |
| --- | --- | --- |
| Sumber angka tunggal | `App\Support\WorkspaceMetrics` memusatkan seluruh agregasi dashboard dan laporan; controller tidak menghitung ulang nominal | Selesai |
| Metrik dashboard | Total klien, proyek aktif, pendapatan, piutang, jatuh tempo, proyek terbaru, tugas mendatang, dan invoice terbaru dari database workspace aktif | Selesai |
| Halaman laporan | Route `GET /reports` (`reports.index`) dengan ringkasan periode, tren pendapatan bulanan, klien teratas, sebaran status invoice/proyek, dan daftar invoice jatuh tempo | Selesai |
| Filter periode | `ReportPeriod`: `this_month`, `last_month`, `last_30_days`, `this_quarter`, `this_year`, `all`, dan `custom` (`from`/`to` `Y-m-d`) | Selesai |
| Validasi periode | Preset tak dikenal, tanggal tidak valid/overflow, parameter array, dan rentang terbalik jatuh kembali ke `this_month` | Selesai |
| Semantik filter | Pendapatan, jumlah pembayaran, tren, dan klien teratas mengikuti periode; piutang, jatuh tempo, klien, dan proyek adalah kondisi saat ini; dijelaskan di UI | Selesai |
| Definisi pendapatan | `SUM(payments.amount)` pembayaran non-soft-deleted dengan `paid_at` di dalam periode | Selesai |
| Definisi piutang | `SUM(total - paid_amount)` invoice `issued` dan `partially_paid` melalui agregasi SQL | Selesai |
| Definisi jatuh tempo | Invoice payable dengan `due_date` sebelum hari ini; jumlah dan nominal ditampilkan | Selesai |
| Tugas mendatang | Status bukan `done`, `due_date` hari ini atau setelahnya, urut tenggat terdekat; tugas lewat tenggat dihitung terpisah | Selesai |
| Mata uang | Semua nominal dashboard, laporan, invoice, dan PDF memakai `Formatter::rupiah()` (`Rp 1.250.000,00`) dan aritmetika `Money` | Selesai |
| Optimasi query | Agregasi `COUNT`/`SUM`/`GROUP BY`, eager loading `client`/`project`, dan `withCount`; test memastikan daftar proyek terbaru tidak N+1 | Selesai |
| Isolasi tenant | Klien, proyek, invoice, pembayaran, dan laporan lintas workspace tidak terlihat; scope fail-closed tetap berlaku | Selesai |
| Akses laporan | Semua anggota workspace dapat melihat dashboard dan laporan (read-only); tidak ada aksi tulis di halaman laporan | Selesai |
| UI responsif light/dark | Kartu metrik, filter periode, tren batang, tabel status, daftar jatuh tempo, empty state, dan catatan semantik filter | Selesai |
| Integrasi UI | Sidebar "Laporan" + ikon `chart`, penanda Fase 6 aktif, modul mendatang ditandai Fase 7, footer dan layout tamu diperbarui | Selesai |
| Pengujian | 200 test, 978 assertion, semua lolos; 10 test / 140 assertion baru untuk Fase 6 | Selesai |
| Unit test periode | `ReportPeriodTest`: batas setiap preset, rentang khusus, validasi, fallback, dan `applyTo()` | Selesai |
| Feature test dashboard | `DashboardReportTest`: angka aktual, filter periode, isolasi tenant, soft-deleted payment, tugas mendatang, query tanpa N+1 | Selesai |
| Feature test laporan | `ReportsPageTest`: akses member, tren, klien teratas, sebaran status, jatuh tempo, filter, isolasi | Selesai |
| Gaya kode | Pint lolos pada seluruh file PHP yang diubah | Selesai |
| Build asset | `npm run build` berhasil; Blade berhasil di-cache | Selesai |
| Pemeriksaan UI | Dashboard dan laporan dirender melalui feature test HTTP; audit visual screenshot belum dijalankan pada fase ini | Sebagian |
| Dokumentasi | README, ARCHITECTURE, SECURITY, DEVELOPMENT, PROGRESS, dan CHANGELOG diperbarui untuk Fase 6 | Selesai |

## Checklist Fase 7 — Audit & hardening

Fase 7 pada MVP ini adalah **audit menyeluruh dan hardening produksi**, bukan pembangunan modul
penjualan/inventori/pengaturan. Modul bisnis baru tetap belum dikerjakan.

| Item | Bukti | Status |
| --- | --- | --- |
| Audit seluruh kode | Controller, request, policy, model, action, support, view, route, config, dan migrasi ditinjau langsung | Selesai |
| Baseline pengujian | 200 test / 978 assertion lulus sebelum perubahan Fase 7 | Selesai |
| Regression test | `Phase7HardeningTest`: 14 test / 61 assertion untuk XSS, tanggal, throttle, header, privasi, task/proyek terhapus, field tenggat tugas, error penerbitan invoice, label klien terhapus, dan gating diagnostik | Selesai |
| Suite lengkap | 214 test / 1.039 assertion lulus setelah perbaikan | Selesai |
| Stored XSS | Dialog hapus proyek/tugas memakai `@js(...)`; input berisi kutip/tag tidak lagi menjadi JavaScript | Diperbaiki |
| Field tenggat tugas | `@if` di dalam tag `<x-input>` dihapus; hint dihitung di `@php` dan field `due_date` benar-benar dirender di form tambah/edit | Diperbaiki |
| Error penerbitan invoice | Error `due_date`/`total`/`status` dari action ditampilkan pada halaman detail invoice | Diperbaiki |
| Label klien historis | `Project::client()` memakai `withTrashed()` agar proyek tetap menampilkan klien yang sudah di-soft-delete | Diperbaiki |
| Logika jatuh tempo | `due_date` null dan jatuh tempo hari ini tidak lagi dilabeli "telah jatuh tempo"; hanya tanggal sebelum hari ini | Diperbaiki |
| Edit draf invoice | Draf dengan tenggat lampau dapat disunting tanpa gagal validasi; penerbitan tetap menolak tenggat sebelum tanggal terbit | Diperbaiki |
| Timezone | `APP_TIMEZONE` (default `Asia/Jakarta`) menggantikan UTC hardcoded | Diperbaiki |
| Nomor invoice paralel | Baris counter periode dibuat dengan `insertOrIgnore` sebelum `lockForUpdate` | Diperbaiki |
| Task pada proyek terhapus | Edit mengembalikan 404; update/hapus mengarah ke daftar proyek | Diperbaiki |
| UX form pembayaran | Form tetap terbuka saat validasi gagal sehingga pesan error terlihat | Diperbaiki |
| Aksesibilitas alert | Komponen alert memakai `role="status"`/`role="alert"` dan `aria-live` | Diperbaiki |
| Security header | Middleware `SecurityHeaders` mengirim nosniff, frame deny, referrer, permissions, CSP, dan HSTS (HTTPS produksi) | Selesai |
| HTTPS & proxy | `APP_FORCE_HTTPS` dan `TRUSTED_PROXIES` terhubung ke `URL::forceScheme` dan `TrustProxies` | Selesai |
| Rate limit registrasi | `POST /register` memakai `throttle:10,1` | Selesai |
| Info disclosure | Diagnostik platform hanya untuk owner/admin; footer tamu dan aplikasi tidak lagi mencetak versi Laravel/PHP | Diperbaiki |
| Privacy policy | Route publik `GET /privasi` + tautan footer tamu/aplikasi | Selesai |
| Template produksi | `.env.production.example` dengan default aman dan panduan proxy/HTTPS/log | Selesai |
| Backup & restore | `scripts/backup-database.ps1` dan `scripts/restore-database.ps1` | Selesai |
| Dokumentasi deploy | `docs/DEPLOYMENT.md` berisi langkah, HTTPS, queue, scheduler, backup, rollback, checklist go-live | Selesai |
| Audit visual | Audit statis layout/komponen bersama selesai (fokus drawer, `aria-describedby`, label progress, scope tabel); screenshot responsif dan uji pembaca layar manual masih pending | Sebagian |
| Production ready | Belum diklaim; masih ada batasan yang tercantum di `DEPLOYMENT.md` dan `SECURITY.md` | Belum |

## Checklist P0 — Fondasi komersial

P0 membangun dasar komersialisasi tanpa payment gateway. Aktivasi paket berbayar masih manual:
pemilik mengajukan perubahan paket, admin platform menerbitkan invoice, lalu mengaktifkan paket
setelah pembayaran dikonfirmasi.

| Item | Bukti | Status |
| --- | --- | --- |
| Skema billing | Migrasi `plans`, `workspace_subscriptions`, `platform_invoices`, `platform_invoice_sequences`, `subscription_requests`, `users.is_platform_admin` | Selesai |
| Paket awal | Paket Gratis dan Pro dari `config/billing.php`; harga, limit, fitur, dan masa coba dapat diubah lewat konfigurasi | Selesai |
| Backfill & provisioning | Workspace lama mendapat langganan Gratis lewat migrasi; workspace baru mendapat langganan otomatis saat registrasi | Selesai |
| Entitlement | `App\Support\WorkspaceEntitlements` menghitung paket efektif dan limit klien, proyek, invoice bulanan, serta anggota | Selesai |
| Penegakan limit | Pembuatan klien, proyek, dan invoice ditolak dengan pesan upgrade saat batas paket tercapai | Selesai |
| Halaman langganan | Route `billing.show` menampilkan paket aktif, pemakaian, invoice platform, dan formulir permintaan paket | Selesai |
| Permintaan paket | Hanya pemilik/admin yang dapat mengajukan; satu permintaan menunggu pada satu waktu; tercatat di audit trail | Selesai |
| Panel platform | Dashboard, daftar workspace, detail langganan, invoice platform, dan tinjauan permintaan khusus pengguna ber-flag admin | Selesai |
| Aktivasi manual | Admin mengubah paket/periode/status atau menandai invoice lunas; periode langganan diperpanjang otomatis | Selesai |
| Kedaluwarsa langganan | Command `subscriptions:sync` dijadwalkan harian 00:30 untuk mengakhiri masa coba dan periode berbayar | Selesai |
| Admin platform | `php artisan platform:make-admin {email}` dan opsi `--revoke`; middleware `platform` membatasi akses | Selesai |
| Pengaturan workspace | Route `settings.show`/`settings.update` untuk nama workspace dan email penagihan | Selesai |
| Undangan anggota | Undangan via email dengan token sekali pakai, kedaluwarsa 7 hari, dan pembatasan kursi sesuai paket | Selesai |
| Penerimaan undangan | Halaman publik `invitations.show`, penerimaan hanya oleh email yang diundang, tercatat di audit trail | Selesai |
| Manajemen anggota | Pemilik dapat mengubah peran admin/anggota dan mengeluarkan anggota; admin biasa tidak dapat | Selesai |
| Email undangan | Mailable `WorkspaceInvitationMail` + template HTML; kegagalan kirim tidak membatalkan undangan dan tautan tetap dapat disalin | Selesai |
| Halaman legal | Kebijakan privasi, syarat & ketentuan, dan kebijakan pengembalian publik beserta tautan footer | Selesai |
| Pengujian | `BillingFoundationTest` (8), `PlatformAdminTest` (6), `WorkspaceSettingsTest` (12), dan tes halaman legal | Selesai |
| Suite lengkap | 396 test / 1.815 assertion lulus setelah slice penjualan P2 | Selesai |
| Gaya kode & view | Pint lolos; `artisan view:cache` berhasil | Selesai |
| Production ready | Belum diklaim: SMTP nyata, staging, audit visual/aksesibilitas, dan tinjauan hukum masih terbuka | Belum |

## Checklist P1 — link publik, email, portal klien, ekspor/impor data, monitoring

P1 pertama berfokus pada kebutuhan klien: melihat dan menerima invoice tanpa akun. Pengiriman email
tetap bergantung pada SMTP produksi; driver lokal hanya menulis ke log.

| Item | Bukti | Status |
| --- | --- | --- |
| Token publik | Kolom `invoices.public_token` unik 64 karakter, dibuat saat invoice diterbitkan; backfill invoice non-draf lama | Selesai |
| Halaman publik | `GET /invoice/{token}` menampilkan invoice, klien, item, total, dan sisa tagihan tanpa login | Selesai |
| PDF publik | `GET /invoice/{token}/pdf` mengunduh PDF dengan token yang sama | Selesai |
| Penolakan akses | Draf, invoice terhapus, dan token tak dikenal menghasilkan `404`; respons memakai `no-store`, `no-referrer`, `noindex` | Selesai |
| Isolasi token | Pencarian melewati scope workspace tanpa melepas soft delete sehingga data workspace lain tidak ikut terbaca | Selesai |
| Kirim email | `POST invoices/{invoice}/send` memakai `client_email` atau email eksplisit; mailable `InvoiceMail` dan template HTML | Selesai |
| Audit pengiriman | Entri `invoice.sent` mencatat penerima | Selesai |
| UI bagikan | Kartu "Bagikan ke klien" berisi tautan, salin, buka, PDF publik, dan formulir kirim | Selesai |
| Otorisasi | Hanya pemilik/admin yang dapat mengirim; anggota tetap dapat melihat dan mengunduh PDF | Selesai |
| Throttle | Halaman/PDF publik `60/menit`; aksi kirim `10/menit` | Selesai |
| Pengujian | `InvoiceSharingTest` (15 test, 49 assertion) | Selesai |
| Pengingat otomatis | Command `invoices:send-reminders` dijadwalkan harian 08:00; jendela H-3, hari-H, dan setiap 7 hari saat lewat tempo | Selesai |
| Idempotensi pengingat | Kolom `last_reminder_at`/`reminder_count`; pengingat tidak dikirim dua kali pada hari yang sama | Selesai |
| Email pengingat | `InvoiceReminderMail` + template `emails.invoice-reminder` memakai tautan publik yang sama | Selesai |
| Konfigurasi pengingat | `config/invoices.php` dengan env `INVOICE_REMINDERS_ENABLED`, `INVOICE_REMINDER_DAYS_BEFORE`, `INVOICE_REMINDER_OVERDUE_INTERVAL_DAYS` | Selesai |
| Audit pengingat | Entri `invoice.reminder_sent` berisi penerima dan jenis pengingat | Selesai |
| Pengujian pengingat | `InvoiceReminderTest` (11 test, 33 assertion) | Selesai |
| Token portal klien | Kolom `clients.portal_token` unik 64 karakter, dibuat saat portal diaktifkan dan dapat dirotasi | Selesai |
| Halaman portal | `GET /portal/{token}` menampilkan ringkasan dan daftar invoice klien tanpa login | Selesai |
| Isolasi portal | Hanya invoice dengan `public_token` pada workspace dan klien yang sama; draf, invoice terhapus, klien lain, dan workspace lain dikecualikan | Selesai |
| UI portal | Kartu "Portal klien" di detail klien dengan tautan, salin, buka, aktifkan, dan perbarui tautan | Selesai |
| Otorisasi portal | Hanya pemilik/admin yang dapat mengaktifkan atau merotasi portal | Selesai |
| Audit portal | Entri `client.portal_enabled` dan `client.portal_rotated` | Selesai |
| Pengujian portal | `ClientPortalTest` (14 test, 57 assertion) | Selesai |
| Ekspor CSV | `GET /exports/clients`, `/exports/projects`, `/exports/invoices` dengan streaming, BOM UTF-8, dan `throttle:10,1` | Selesai |
| Proteksi formula | Sel CSV yang dimulai `=`, `+`, `-`, `@`, tab, atau CR diberi awalan `'` | Selesai |
| UI ekspor | Kartu "Ekspor data" di halaman pengaturan workspace | Selesai |
| Otorisasi ekspor | Hanya pemilik/admin melalui `WorkspacePolicy@update`; anggota mendapat `403` | Selesai |
| Audit ekspor | Entri `data.exported` berisi jenis data dan jumlah baris | Selesai |
| Pengujian ekspor | `DataExportTest` (8 test, 32 assertion) | Selesai |
| Impor klien CSV | `GET/POST /clients/import` + template, parsing koma/titik koma, validasi per baris, insert transaksional | Selesai |
| Batas impor | Maksimal 2 MB/1.000 baris; email unik per workspace; kapasitas paket dicek sebelum insert | Selesai |
| Otorisasi impor | Hanya pemilik/admin melalui `ClientPolicy@import`; anggota mendapat `403` | Selesai |
| Audit impor | Entri `clients.imported` berisi jumlah klien | Selesai |
| Pengujian impor | `ClientImportTest` (11 test, 38 assertion) | Selesai |
| Health check | `GET /health` minimal 200/503 dan command `app:health-check` dengan opsi `--json` | Selesai |
| Pemeriksaan kritis | Database, cache, dan penyimpanan diuji baca/tulis; kegagalan kritis membuat probe `503` | Selesai |
| Pemeriksaan lanjutan | Backlog antrean dan heartbeat scheduler; tidak memengaruhi probe publik | Selesai |
| Heartbeat scheduler | Command `app:heartbeat` dijadwalkan setiap lima menit; batas umur default 90 menit | Selesai |
| Konfigurasi monitoring | `MONITORING_HEARTBEAT_MAX_AGE_MINUTES` dan `MONITORING_QUEUE_BACKLOG_THRESHOLD` | Selesai |
| Pengujian monitoring | `HealthCheckTest` (10 test, 18 assertion) | Selesai |
| Impor proyek CSV | `GET/POST /projects/import` + template, klien via email/nama, status & tanggal fleksibel, insert transaksional | Selesai |
| Batas impor proyek | Maksimal 2 MB/1.000 baris; klien harus berada di workspace aktif; kapasitas paket dicek sebelum insert | Selesai |
| Otorisasi impor proyek | Hanya pemilik/admin melalui `ProjectPolicy@import`; anggota mendapat `403` | Selesai |
| Audit impor proyek | Entri `projects.imported` berisi jumlah proyek | Selesai |
| Pengujian impor proyek | `ProjectImportTest` (11 test, 38 assertion) | Selesai |
| Impor invoice CSV | `GET/POST /invoices/import` + template; satu baris = satu invoice draf dengan satu item | Selesai |
| Batas impor invoice | Maksimal 2 MB/1.000 baris; klien harus ada di workspace aktif; kuota invoice bulanan dicek sebelum insert | Selesai |
| Otorisasi impor invoice | Hanya pemilik/admin melalui `InvoicePolicy@import`; anggota mendapat `403` | Selesai |
| Keamanan impor invoice | Invoice hasil impor selalu draf, tanpa penerbitan, pembayaran, atau `public_token` | Selesai |
| Audit impor invoice | Entri `invoices.imported` berisi jumlah invoice, ditambah `invoice.created` per baris | Selesai |
| Pengujian impor invoice | `InvoiceImportTest` (14 test, 68 assertion) | Selesai |
| Helper impor bersama | `ClientMatcher` dan `CsvDate` dipakai impor klien/proyek/invoice; `CreateDraftInvoiceAction` + `InvoiceWriter` dipakai form dan impor invoice | Selesai |
| SMTP nyata | Belum diuji; email invoice dan pengingat baru terverifikasi lewat `Mail::fake()` dan driver `log` | Belum |

## Checklist P2 — produk, stok & penjualan

P2 mencakup master data produk, ledger stok, dan modul penjualan append-only. Penjualan membekukan
harga katalog, mengurangi stok produk yang dilacak, dan dapat diubah menjadi satu invoice draf.

| Item | Bukti | Status |
| --- | --- | --- |
| Tabel produk | Migrasi `products` dengan `workspace_id`, SKU unik per workspace, tipe, satuan, harga, harga modal, `track_stock`, `stock_quantity`, status aktif, dan soft delete | Selesai |
| Tabel ledger stok | Migrasi `stock_movements` append-only dengan kuantitas bertanda, `stock_before`/`stock_after`, catatan, referensi polimorfik, dan `created_by` | Selesai |
| Tipe produk | Enum `ProductType` (`product`, `service`) dan `StockMovementType` (`in`, `out`, `adjustment`) | Selesai |
| CRUD produk | Index dengan pencarian/filter tipe/status, create, edit, detail, dan soft delete | Selesai |
| Stok awal | Produk baru selalu dibuat dengan stok `0.000`; stok awal dicatat lewat pergerakan "Stok masuk" | Selesai |
| Pergerakan stok | `RecordStockMovementAction` mengunci baris produk, menghitung delta dengan `Money`, menulis ledger, dan menolak stok negatif | Selesai |
| Aturan jasa | Jasa tidak memiliki stok; produk berstok tidak dapat diubah menjadi jasa sebelum stoknya 0 | Selesai |
| Aturan hapus | Produk hanya dapat dihapus saat stok 0; produk berstok harus dinonaktifkan agar riwayat tetap utuh | Selesai |
| Otorisasi | Semua anggota dapat melihat/menambah/mengubah produk dan mencatat stok; hapus hanya pemilik/admin via `ProductPolicy@delete` | Selesai |
| Audit | Entri `product.created`, `product.updated`, `product.stock_recorded`, dan `product.deleted` | Selesai |
| Navigasi | Item sidebar "Produk & stok" menggantikan penanda "Inventori" yang sebelumnya terkunci | Selesai |
| Pengujian CRUD | `ProductManagementTest` (10 test) termasuk render halaman, filter tipe, dan SKU opsional | Selesai |
| Pengujian stok | `StockMovementTest` (12 test) untuk masuk/keluar/koreksi, stok negatif, nol, jasa, anggota, audit, dan ledger | Selesai |
| Pengujian isolasi | `ProductIsolationTest` (7 test) untuk detail/edit/update/hapus/stok lintas workspace dan scope fail-closed | Selesai |
| Pengujian policy | `ProductPolicyTest` (6 test) untuk owner, admin, anggota, outsider, produk asing, dan tanpa konteks | Selesai |
| Throttle stok | Endpoint `POST products/{product}/stock` dibatasi `30/menit` | Selesai |
| Suite lengkap | 396 test / 1.815 assertion lulus setelah slice penjualan P2 | Selesai |
| Tabel penjualan | Migrasi `sales` (klien/invoice opsional, `sale_number`, tanggal, total desimal) dan `sale_items` (snapshot produk/satuan/harga) | Selesai |
| Nomor penjualan | `SaleNumberGenerator` menghasilkan `SAL/{YYYYMM}/{seq}` per workspace dengan counter terkunci | Selesai |
| Pencatatan penjualan | `CreateSaleAction` memvalidasi produk aktif milik workspace, membekukan item, menghitung total, dan mengurangi stok dalam satu transaksi | Selesai |
| Pengurangan stok | Penjualan produk berstok menulis `stock_movements` tipe `out` dengan referensi polimorfik ke penjualan; jasa tidak menggerakkan stok | Selesai |
| Logika uang bersama | `DocumentTotals` dipakai invoice dan penjualan; `InvoiceTotals` mendelegasikan ke helper yang sama | Selesai |
| Tautan invoice | `CreateInvoiceFromSaleAction` membuat satu invoice draf, mewajibkan klien, mengecek kuota bulanan, dan menolak invoice kedua | Selesai |
| Otorisasi | Semua anggota dapat melihat/mencatat penjualan; buat invoice hanya owner/admin via `SalePolicy@invoice` | Selesai |
| Audit | Entri `sale.created` dan `sale.invoiced` | Selesai |
| Navigasi | Item sidebar "Penjualan" mengarah ke `sales.index` (sebelumnya "Segera") | Selesai |
| Throttle invoice | `POST sales/{sale}/invoice` dibatasi `10/menit` | Selesai |
| Pengujian penjualan | `SaleManagementTest` (14 test) untuk pencatatan, penomoran, stok, jasa, stok kurang, duplikat, produk/klien asing, uang eksak, dan konversi invoice | Selesai |
| Pengujian isolasi | `SaleIsolationTest` (6 test) untuk detail/invoice/void/daftar lintas workspace, produk & klien asing, dan scope fail-closed | Selesai |
| Pengujian policy | `Policies/SalePolicyTest` (9 test) untuk owner, admin, anggota, outsider, penjualan asing, tanpa konteks, invoice ganda, retur, dan void | Selesai |

## Checklist P3 — keuangan operasional & kontrol penjualan

P3 melengkapi sisi biaya dan laba setelah P2 menambahkan penjualan, lalu menangani koreksi
penjualan. Slice pengeluaran, laporan laba sadar retur, retur parsial, ekspor laporan, dan void
penjualan tanpa invoice sudah selesai.

### Slice 1 — pengeluaran

| Item | Bukti | Status |
| --- | --- | --- |
| Tabel pengeluaran | Migrasi `expenses` dengan kategori, deskripsi, jumlah `decimal(18,2)`, tanggal, catatan, `created_by`, soft delete, dan indeks tanggal/kategori | Selesai |
| Enum kategori | `ExpenseCategory`: operasional, pemasaran, gaji, sewa, utilitas, pajak, lain-lain, lengkap dengan label dan tone badge | Selesai |
| Model & factory | `Expense` ber-scope workspace, relasi `workspace`/`creator`, cast decimal dan tanggal; `ExpenseFactory` dengan state `forCategory()` | Selesai |
| CRUD & filter | Index dengan pencarian, filter kategori, dan filter bulan; create, edit, detail, dan soft delete | Selesai |
| Validasi | Jumlah positif maksimal dua desimal, tanggal tidak melewati hari ini, kategori valid, catatan opsional | Selesai |
| Otorisasi | Semua anggota melihat; tambah/ubah/hapus hanya owner/admin via `ExpensePolicy` | Selesai |
| Audit | Entri `expense.created`, `expense.updated`, dan `expense.deleted` | Selesai |
| Navigasi | Item sidebar "Pengeluaran" dan halaman ringkasan pengeluaran | Selesai |
| Pengujian perilaku | `ExpenseManagementTest` (8 test) untuk pencatatan, validasi jumlah/tanggal/kategori, update, soft delete, filter, render halaman, dan anggota | Selesai |
| Pengujian isolasi | `ExpenseIsolationTest` (6 test) untuk detail/edit/update/hapus/daftar lintas workspace dan scope fail-closed | Selesai |
| Pengujian policy | `Policies/ExpensePolicyTest` (6 test) untuk owner, admin, anggota, outsider, pengeluaran asing, dan tanpa konteks | Selesai |

### Slice 2 — laporan laba & margin

| Item | Bukti | Status |
| --- | --- | --- |
| Snapshot modal | Migrasi `sale_items.cost_price`; `CreateSaleAction` menyalin `products.cost_price` saat penjualan dibuat | Selesai |
| Basis pendapatan | `WorkspaceMetrics::paidInvoiceRevenue()` menghitung invoice lunas pada tanggal pembayaran terakhir; invoice sebagian/terbit tidak dihitung | Selesai |
| Laba bersih | `profitSummary()` mengurangi pendapatan kas dengan pengeluaran periode memakai `Money` | Selesai |
| HPP & margin kotor | `costOfGoodsSold()` menjumlahkan kuantitas × snapshot `cost_price` dari penjualan tertaut invoice lunas; margin dihitung dari laba kotor dibagi pendapatan | Selesai |
| Disclosure modal | Item tanpa snapshot modal dihitung Rp 0 dan jumlahnya ditampilkan sebagai peringatan di laporan | Selesai |
| Breakdown pengeluaran | `expensesByCategory()` menyajikan total per kategori pada periode terpilih | Selesai |
| UI laporan | Bagian "Laba & margin" dan tabel pengeluaran per kategori di `/reports` | Selesai |
| UI dashboard | Strip pendapatan kas, pengeluaran, dan laba bersih di dashboard | Selesai |
| Pengujian | `ProfitReportTest` (8 test) untuk basis kas, snapshot HPP, modal kosong, laba negatif, breakdown, isolasi tenant, dashboard, dan batas periode | Selesai |

### Slice 3 — retur penjualan parsial

| Item | Bukti | Status |
| --- | --- | --- |
| Tabel retur | Migrasi `sale_return_sequences`, `sale_returns`, dan `sale_return_items` dengan snapshot item, nilai retur, dan nomor `RET/YYYYMM/seq` | Selesai |
| Model & relasi | `SaleReturn`, `SaleReturnItem`, `SaleReturnSequence`; relasi `Sale::returns()`, `SaleItem::returnItems()`, `Workspace::saleReturns()` | Selesai |
| Aksi retur | `RecordSaleReturnAction` memvalidasi sisa kuantitas, menyimpan snapshot, mengembalikan stok via `RecordStockMovementAction` tipe `in`, dan menulis audit `sale_return.created` | Selesai |
| Otorisasi | `SalePolicy@recordReturn` untuk semua anggota; `SaleReturnPolicy` membatasi tampilan ke anggota workspace | Selesai |
| UI retur | Form checkbox/kuantitas per item, halaman detail retur, daftar retur di halaman penjualan, dan empty state saat semua item sudah diretur | Selesai |
| Refund manual | Refund tidak otomatis; halaman retur mengingatkan pencatatan pengeluaran terpisah | Selesai |
| Pengujian perilaku | `SaleReturnTest` (7 test) untuk retur parsial, batas sisa, item asing, jasa tanpa stok, anggota, render halaman, dan isolasi lintas workspace | Selesai |
| Pengujian policy | `Policies/SaleReturnPolicyTest` (6 test) untuk owner, admin, anggota, outsider, retur asing, dan tanpa konteks; `SalePolicyTest` diperluas untuk `recordReturn` | Selesai |

### Slice 4 — laporan laba sadar retur

| Item | Bukti | Status |
| --- | --- | --- |
| Nilai retur | `returnsImpact()` menjumlahkan retur pada `return_date` yang penjualannya tertaut invoice lunas, memakai scope workspace | Selesai |
| Pendapatan bersih | `profitSummary()['revenue']` = pendapatan kas − retur pada invoice lunas; `paid_revenue` dan `returns` tetap tersedia untuk rincian | Selesai |
| HPP retur | HPP neto mengurangi `quantity × cost_price` snapshot item retur sehingga laba kotor tidak menghitung barang yang dikembalikan | Selesai |
| Retur dikecualikan | Retur pada invoice belum lunas/penjualan tanpa invoice tidak mengurangi pendapatan, tetapi jumlah dan nilainya dilaporkan | Selesai |
| Disclosure modal retur | Item retur tanpa snapshot modal dihitung Rp 0 dan jumlahnya ditampilkan sebagai peringatan | Selesai |
| UI laporan | Kartu pendapatan bersih dan retur, peringatan snapshot modal retur, serta disclosure retur yang dikecualikan | Selesai |
| UI dashboard | Empat kartu ringkas: pendapatan bersih, retur, pengeluaran, dan laba bersih | Selesai |
| Pengujian | `ProfitReportTest` (4 test baru, total 12) untuk pengurangan retur/HPP, retur invoice belum lunas, retur di luar periode, dan modal retur kosong | Selesai |

### Slice 5 — ekspor laporan CSV/PDF

| Item | Bukti | Status |
| --- | --- | --- |
| Otorisasi ekspor | `WorkspaceRole::canExportReports()` membatasi unduhan ke owner/admin; anggota mendapat `403` walau tetap dapat melihat laporan | Selesai |
| Route & throttle | `GET /reports/export/csv` dan `/reports/export/pdf` memakai `throttle:10,1` | Selesai |
| CSV | `ReportExportController@csv` memakai `CsvExporter` dengan kolom `Bagian, Label, Nilai` untuk metadata, ringkasan laba, pengeluaran per kategori, dan disclosure | Selesai |
| PDF | `ReportExportController@pdf` merender `pdf.report` via Dompdf A4 dengan angka `Formatter::rupiah` | Selesai |
| Filter periode | Kedua ekspor memakai `ReportPeriod::fromRequest()` dan nama file menyertakan kunci periode atau rentang `Ymd-Ymd` untuk periode khusus | Selesai |
| Isolasi workspace | Query tetap memakai scope workspace aktif; data tenant lain tidak ikut | Selesai |
| Audit | Setiap unduhan menulis `report.exported` berisi `type`, `period`, `from`, dan `to` | Selesai |
| UI | Tombol "Unduh CSV"/"Unduh PDF" di halaman laporan hanya tampil untuk owner/admin dan membawa query periode aktif | Selesai |
| Pengujian | `ReportExportTest` (7 test) dan `ReportsPageTest` diperluas untuk isi, filter, isolasi, peran, tamu, audit, dan visibilitas tombol | Selesai |

### Slice 6 — void penjualan tanpa invoice

| Item | Bukti | Status |
| --- | --- | --- |
| Skema void | Migrasi `sales.voided_at`, `voided_by`, dan `void_reason`; nomor, item, dan total tidak berubah | Selesai |
| Aksi void | `VoidSaleAction` mengunci penjualan, menolak void ganda/invoice/retur, mengembalikan stok terlacak lewat ledger `in`, dan menulis audit `sale.voided` | Selesai |
| Otorisasi | `SalePolicy@void` dan `WorkspaceRole::canVoidSales()` membatasi ke owner/admin; anggota mendapat `403` | Selesai |
| Penutupan dokumen | Penjualan void tidak dapat dibuatkan invoice, diretur lagi, atau di-void ulang | Selesai |
| UI | Badge/tanda Void di daftar dan detail, banner alasan/tanggal/aktor, serta form void dengan alasan wajib | Selesai |
| Daftar aktif | Statistik penjualan mengecualikan dokumen void; daftar tetap menampilkan riwayat dengan badge | Selesai |
| Pengujian | `SaleVoidTest` (8 test) untuk stok, alasan wajib, invoice, retur, anggota, jasa, void ganda, dan render halaman | Selesai |
| Pengujian policy & isolasi | `SalePolicyTest` diperluas untuk `void`; `SaleIsolationTest` menambah void lintas workspace `404` | Selesai |

### Slice berikutnya (belum dikerjakan)

| Item | Rencana | Status |
| --- | --- | --- |
| Edit/hapus penjualan | Perubahan penjualan setelah dicatat tidak direncanakan; gunakan void atau retur | Belum |

## Checklist P4 — keamanan akun (2FA)

P4 menambahkan autentikasi dua faktor TOTP untuk semua akun. Login tetap memakai email dan kata
sandi, lalu meminta kode dari aplikasi autentikator.

| Item | Bukti | Status |
| --- | --- | --- |
| Dependensi | `pragmarx/google2fa` 9.1 dan `bacon/bacon-qr-code` 3.1 untuk TOTP dan QR SVG lokal | Selesai |
| Penyimpanan | Kolom `users.two_factor_secret`, `two_factor_recovery_codes`, dan `two_factor_confirmed_at`; secret dan kode memakai cast `encrypted` dan disembunyikan dari serialisasi | Selesai |
| Aktivasi | Halaman `/account/security` menampilkan QR dan secret manual, lalu mengonfirmasi kode 6 digit sebelum 2FA aktif | Selesai |
| Kode pemulihan | Delapan kode sekali pakai ditampilkan sekali, dapat dibuat ulang dengan kata sandi, dan dikonsumsi saat dipakai | Selesai |
| Login dua langkah | `TwoFactorChallengeController` menahan login sampai kode valid; sesi diregenerasi setelah verifikasi | Selesai |
| Rate limit | Maksimal lima percobaan kode per akun/IP per menit, ditambah `throttle:10,1` pada route | Selesai |
| Penonaktifan | Wajib kata sandi saat ini; secret dan kode pemulihan dihapus | Selesai |
| Audit | `auth.two_factor_enabled`, `auth.two_factor_disabled`, dan `auth.two_factor_recovery_codes_regenerated` | Selesai |
| Redirect aman | `SafeRedirect` menolak URL absolut, `//host`, backslash, dan karakter kontrol | Selesai |
| Pengujian | `TwoFactorAuthenticationTest` (10 test) untuk aktivasi, login, kode pemulihan, rate limit, regenerasi, penonaktifan, enkripsi, dan redirect | Selesai |

## Penyempurnaan pasca-P4 — tugas lintas proyek & transfer kepemilikan

### Daftar tugas lintas proyek

Halaman `/tasks` merangkum tugas dari seluruh proyek di workspace aktif tanpa membuat modul baru.

| Item | Bukti | Status |
| --- | --- | --- |
| Daftar global | `TaskController@index` memuat tugas lintas proyek dengan eager load proyek dan penanggung jawab, urut prioritas lalu tenggat, dan paginasi 20 baris | Selesai |
| Pencarian & filter | `?q=` (judul/deskripsi), `?status=`, `?priority=`, `?assignee_id=`, `?project_id=`, dan `?due=overdue|today|upcoming|none` | Selesai |
| Statistik | Kartu tugas belum selesai, lewat tenggat, jatuh tempo hari ini, dan selesai; semuanya dari workspace aktif | Selesai |
| Navigasi | Item sidebar "Tugas" di grup Ruang kerja; detail proyek tetap menjadi tempat menambah tugas | Selesai |
| Isolasi | Global scope workspace dan `TaskPolicy@viewAny`; tugas workspace lain tidak muncul dan anggota tetap dapat melihat | Selesai |
| UI | Baris tugas menampilkan proyek, prioritas, status, penanggung jawab, tenggat (penanda lewat tenggat), dan tautan edit; empty state membedakan filter kosong dan workspace tanpa tugas | Selesai |
| Pengujian | `TaskIndexTest` (8 test) untuk daftar lintas proyek, pencarian, filter status/prioritas/penanggung jawab/proyek/tenggat, statistik, anggota, dan isolasi | Selesai |

### Transfer kepemilikan workspace

Owner dapat memindahkan kepemilikan workspace ke anggota lain lewat halaman Pengaturan.

| Item | Bukti | Status |
| --- | --- | --- |
| Aksi | `TransferWorkspaceOwnershipAction` mengunci workspace, memvalidasi owner dan target anggota, lalu memindahkan `owner_id` serta peran pivot dalam satu transaksi | Selesai |
| Peran | Pemilik baru menjadi `owner`; pemilik lama otomatis menjadi `admin` agar workspace tetap memiliki pengelola | Selesai |
| Otorisasi | `WorkspacePolicy@transferOwnership` hanya mengizinkan owner; admin, anggota, dan outsider ditolak | Selesai |
| Konfirmasi | Form mewajibkan pilih anggota dan kata sandi saat ini (`current_password`) sebelum transfer | Selesai |
| Audit | `workspace.ownership_transferred` mencatat pemilik lama dan baru beserta nama | Selesai |
| UI | Kartu "Transfer kepemilikan" hanya tampil untuk owner yang memiliki anggota lain, dengan peringatan dan konfirmasi | Selesai |
| Batas | Target harus anggota workspace aktif; transfer ke diri sendiri dan anggota workspace lain ditolak | Selesai |
| Pengujian | `WorkspaceOwnershipTransferTest` (9 test) untuk transfer, kata sandi salah, admin, target asing, diri sendiri, transfer balik, UI, owner tunggal, dan isolasi | Selesai |

## Verifikasi terakhir

Dijalankan pada 8 Desember 2026 (setelah void penjualan, tugas lintas proyek, dan transfer kepemilikan):

```text
D:\tools\php84\php.exe artisan test --compact
→ 489 test, 489 passed, 2.358 assertions, ±430 detik

D:\tools\php84\php.exe vendor\bin\pint --dirty --format agent
→ passed

D:\tools\php84\php.exe artisan view:cache
→ Blade templates cached successfully

npm run build
→ vite build berhasil
```

Fase 7 menambahkan regression test untuk setiap bug yang diperbaiki. Audit statis layout/komponen
bersama sudah dijalankan: fokus drawer mobile, `aria-describedby` input/textarea, label progress, dan
`scope` header tabel diperbaiki serta diuji. Audit visual screenshot responsif, kontras nyata, dan
pembaca layar manual **belum** dijalankan menyeluruh.

## Yang belum ada

- Payment gateway otomatis, proration, dan penagihan berulang otomatis (P0 masih manual).
- Trial Pro otomatis: `BILLING_TRIAL_DAYS` default `0` sampai durasi masa coba disetujui.
- Penyuntingan/penghapusan penjualan (void untuk penjualan tanpa invoice/retur dan retur parsial
  tersedia).
- Laporan terjadwal (email berkala) belum tersedia; ekspor laporan CSV/PDF sudah manual.
- Dependensi antar tugas, komentar, dan lampiran (daftar tugas lintas proyek sudah tersedia).
- Diskon per invoice, pajak bertingkat, dan multi-mata uang.
- Manajemen sesi per perangkat dan alur perubahan email.
- CI workflow sudah disiapkan di `.github/workflows/ci.yml` tetapi belum pernah dijalankan; remote
  GitHub dan environment staging/produksi otomatis belum ada.
- Audit keamanan formal, uji beban, dan pengujian penetrasi.
- Audit visual responsif/aksesibilitas manual menyeluruh dan uji pembaca layar.

## Risiko dan catatan

1. **Toolchain tidak ada di `PATH`.** `php`, `composer`, `git`, dan `mysql` harus dipanggil
   dengan path lengkap. Jika lupa, perintah akan memakai PHP 8.2 XAMPP dan gagal.
2. **MySQL tidak berjalan otomatis.** Setelah reboot, jalankan `mysqld` manual.
3. **Isolasi tenant bergantung pada scope dan policy.** Jangan memakai
   `withoutGlobalScopes()` di jalur request tanpa alasan dan test eksplisit.
4. **Urutan middleware penting.** `workspace` harus berjalan sebelum `SubstituteBindings`;
   jika tidak, record milik workspace aktif sendiri akan menghasilkan `404`.
5. **Transfer kepemilikan tersedia lewat UI.** Pemilik dapat memindahkan status pemilik ke anggota
   lain di halaman Pengaturan dengan konfirmasi kata sandi; pemilik lama menjadi admin.
6. **Registrasi memakai throttle 10/menit.** Ini bukan proteksi bot menyeluruh; pertimbangkan
   verifikasi tambahan bila workspace publik dibuka.
7. **Reset sandi tidak mencabut sesi lain.** Perlu kebijakan sesi tambahan untuk produksi.
8. **Timezone harus konsisten.** `APP_TIMEZONE` default `Asia/Jakarta`; jika server atau laporan
   memakai zona lain, tanggal jatuh tempo/pembayaran dapat bergeser. Set eksplisit di `.env`.
9. **Identitas Git lokal.** Commit memakai identitas lokal proyek; ganti sebelum mendorong.
10. **Belum ada remote.** Repository masih lokal di `D:\usahaflow`; workflow CI sudah disiapkan
    tetapi belum pernah dijalankan.
11. **Email lokal memakai driver `log`.** Undangan dan email verifikasi hanya masuk log. Produksi
    wajib memakai SMTP nyata dan diverifikasi sebelum peluncuran komersial.
12. **Billing masih manual.** Aktivasi paket berbayar bergantung pada admin platform; tidak ada
    rekonsiliasi pembayaran otomatis sampai payment gateway ditambahkan.
13. **Harga dan masa coba belum final.** Pro Rp 99.000/bulan dan Rp 990.000/tahun masih usulan;
    `BILLING_TRIAL_DAYS` default `0` karena durasi trial belum disetujui.
14. **Halaman legal adalah draf.** Syarat, pengembalian, dan privasi perlu tinjauan penasihat hukum
    sebelum peluncuran komersial.
15. **Nominal uang wajib lewat `App\Support\Money`.** Jangan menjumlahkan kolom decimal dengan
    operator PHP biasa; hasil cast Eloquent berupa string dan harus diproses bcmath.
16. **Scope tenant dan soft delete berbeda.** Untuk melewati scope workspace, gunakan
    `withoutGlobalScope(WorkspaceScope::class)`, bukan `withoutGlobalScopes()`, agar pembayaran
    yang sudah di-soft-delete tidak ikut terhitung.
17. **Audit trail append-only.** Jangan menambah update/delete pada `audit_logs`; koreksi
    dilakukan dengan entri baru.
18. **Dua semantik angka laporan.** Pendapatan dan peringkat mengikuti periode, sedangkan piutang,
    jatuh tempo, klien, dan proyek adalah kondisi saat ini. Jangan mencampur keduanya tanpa
    menjelaskan label di UI.
19. **Tren bulanan memakai `DATE_FORMAT` MySQL.** Jika database diganti, query agregasi di
    `WorkspaceMetrics::revenueByMonth()` perlu disesuaikan.
20. **CSP masih mengizinkan inline script/style.** Jangan menambah skrip eksternal tanpa
    memperbarui kebijakan; CSP ketat memerlukan nonce/hash.
21. **Kursi dihitung dari anggota dan undangan menunggu.** Batalkan undangan untuk mengosongkan
    kursi; jangan menghitung ulang kursi hanya dari pivot `workspace_user`.
22. **Tautan invoice publik adalah kredensial.** Siapa pun yang memegang token 64 karakter dapat
    melihat invoice tersebut. Jangan mencatat token di log, tiket dukungan, atau analitik; gunakan
    entri audit `invoice.sent` untuk melacak pengiriman.
23. **Email invoice belum teruji di SMTP nyata.** `InvoiceMail` dan `InvoiceReminderMail` baru
    diverifikasi lewat `Mail::fake()` dan driver `log`; kegagalan kirim dikembalikan sebagai error
    (untuk kirim manual) atau dicatat tanpa menandai invoice (untuk command pengingat).
24. **Pengingat memakai jendela tetap.** Jika scheduler tidak berjalan pada hari H-3/hari-H,
    pengingat sebelum jatuh tempo untuk siklus itu terlewat; pengingat lewat tempo berikutnya
    baru dikirim pada kelipatan interval. Jalankan `php artisan schedule:work` atau cron
    `schedule:run` di produksi dan pantau log command.
25. **Tautan portal klien juga kredensial.** Satu token 64 karakter membuka riwayat invoice satu
    klien. Jangan mencatat token di log, tiket dukungan, atau analitik; gunakan tombol "Perbarui
    tautan" untuk mencabut tautan lama. Portal belum dikirim otomatis lewat email, jadi bagikan
    tautannya secara manual dari halaman klien.
26. **Ekspor CSV berisi data sensitif.** Hanya owner/admin yang dapat mengunduh, setiap ekspor
    dicatat sebagai `data.exported`, dan sel yang terlihat seperti formula dinetralkan. Ekspor
    laporan CSV/PDF memakai aturan owner/admin yang sama dan dicatat sebagai `report.exported`.
    File hasil ekspor tidak dienkripsi; simpan dan bagikan secara aman, lalu hapus bila tidak
    diperlukan.
27. **Impor klien bersifat all-or-nothing.** Satu baris tidak valid membatalkan seluruh file dan
    tidak ada data yang ditulis. Tidak ada mode "lewati baris" atau penggabungan otomatis; pengguna
    harus memperbaiki file lalu mengunggah ulang. Email kosong diperbolehkan, tetapi email yang
    sudah ada di workspace (termasuk klien soft-deleted) ditolak.
28. **Monitoring bukan pengganti observabilitas penuh.** `/health` hanya memeriksa database, cache,
    dan penyimpanan; backlog antrean serta heartbeat scheduler hanya terlihat lewat
    `app:health-check`. Jalankan command itu dari cron/monitor eksternal dan kirim alert bila gagal.
    Heartbeat menandai scheduler hidup, bukan bahwa setiap command terjadwal berhasil.
29. **Impor proyek juga all-or-nothing.** Klien dicocokkan lewat email lebih dulu, lalu nama yang
    harus unik di workspace; email klien dari workspace lain atau nama yang ambigu membatalkan
    seluruh file. Status menerima nilai enum dan label Indonesia, sedangkan tanggal menerima
    `YYYY-MM-DD` atau `DD/MM/YYYY`. Tidak ada pembuatan klien otomatis dari file impor.
30. **Impor invoice hanya membuat draf.** Setiap baris menjadi satu invoice dengan satu item; impor
    tidak menerbitkan invoice, tidak mencatat pembayaran, dan tidak membuat `public_token`. Klien
    harus sudah ada, jatuh tempo tidak boleh sebelum hari ini, dan kuota invoice bulanan paket aktif
    dicek sebelum insert. Invoice hasil impor harus diperiksa lalu diterbitkan manual.
31. **Stok adalah ledger append-only.** Perubahan stok hanya boleh lewat
    `RecordStockMovementAction` yang mengunci baris produk dan menulis `stock_movements`; jangan
    memperbarui `products.stock_quantity` langsung. Stok tidak boleh negatif, jasa tidak boleh
    memiliki stok, dan produk berstok tidak dapat dihapus atau diubah menjadi jasa sebelum stok 0.
    Hitungan stok memakai `Money` dengan skala 3, bukan operator PHP biasa.
32. **Penjualan bersifat append-only.** Harga dan satuan dibekukan dari katalog saat pencatatan;
    jangan mengubah item penjualan setelah tersimpan. Pengurangan stok hanya lewat
    `RecordStockMovementAction` yang dipanggil di dalam transaksi `CreateSaleAction`, sehingga stok
    kurang membatalkan seluruh penjualan. Satu penjualan hanya boleh menjadi satu invoice, dan
    konversi invoice memakai `CreateDraftInvoiceAction` agar aturan uang tetap sama dengan invoice
    manual. Jangan menambah `public_token` pada penjualan.
33. **Void bukan edit atau hapus.** `VoidSaleAction` hanya boleh dipanggil untuk penjualan tanpa
    invoice dan tanpa retur; stok dikembalikan lewat ledger, sedangkan nomor, item, dan total tetap
    utuh. Jangan memperbarui atau menghapus `sale_items` saat void, dan jangan mengizinkan invoice
    atau retur baru setelah penjualan void.
34. **2FA bergantung pada `APP_KEY` dan jam yang sinkron.** Secret TOTP dan kode pemulihan disimpan
    terenkripsi; mengganti `APP_KEY` tanpa re-enkripsi membuat pengguna tidak dapat memverifikasi
    kode. Kode TOTP juga bergantung pada waktu server/perangkat, jadi pastikan sinkronisasi waktu
    dan toleransi satu jendela cukup untuk perangkat pengguna. 2FA bersifat opsional per akun dan
    belum dapat diwajibkan per peran atau workspace.

## Langkah berikutnya

4. Jalankan workflow CI di remote GitHub setelah repository didorong, lalu selesaikan audit visual
   responsif dan aksesibilitas manual (keyboard, fokus, pembaca layar).
5. Jalankan staging deployment nyata dengan SMTP nyata dan verifikasi checklist go-live di
   `DEPLOYMENT.md`.
6. Tinjau halaman legal (privasi, syarat, pengembalian) bersama penasihat hukum dan finalkan harga
   Pro serta durasi masa coba.
7. P3 selesai (pengeluaran, laporan laba sadar retur, retur parsial, ekspor laporan, void
   penjualan tanpa invoice) dan P4 selesai (2FA TOTP). Pekerjaan lanjutan yang belum disetujui:
   edit/hapus penjualan dan payment gateway otomatis.

## Riwayat

Lihat [CHANGELOG.md](CHANGELOG.md).
