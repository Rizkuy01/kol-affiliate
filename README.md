# KOL & Affiliate Management System

Aplikasi web untuk mengelola kerja sama dengan KOL (Key Opinion Leader) dan affiliate: data talent, campaign, kesepakatan kerja sama, pengiriman produk, konten, hingga pembayaran. Satu aplikasi melayani dua area:

- **Area Internal** (`/app`): tim Superadmin, Admin, Finance, dan Management.
- **Portal Talent** (`/portal`): talent memantau kerja sama, pengiriman, konten, dan pembayarannya sendiri. Tampilan diutamakan untuk ponsel.

> Status: dalam pengembangan aktif (target V1.0). Setiap modul dikerjakan di branch `feature/*` masing-masing. Branch terbaru belum di-merge ke `master`, jadi kode paling mutakhir ada di branch fitur terakhir.

## Fitur

| Modul | Status | Ringkasan |
| --- | --- | --- |
| Autentikasi & pengguna | ✅ | Login, reset password, kelola akun internal dan role |
| Master data | ✅ | Ekspedisi, platform, format konten, niche, jenis pembayaran |
| Riwayat aktivitas | ✅ | Jejak perubahan per data (siapa, kapan, apa yang berubah) |
| Talent | ✅ | Profil KOL/affiliate, akun sosial, alamat, data sensitif, undangan ke portal |
| Campaign | ✅ | Periode, tujuan, PIC, status Draft → Berjalan → Selesai/Dibatalkan |
| Kerja sama | ✅ | Kesepakatan per talent, status dengan tunda/lanjut, dokumen kontrak |
| Pengiriman produk | ⏳ | Produk barter dan pelacakan resi melalui API agregator ekspedisi |
| Konten | ⏳ | Deliverable konten dan persetujuannya |
| Pembayaran | ⏳ | Pengajuan, persetujuan, dan bukti pembayaran ke talent |

Semua tabel memakai pagination (10/25/50 baris) dan pencarian global di sisi server.

## Teknologi

- **Backend:** PHP 8.3, Laravel 13, Inertia.js v2
- **Frontend:** React 19, TypeScript (strict), Tailwind CSS v4, komponen shadcn/ui, Ziggy
- **Database:** PostgreSQL (pengembangan/produksi), SQLite in-memory (test)
- **Paket utama:** spatie/laravel-permission (role & hak akses), spatie/laravel-activitylog (riwayat)
- **Test:** Pest 4

## Menjalankan secara lokal

Kebutuhan: PHP 8.3+, Composer, Node.js 22+, dan PostgreSQL (atau SQLite).

```bash
git clone https://github.com/Rizkuy01/kol-affiliate.git
cd kol-affiliate

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`. Contoh PostgreSQL:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kol_affiliate
DB_USERNAME=postgres
DB_PASSWORD=
```

Lalu siapkan database dan jalankan aplikasi:

```bash
php artisan migrate --seed
php artisan storage:link   # agar gambar produk dapat ditampilkan

composer dev   # server, queue, log, dan Vite sekaligus
```

Buka `http://localhost:8000`. Email (undangan portal, reset password) secara bawaan hanya ditulis ke log (`MAIL_MAILER=log`). Atur kredensial SMTP di `.env` jika ingin mengirim email sungguhan.

### Akun demo

Saat `APP_ENV=local`, seeder membuat akun berikut beserta data contoh (talent, campaign, kerja sama). Semua password: `password`.

| Email | Role |
| --- | --- |
| `superadmin@kol.test` | Superadmin |
| `admin@kol.test` | Admin |
| `finance@kol.test` | Finance |
| `management@kol.test` | Management |
| `talent@kol.test` | Talent (Portal) |

Jangan jalankan seeder demo di server produksi.

## Pengembangan

```bash
php artisan test --compact   # seluruh test (Pest)
vendor/bin/pint              # format kode PHP
npm run format               # format kode frontend (Prettier)
npm run lint                 # ESLint
npx tsc --noEmit             # pemeriksaan tipe TypeScript
npm run build                # build aset produksi
```

### Struktur singkat

```
app/Domain/<Modul>/      Model, enum, policy, action, dan aturan bisnis per modul
app/Http/Controllers/    Internal/ (area tim) dan Portal/ (area talent)
resources/js/pages/      Halaman Inertia: internal/, portal/, auth/
resources/js/components/ Komponen UI bersama
routes/                  web.php, internal.php, portal.php, auth.php
tests/Feature/           Test per modul
ref/                     BRD, SRS, design system, dan mockup acuan
```

### Alur branch

- `master` berisi fondasi awal.
- Setiap modul dikerjakan di branch `feature/<modul>` yang bertumpuk dari modul sebelumnya.
- Merge ke `master` dilakukan setelah modul ditinjau.

## Dokumentasi

Kebutuhan bisnis dan sistem ada di folder [`ref/`](ref/README.md): BRD, SRS, design system, dan mockup HTML. Jika ada perbedaan, BRD menjadi acuan utama.
