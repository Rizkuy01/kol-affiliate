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

Saat `APP_ENV=local` (atau server QA dengan `DEMO_DATA=true`), seeder membuat akun berikut beserta data demo bertema **Little Joy Indonesia** (MPASI): produk, campaign lampau/berjalan/mendatang, sekitar 100 kerja sama, pengiriman, konten dengan link Instagram asli, dan pembayaran. Tanggalnya relatif terhadap hari seeding, termasuk deadline dan jatuh tempo sampai 3 bulan ke depan. Nilai acuan produk adalah perkiraan. Semua password: `password`.

| Email | Role |
| --- | --- |
| `superadmin@kol.test` | Superadmin |
| `admin@kol.test` | Admin |
| `finance@kol.test` | Finance |
| `management@kol.test` | Management |
| `talent@kol.test` | Talent (Portal) |

Seeder demo selalu menolak berjalan di production. Isi tema ada di `database/seeders/data/little-joy.php`.

Di server QA, `DEMO_MODE=true` membuat `php artisan app:demo-tick` berjalan setiap pagi pukul 06.30 WIB: beberapa paket diterima, draft dikirim, konten tayang, termin dibayar, dan 1 sampai 2 kerja sama baru dibuat, sehingga data terus bergerak tanpa seeding ulang.

## Server (staging dan production)

Atur `.env` server berikut sebelum QA atau go-live:

| Variabel | Nilai | Alasan |
| --- | --- | --- |
| `APP_ENV` | `staging` atau `production` | |
| `APP_DEBUG` | `false` | Detail error tidak boleh tampil ke pengguna (NFR-SEC-05). |
| `APP_URL` | `https://...` | Seluruh lalu lintas lewat HTTPS (NFR-SEC-01). Bila APP_URL https, aplikasi mengalihkan HTTP ke HTTPS dan membaca `X-Forwarded-Proto` dari reverse proxy. |
| `SESSION_SECURE_COOKIE` | `true` | Cookie sesi hanya dikirim lewat HTTPS (NFR-SEC-04). |
| `MAIL_MAILER` dan `MAIL_*` | SMTP sungguhan | Undangan talent dan reset password harus terkirim. Uji juga folder spam. |
| `LOG_STACK` | `daily` | Log dirotasi harian dan disimpan `LOG_DAILY_DAYS` hari (14). |
| `QUEUE_CONNECTION` | `database` | Email dan notifikasi dikirim lewat queue. |
| `DEMO_DATA` | `true` hanya di server QA | Mengisi data demo. Production selalu menolak. |

Lalu jalankan proses latar belakang:

```bash
# Cron (setiap menit): pengingat, retensi notifikasi, backup
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1

# Queue worker, dijaga Supervisor agar hidup kembali bila berhenti (NFR-AVL-07)
php artisan queue:work --tries=3 --max-time=3600
```

Periksa kesiapan server dengan:

```bash
php artisan app:cek-konfigurasi
```

Perintah ini memeriksa mode debug, HTTPS, cookie sesi, email, queue worker, scheduler, log harian, enkripsi dan lokasi backup, serta koneksi database. Hasilnya LOLOS, PERINGATAN, atau GAGAL, dan perintah keluar dengan kode 1 bila ada yang gagal.

## Backup dan pemulihan

Backup berjalan otomatis lewat scheduler (`spatie/laravel-backup`):

| Jadwal (WIB) | Perintah | Isi |
| --- | --- | --- |
| 02.00 | `backup:run` | Dump database (gzip) dan folder unggahan `storage/app/private` dan `storage/app/public`, dalam satu zip terenkripsi |
| 02.30 | `backup:clean` | Menghapus backup yang lebih dari 30 hari |
| 07.15 | `backup:monitor` | Memeriksa backup terakhir berumur kurang dari 1 hari |

Pengaturan di `.env`:

- `BACKUP_ARCHIVE_PASSWORD`: wajib di server, karena backup memuat data pribadi talent. Simpan password ini di tempat aman di luar server: tanpa password, backup tidak bisa dibuka.
- `BACKUP_DISKS=backups,backups-offsite` dan `BACKUP_S3_*`: salinan di object storage luar VPS (NFR-AVL-04). Pilih region Indonesia (NFR-PDP-01). Tanpa ini, backup hanya ada di `storage/app/backups` pada server yang sama.
- `BACKUP_NOTIFY_EMAIL`: penerima email bila backup gagal atau tidak sehat. Kegagalan juga tampil di **Pengaturan → Sistem**.
- `DB_DUMP_BINARY_PATH`: folder `pg_dump` bila tidak ada di PATH.

Menjalankan backup manual: `php artisan backup:run`. Melihat daftar backup: `php artisan backup:list`.

### Pemulihan (uji minimal sekali sebelum go-live, NFR-AVL-06)

```bash
# 1. Ambil zip dari storage/app/backups/kol-affiliate/ (atau dari object storage), lalu buka
#    dengan password BACKUP_ARCHIVE_PASSWORD
7z x 2026-12-16-02-00-00.zip -o/tmp/pulih

# 2. Pulihkan database ke database baru, periksa, baru arahkan aplikasi ke sana
createdb kol_affiliate_pulih
gunzip -c /tmp/pulih/db-dumps/postgresql-kol_affiliate.sql.gz | psql -d kol_affiliate_pulih -v ON_ERROR_STOP=1

# 3. Pulihkan file unggahan
rsync -a /tmp/pulih/private/ storage/app/private/
rsync -a /tmp/pulih/public/ storage/app/public/
```

Uji pemulihan di lokal (16 Des 2026): dump dipulihkan ke database baru, dan jumlah talent, kerja sama, termin, serta log aktivitas sama persis dengan database asal. Arsip tidak bisa dibuka tanpa password.

## Reset sebelum go-live (SRS §10)

UAT dilakukan di server production sebelum data asli dimasukkan. Setelah UAT selesai:

1. Buat `storage/app/golive-users.json` berisi akun internal asli (tidak masuk git). Minimal satu Superadmin, dan role talent tidak diizinkan:

   ```json
   [
     {"name": "Nama Superadmin", "email": "superadmin@perusahaan.co.id", "role": "superadmin"},
     {"name": "Nama Admin", "email": "admin@perusahaan.co.id", "role": "admin"},
     {"name": "Nama Finance", "email": "finance@perusahaan.co.id", "role": "finance"}
   ]
   ```

2. Jalankan backup dulu (`php artisan backup:run`), lalu:

   ```bash
   php artisan app:reset-for-golive                      # minta ketik RESET
   php artisan app:reset-for-golive --pertahankan-produk # bila katalog produk asli sudah diinput saat UAT
   ```

   - **Dikosongkan:** talent, campaign, kerja sama, pengiriman, konten, pembayaran, notifikasi, riwayat aktivitas, error sistem, antrean, semua pengguna, dan file unggahan.
   - **Dipertahankan:** master data (ekspedisi, platform, format, niche, jenis pembayaran), role dan hak akses (termasuk yang diubah dari UI), serta setelan ambang batas.
   - **Akun baru:** akun dari berkas JSON dibuat ulang dengan password acak, lalu setiap akun menerima email untuk mengatur password sendiri.
   - **Penolakan:** perintah menolak berjalan di `APP_ENV=local`, tanpa konfirmasi, atau setelah go-live ditandai.

3. Setelah data awal siap: `php artisan app:tandai-golive`. Sejak itu reset tidak bisa dijalankan lagi.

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

- `feature/<nama>` dibuat dari `development` dan di-merge kembali ke `development`.
- `development` naik ke `staging` untuk diuji QA.
- `staging` naik ke `master` setelah lolos QA dan disetujui.

## Dokumentasi

Kebutuhan bisnis dan sistem ada di folder [`ref/`](ref/README.md): BRD, SRS, design system, dan mockup HTML. Jika ada perbedaan, BRD menjadi acuan utama.
