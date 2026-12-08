
# Software Requirements Specification (SRS)



## KOL & Affiliate Management System — V1.0 (MVP)



| Atribut | Keterangan |
|---|---|
| **Nama dokumen** | Software Requirements Specification – KOL & Affiliate Management System |
| **Versi** | 0.2 (Draft) |
| **Tanggal** | 8 Desember 2026 |
| **Status** | Draft untuk review |
| **Dokumen acuan** | [BRD KOL & Affiliate Management System v0.2](./brd_kol_affiliate_system_v0.2.md) |
| **Cakupan** | V1.0 (MVP) |
| **Penyusun** | [Nama] |


### Riwayat Revisi


| Versi | Tanggal | Penyusun | Perubahan |
|---|---|---|---|
| 0.1 | 8 Des 2026 | [Nama] | Draft awal SRS berdasarkan BRD v0.2 dan keputusan arsitektur |
| 0.2 | 8 Des 2026 | [Nama] | Menyelaraskan alur pembayaran dengan BRD v0.2, menunda 2FA, dan merapikan struktur dokumen |

### Konvensi


- **FR-xxx**: kebutuhan fungsional. **NFR-xxx**: kebutuhan non-fungsional.
- Kolom **Ref** merujuk ke ID kebutuhan di [BRD v0.2](./brd_kol_affiliate_system_v0.2.md).
- **[TBC]**: nilai atau keputusan yang belum final. Nilai default yang tertulis tetap dipakai untuk pengembangan sampai ada keputusan lain.
- **[DEFAULT]**: nilai yang ditetapkan oleh SRS ini karena tidak ditentukan di BRD.
- Kata **harus** berarti wajib. Kata **sebaiknya** berarti dianjurkan.



## 1. Pendahuluan



### 1.1 Tujuan



Dokumen ini menjabarkan kebutuhan perangkat lunak V1.0 secara cukup rinci untuk
dijadikan dasar implementasi, pengujian, dan UAT. SRS ini menerjemahkan
kebutuhan bisnis di BRD v0.2 menjadi:

- arsitektur sistem;
- model data;
- kebutuhan fungsional; dan
- kebutuhan non-fungsional.



### 1.2 Ruang Lingkup Produk



KOL & Affiliate Management System adalah aplikasi web monolit dengan satu
domain. Aplikasi ini memiliki dua area tampilan:



1. **Area Internal**, untuk Superadmin, Admin, Finance, dan Management. Area ini
dipakai untuk mengelola talent, campaign, collaboration, produk, pengiriman,
konten, pembayaran, dan laporan.



2. **Portal Talent**, untuk KOL/Affiliate. Talent dapat melihat kerja sama
miliknya, mengonfirmasi penerimaan produk, mengirim bukti konten, dan melihat
status pembayaran.



### 1.3 Di Luar Cakupan SRS Ini



Fitur berikut tidak termasuk V1.0, sesuai BRD v0.2 bagian 7.2:

- Import Google Sheets.
- Approval Finance berjenjang.
- Autentikasi dua faktor (2FA/TOTP), recovery code, dan alur reset 2FA; dipertimbangkan setelah V1.0.
- Integrasi API ekspedisi, sosial media, dan marketplace.
- Notifikasi real-time.
- Notifikasi email selain aktivasi akun dan reset password.
- Monitoring dan alerting.
- Pipeline CI/CD Jenkins.

### 1.4 Definisi dan Singkatan


| Istilah | Definisi |
|---|---|
| RBAC | *Role-Based Access Control*; hak akses berdasarkan role |
| Policy | Aturan otorisasi Laravel untuk mengecek akses ke data tertentu, misalnya kepemilikan |
| Inertia.js | Library penghubung backend Laravel dengan frontend React tanpa API terpisah |
| ULID | Pengenal unik yang dapat diurutkan, dipakai pada URL agar ID tidak mudah ditebak |
| Queue | Antrean proses latar belakang, misalnya untuk mengirim email |
| Scheduler | Penjadwal tugas berkala |
| Soft delete | Data ditandai terhapus tanpa dihapus permanen |
| WIB | Waktu Indonesia Barat (UTC+7) |
| Termin | Bagian pembayaran dalam satu pengajuan, misalnya DP dan pelunasan |


Istilah bisnis lain mengikuti glosarium BRD v0.2.



### 1.5 Referensi


1. [BRD KOL & Affiliate Management System v0.2](./brd_kol_affiliate_system_v0.2.md).
2. Dokumen konsep KOL & Affiliate Management System v0.1, sebagai referensi historis.
3. UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.


## 2. Deskripsi Umum



### 2.1 Kelas Pengguna

| Role | Area | Perangkat utama | Catatan |
|---|---|---|---|
| Superadmin | Internal | Desktop | Konfigurasi teknis; tidak dapat melihat rekening, NPWP, dan dokumen identitas |
| Admin | Internal | Desktop & mobile | Pengguna internal yang paling aktif |
| Finance | Internal | Desktop | Mencatat status pembayaran per termin |
| Management | Internal | Desktop & mobile | View-only |
| Talent | Portal | Mobile | Pengguna eksternal; mobile-first |


### 2.2 Lingkungan Operasi

| Komponen | Spesifikasi |
|---|---|
| Server | VPS Dewaweb, Ubuntu Server LTS, lokasi data di Indonesia |
| Web server | Nginx + PHP-FPM |
| Runtime | PHP versi yang didukung Laravel stabil terbaru |
| Database | PostgreSQL versi stabil terbaru yang didukung |
| Proses latar belakang | Queue worker (dijaga oleh Supervisor atau process manager setara) dan cron untuk scheduler |
| Browser yang didukung | Chrome, Edge, Firefox, dan Safari (dua versi terakhir); Chrome Android; Safari iOS |

### 2.3 Batasan Desain dan Implementasi

1. Aplikasi monolit dengan **satu domain**.
2. Stack wajib: **Laravel, React + TypeScript, Tailwind CSS, GSAP, PostgreSQL**.
3. Dikembangkan dan dipelihara oleh **satu developer freelance**. Arsitektur, dependensi, dan operasional harus dijaga sederhana.
4. Hanya dua environment: **Development** dan **Production**.
5. Bahasa antarmuka: **Bahasa Indonesia**.
6. Data disimpan di server yang berlokasi di Indonesia.
7. Email dikirim melalui SMTP akun **Gmail** dengan App Password. Alamat pengirim dapat diganti melalui konfigurasi `.env` tanpa perubahan kode.
8. Tidak ada monitoring dan alerting di V1.0.

### 2.4 Asumsi dan Ketergantungan

1. Developer memiliki akses SSH dan root ke VPS.
2. Domain atau subdomain tersedia sebelum go-live **[TBC]**.
3. Akun Gmail pengirim telah mengaktifkan verifikasi 2 langkah dan memiliki App Password.
4. Lokasi penyimpanan backup di luar server tersedia **[TBC]**.



## 3. Arsitektur Sistem

### 3.1 Gambaran Arsitektur

```text
Browser (Internal/Talent)
        │
        ▼
Nginx (HTTPS, satu domain)
        │
        ▼
Laravel monolit ── Inertia.js ── React (Area Internal dan Portal Talent)
        ├── Auth, RBAC, Policies, modul domain, Activity Log
        ├── PostgreSQL (data dan queue)
        ├── Storage privat
        └── Queue worker + Scheduler ── SMTP Gmail
```

### 3.2 Technology Stack

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Backend | Laravel (stabil terbaru) | Monolit |
| Frontend | React + TypeScript | Dirender melalui Inertia.js |
| Penghubung | Inertia.js | Tanpa API REST terpisah; memakai sesi Laravel |
| Styling | Tailwind CSS | Komponen UI bersama untuk kedua area |
| Animasi | GSAP | Transisi dan micro-interaction; menghormati `prefers-reduced-motion` |
| Database | PostgreSQL | Juga dipakai sebagai driver queue |
| Autentikasi | Laravel Fortify | Login dan reset password; 2FA/TOTP di luar V1.0 |
| RBAC | `spatie/laravel-permission` | Role dan permission |
| Activity log | `spatie/laravel-activitylog` | Riwayat perubahan |
| Export | `maatwebsite/excel` atau setara | XLSX/CSV |
| Backup | `spatie/laravel-backup` | Database dan file |
| Routing di frontend | Ziggy | Nama route Laravel dapat dipakai di TypeScript |
| Email development | Mailpit | Email tidak terkirim keluar |
| Build frontend | Vite | Bawaan Laravel |



Paket di atas adalah usulan. Developer boleh mengganti dengan alternatif setara
selama fungsinya terpenuhi.



### 3.3 Dua Area Frontend dalam Satu Aplikasi



| Aspek | Area Internal | Portal Talent |
|---|---|---|
| Prefix URL | `/app/*` | `/portal/*` |
| Role yang diizinkan | Superadmin, Admin, Finance, Management | Talent |
| Middleware | `auth`, `role:superadmin\|admin\|finance\|management` | `auth`, `role:talent`, `talent.linked` |
| Root layout | `InternalLayout` (sidebar, header) | `PortalLayout` (header ringkas, bottom navigation) |
| Pendekatan desain | Responsif; dioptimalkan untuk desktop dan tetap dapat dipakai di mobile | Mobile-first |
| Folder halaman | `resources/js/pages/internal/**` | `resources/js/pages/portal/**` |



**Halaman bersama** (`/login`, `/forgot-password`, `/reset-password`,
`/invitation/{token}`) memakai `GuestLayout`.



Aturan pengalihan:



- Setelah login, pengguna dialihkan sesuai role: Talent ke `/portal`, role
internal ke `/app`.
- Talent yang mengakses `/app/*`, atau pengguna internal yang mengakses
`/portal/*`, menerima respons **403**.



### 3.4 Struktur Kode Backend



Kode backend diorganisasi per modul domain agar monolit tetap rapi:



text
app/
├── Domain/
│   ├── Talent/          (Model, Actions, Policies, Enums)
│   ├── Campaign/
│   ├── Collaboration/
│   ├── Product/
│   ├── Shipment/
│   ├── Content/
│   ├── Payment/
│   ├── Notification/
│   └── Report/
├── Http/
│   ├── Controllers/Internal/**
│   ├── Controllers/Portal/**
│   ├── Middleware/
│   └── Resources/       (transformasi data ke props Inertia)
├── Jobs/
└── Console/             (scheduled commands)




**Aturan wajib untuk props Inertia:** controller **tidak boleh** mengirim model



Eloquent utuh ke frontend. Semua data harus melewati kelas Resource/DTO yang
memilih field secara eksplisit. Alasannya, props Inertia terlihat di browser.
Mengirim model utuh berisiko membocorkan rekening, NPWP, atau catatan internal
ke pengguna yang tidak berhak.



### 3.5 Model Otorisasi (RBAC + Policy)



Otorisasi diterapkan dalam tiga lapis:



1. **Role & permission (RBAC):** menentukan tindakan yang boleh dilakukan setiap
role, misalnya `payments.mark_paid`.
2. **Policy (kepemilikan dan konteks):** menentukan data mana yang boleh
diakses, misalnya talent hanya boleh mengakses collaboration dengan `talent_id`
miliknya.



3. **Field-level:** field sensitif (rekening, NPWP, dokumen identitas) hanya
disertakan dalam Resource jika pengguna memiliki permission
`talents.view_sensitive`.



**Larangan:** Superadmin **tidak boleh** diberi bypass otorisasi global
(misalnya `Gate::before` yang selalu mengembalikan `true`). Bypass seperti itu
akan membuka akses rekening dan NPWP bagi Superadmin, bertentangan dengan BRD
BRL-17.



Daftar permission dan pemetaannya ke role ada di **Lampiran A**.



### 3.6 Identitas dan URL


- `Setiap entitas utama memiliki primary key `bigint` untuk relasi internal dan kolom `ulid` untuk URL. Contoh: `/portal/kerja-sama/01JF...`.` 


- ID numerik tidak ditampilkan di URL portal, agar data talent lain tidak dapat
ditebak.



- Nomor referensi yang tampil di layar:



| Jenis | Format | Contoh |
|---|---|---|



| Collaboration | `COL-YYYY-NNNNN` | `COL-2026-00001` |
| Pengajuan pembayaran | `PAY-YYYY-NNNNN` | `PAY-2026-00001` |
| Campaign | `CMP-YYYY-NNN` | `CMP-2026-001` |



  Counter direset setiap tahun dan dibuat dalam transaksi database agar tidak
ganda.



### 3.7 Proses Latar Belakang



| Komponen | Implementasi |
|---|---|



| Queue | Laravel Queue dengan driver `database` (PostgreSQL), tanpa Redis |
| Worker | `php artisan queue:work` dijaga oleh Supervisor dan otomatis hidup
kembali jika berhenti |



| Scheduler | Cron `* * * * * php artisan schedule:run` |



| Job yang gagal | Disimpan di tabel `failed_jobs`; dapat dicoba ulang oleh
developer |



Daftar job terjadwal ada di bagian 8.



### 3.8 Penyimpanan File


- `File disimpan di disk **privat** (`storage/app/private`) di server, bukan di folder publik.` 

- `File diunduh melalui controller yang memeriksa Policy sebelum mengirim file. Tautan langsung ke file tidak tersedia.` 

- `Path penyimpanan: `{jenis-entitas}/{ulid-entitas}/{ulid-file}.{ext}`. Nama file asli disimpan di database saja.` 

- `Struktur kode memakai abstraksi `Storage` Laravel, sehingga pindah ke object` 


storage S3-compatible nanti cukup dengan mengubah konfigurasi.



### 3.9 Enkripsi Data



| Data | Metode |
|---|---|
| Nomor rekening, nama pemilik rekening, NPWP | Laravel `encrypted` cast
(AES-256, memakai `APP_KEY`) |
| Password | Hash bcrypt/argon2 bawaan Laravel |
| Token undangan dan reset password | Disimpan sebagai hash |
| Koneksi | HTTPS wajib (TLS dari Let's Encrypt) |



**Catatan penting `APP_KEY`:** kunci ini dipakai untuk membuka data terenkripsi.
Jika `APP_KEY` hilang atau berubah, rekening dan NPWP **tidak dapat dibaca
lagi**. Karena itu:



- `APP_KEY` production harus disimpan terpisah dari server (misalnya di password
manager), dan tidak masuk repository Git.
- Pergantian kunci dilakukan dengan mekanisme `APP_PREVIOUS_KEYS`.



Kolom terenkripsi **tidak dapat dicari atau difilter** di database. Hal ini
dapat diterima, karena tidak ada kebutuhan pencarian berdasarkan rekening atau
NPWP.



### 3.10 Email



| Aspek | Ketentuan |
|---|---|
| Production | SMTP Gmail (`smtp.gmail.com`, port 587, TLS) dengan App Password
|
| Development | Mailpit |
| Pengirim | `MAIL_FROM_ADDRESS` dan `MAIL_FROM_NAME` di `.env` |
| Pengiriman | Selalu melalui queue, agar halaman tidak menunggu proses kirim |
| Jenis email V1.0 | Undangan aktivasi akun talent, reset password |
| Batasan | Akun Gmail pribadi memiliki batas kirim harian. Jika volume undangan
mendekati batas, pindah ke layanan email transaksional **[TBC]** |



### 3.11 Environment dan Deployment



| Environment | Tujuan | Ciri |
|---|---|---|
| Development | Pengembangan di laptop developer | `APP_ENV=local`, Mailpit,
data dummy dari seeder |
| Production | Penggunaan nyata | `APP_ENV=production`, `APP_DEBUG=false`, HTTPS
|



**Deployment V1.0 (otomatis sederhana):**



1. Developer melakukan push ke branch `main`.
2. Proses deploy berjalan otomatis, misalnya dengan Coolify, GitHub Actions
melalui SSH, atau skrip deploy dengan webhook. Pilihan alat diserahkan kepada
developer.
3. Langkah deploy:


   `1. `git pull`` 

   `2. `composer install --no-dev --optimize-autoloader`` 

   `3. `npm ci && npm run build`` 

   `4. `php artisan migrate --force`` 

   `5. `php artisan optimize`` 

   `6. `php artisan queue:restart`` 

`4. Pipeline Jenkins dijadwalkan pada versi berikutnya.` 


Prosedur UAT dan go-live dengan hanya dua environment dijelaskan di bagian 10.


## 4. Model Data

### 4.1 Konvensi Umum

- Semua tabel memiliki `id` (bigint), `created_at`, dan `updated_at`. Entitas utama memiliki `ulid` dan `deleted_at` (soft delete).


- Waktu disimpan dalam UTC dan ditampilkan dalam WIB.
- Nilai uang disimpan sebagai `numeric(15,2)` dalam Rupiah.
- Enum disimpan sebagai `varchar` dengan validasi di aplikasi (PHP Enum),
sehingga penambahan status tidak membutuhkan perubahan tipe kolom.
- Field berlabel **(E)** dienkripsi.


### 4.2 Pengguna dan Akses

**users**


| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid | char(26) | Unik |
| name | varchar | |
| email | varchar | Unik (case-insensitive) |
| password | varchar | Hash |
| is_active | boolean | Default `true` |
| privacy_accepted_at | timestamp, nullable | Persetujuan pemberitahuan privasi (talent) |
| last_login_at | timestamp, nullable | |



Role disimpan melalui tabel `spatie/laravel-permission` (`roles`, `permissions`,
`model_has_roles`, dan seterusnya). Satu user memiliki tepat satu role.


**talent_invitations**


| Kolom | Tipe | Keterangan |
|---|---|---|
| talent_id | FK talents | |
| email | varchar | Email tujuan |
| token_hash | varchar | Hash token |
| expires_at | timestamp | Default 72 jam setelah dikirim [DEFAULT] |
| accepted_at | timestamp, nullable | |
| revoked_at | timestamp, nullable | Diisi saat undangan baru dikirim |
| sent_by | FK users | |


### 4.3 Talent

**talents**


| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid | char(26) | |
| user_id | FK users, nullable, unik | Akun portal |
| name | varchar | |
| email | varchar, nullable | |
| phone | varchar, nullable | Format E.164 disarankan |
| is_kol | boolean | |
| is_affiliate | boolean | Minimal salah satu dari `is_kol`/`is_affiliate` harus `true` |
| status | varchar | `prospect`, `active`, `inactive` |
| npwp **(E)** | text, nullable | |
| bank_name | varchar, nullable | |
| bank_account_number **(E)** | text, nullable | |



| bank_account_holder **(E)** | text, nullable | |
| internal_notes | text, nullable | Tidak pernah dikirim ke portal |
| deleted_at | timestamp, nullable | |



Tabel pendukung:



| Tabel | Kolom utama |
|---|---|
| **talent_social_accounts** | `talent_id`, `platform_id`, `username`, `url`,
`followers` (nullable) |
| **talent_addresses** | `talent_id`, `label`, `recipient_name`, `phone`,
`address_line`, `city`, `province`, `postal_code`, `is_primary` |
| **niches**, **talent_niche** | Master kategori/niche dan pivot banyak-ke-
banyak |
### 4.4 Campaign
**campaigns**: `ulid`, `code`, `name`, `description`, `objective`, `start_date`,
`end_date`, `pic_user_id`, `status` (`draft`, `active`, `completed`,
`cancelled`), `deleted_at`.
### 4.5 Collaboration
**collaborations**



| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid, reference_no | | `reference_no` unik |
| talent_id | FK talents | |
| campaign_id | FK campaigns, nullable | |
| type | varchar | `kol`, `affiliate` |
| agreement_date | date, nullable | |
| pic_user_id | FK users | |
| status | varchar | Lihat 5.5 |
| status_before_hold | varchar, nullable | Untuk kembali dari `on_hold` |
| internal_notes | text, nullable | Tidak dikirim ke portal |
| notes_for_talent | text, nullable | Tampil di portal |
| completion_exception_note | text, nullable | Wajib jika ditutup dengan
pengecualian |
| deleted_at | | |
Total nilai barter **tidak disimpan**. Nilainya dihitung dari
`product_allocations`.
### 4.6 Produk
| Tabel | Kolom utama |
|---|---|
| **products** | `sku` (unik), `name`, `category`, `reference_value`,
`is_active` |
| **product_allocations** | `collaboration_id`, `product_id`, `quantity` (>0),
`unit_value` (snapshot), `notes` |
Nilai total alokasi dihitung sebagai `quantity × unit_value`.
### 4.7 Pengiriman
**shipments**
| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid | | |
| collaboration_id | FK | |
| courier_id | FK couriers | |



| awb_number | varchar, nullable | Wajib saat status ≥ `shipped` |
| recipient_name, recipient_phone, address_text | | Snapshot alamat saat dibuat
|
| shipped_at | date, nullable | |
| estimated_arrival | date, nullable | |
| received_at | date, nullable | |
| status | varchar | Lihat 5.7 |
| last_status_changed_at | timestamp | Untuk deteksi pengiriman macet |
| issue_notes | text, nullable | |



Tabel pendukung:



| Tabel | Kolom utama |
|---|---|
| **shipment_items** | `shipment_id`, `product_allocation_id`, `quantity` |
| **shipment_status_histories** | `shipment_id`, `from_status`, `to_status`,
`note`, `changed_by`, `changed_at` |
| **receipt_confirmations** | `shipment_id`, `user_id`, `confirmed_at`, `note`,
`status` (`pending`, `verified`, `rejected`), `reviewed_by`, `reviewed_at`,
`review_note` |
| **couriers** | `name`, `code`, `tracking_url_template` (nullable, berisi
`{awb}`), `is_active` |



### 4.8 Konten dan Deliverables



**deliverables**



| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid | | |
| collaboration_id | FK | |
| platform_id | FK platforms | |
| content_format_id | FK content_formats | |
| title | varchar | Contoh: "Reels #1" |
| brief | text | Tampil di portal |
| deadline | date | |
| status | varchar | Lihat 5.8 |
| content_url | varchar, nullable | |
| published_at | date, nullable | |
| verified_at, verified_by | nullable | Verifikasi URL oleh Admin |



Tabel pendukung:



| Tabel | Kolom utama |
|---|---|
| **deliverable_notes** | `deliverable_id`, `author_id`, `visibility`
(`internal`, `talent`), `body` |
| **content_submissions** | `deliverable_id`, `submitted_by`, `url`,
`published_at`, `note`, `status` (`pending`, `accepted`, `rejected`),
`reviewed_by`, `reviewed_at`, `review_note` |
| **platforms**, **content_formats** | Master data |



### 4.9 Pembayaran



**payment_requests**



| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid, reference_no | | |
| collaboration_id | FK | |
| payment_type_id | FK payment_types | |
| total_amount | numeric(15,2) | > 0 |
| reason | text | |
| recipient_name | varchar | |



| bank_name | varchar | |
| bank_account_number **(E)** | text | Snapshot saat pengajuan dibuat |
| bank_account_holder **(E)** | text | Snapshot |
| status | varchar | `unpaid`, `partially_paid`, `paid`, `cancelled` (dihitung; lihat 5.9) |
| cancelled_reason | text, nullable | |
| created_by | FK users | |



**payment_terms**
| Kolom | Tipe | Keterangan |
|---|---|---|
| payment_request_id | FK | |
| sequence | smallint | Urutan termin |
| name | varchar | Contoh: "DP", "Pelunasan" |
| amount | numeric(15,2) | > 0 |
| due_date | date, nullable | |
| status | varchar | `unpaid`, `paid` |
| paid_at | date, nullable | |
| payment_reference | varchar, nullable | Nomor referensi transfer |
| marked_paid_by | FK users, nullable | |



Tabel pendukung:



| Tabel | Kolom utama |
|---|---|
| **payment_request_notes** | `payment_request_id`, `author_id`, `body` |
| **payment_types** | `name`, `required_document_categories` (JSON) **[TBC –
OI-16]** |



### 4.10 Lampiran



**attachments** (polimorfik)
| Kolom | Tipe | Keterangan |
|---|---|---|
| ulid | | |
| attachable_type, attachable_id | | Talent, Collaboration, Shipment,
ReceiptConfirmation, ContentSubmission, PaymentRequest, PaymentTerm |
| category | varchar | `ktp`, `npwp`, `invoice`, `contract`, `content_proof`,
`receipt_proof`, `transfer_proof`, `other` |
| is_sensitive | boolean | `true` untuk `ktp` dan `npwp` |
| disk, path | | |
| original_name, mime_type, size_bytes | | |
| uploaded_by | FK users | |



### 4.11 Sistem



| Tabel | Isi |
|---|---|
| **notifications** | Tabel notifikasi database bawaan Laravel |
| **activity_log** | Dari `spatie/laravel-activitylog` |
| **settings** | `key`, `value`; ambang batas yang dapat diatur (lihat 5.12) |
| **jobs**, **failed_jobs** | Queue |



### 4.12 Ringkasan Relasi



text
users 1──0..1 talents
talents 1──* talent_social_accounts | talent_addresses | collaborations |
attachments(ktp, npwp)
campaigns 1──* collaborations
collaborations 1──* product_allocations ──* shipment_items *── 1 shipments
collaborations 1──* shipments 1──* shipment_status_histories |


**receipt_confirmations**


collaborations 1──* deliverables 1──* deliverable_notes | content_submissions
collaborations 1──* payment_requests 1──* payment_terms | payment_request_notes




## 5. Kebutuhan Fungsional



### 5.1 Autentikasi dan Akun

| ID | Kebutuhan | Ref |
|---|---|---|
| FR-AUTH-01 | Pengguna login dengan email dan password melalui satu halaman `/login`, lalu dialihkan sesuai role (lihat 3.3) | BR-AUTH-01 |
| FR-AUTH-02 | Login dibatasi 5 percobaan gagal per menit per kombinasi email + IP. Setelah itu pengguna harus menunggu [DEFAULT] | NFR |
| FR-AUTH-03 | Akun dengan `is_active = false` tidak dapat login dan menerima pesan "Akun tidak aktif. Hubungi admin." | BR-AUTH-05 |
| FR-AUTH-04 | Reset password mandiri melalui email. Tautan berlaku 60 menit dan sekali pakai | BR-AUTH-04 |
| FR-AUTH-05 | Password minimal 10 karakter, mengandung huruf dan angka [DEFAULT] | NFR |
| FR-AUTH-06 | Sesi berakhir setelah 120 menit tidak aktif [DEFAULT, TBC]. Talent dapat memilih "Ingat saya" untuk sesi hingga 30 hari | BR-AUTH-06 |
| FR-AUTH-07 | Superadmin dapat membuat, mengubah, dan menonaktifkan akun internal serta menetapkan satu role | BR-AUTH-02 |
| FR-AUTH-08 | Login dengan Google (OAuth) | Could – di luar V1.0 kecuali waktu memungkinkan |



### 5.2 Undangan dan Aktivasi Akun Talent



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-INV-01 | Dari halaman detail talent, Admin dapat menekan tombol "Undang ke
Portal". Syarat: talent memiliki email dan belum memiliki akun aktif | BR-
AUTH-07 |
| FR-INV-02 | Sistem membuat token acak, menyimpan hash-nya, lalu mengirim email
undangan melalui queue. Email berisi tautan `/invitation/{token}` | BR-AUTH-07 |
| FR-INV-03 | Undangan berlaku 72 jam [DEFAULT]. Mengirim ulang undangan
membatalkan undangan sebelumnya | BR-AUTH-09 |



| FR-INV-04 | Halaman aktivasi menampilkan nama talent, kolom password dan
konfirmasi password, serta kotak centang persetujuan Pemberitahuan Privasi.
Aktivasi tidak dapat dilanjutkan tanpa persetujuan | NFR-PDP |
| FR-INV-05 | Setelah aktivasi berhasil, sistem membuat user dengan role Talent,
menautkannya ke talent (`talents.user_id`), mengisi `accepted_at` dan
`privacy_accepted_at`, lalu login otomatis ke `/portal` | BR-AUTH-08 |
| FR-INV-06 | Token yang kedaluwarsa, sudah dipakai, atau dibatalkan menampilkan
pesan yang jelas, tanpa membocorkan apakah email terdaftar | – |
| FR-INV-07 | Admin dapat menonaktifkan akun talent. Talent yang dinonaktifkan
tidak dapat login, tetapi seluruh datanya tetap ada | BR-AUTH-09 |



| FR-INV-08 | Halaman detail talent menampilkan status akun: Belum diundang,
Diundang (menunggu), Undangan kedaluwarsa, Aktif, atau Nonaktif | BR-TAL-06 |


### 5.3 Talent


| ID | Kebutuhan | Ref |



|---|---|---|



| FR-TAL-01 | Daftar talent dengan pencarian (nama, username sosial media,
email, telepon), filter (tipe, status, niche, platform), dan paginasi 25 baris |
BR-TAL-01, BR-DAT-01/02 |



| FR-TAL-02 | Form talent memuat data dasar, tipe (KOL/Affiliate, minimal satu),
status, niche (multi-pilih), akun sosial media (dapat ditambah/hapus), dan
alamat (dapat lebih dari satu, satu ditandai utama) | BR-TAL-02/03/04/08 |
| FR-TAL-03 | Bagian **Data Sensitif** (NPWP, bank, nomor rekening, nama pemilik
rekening, unggah KTP/NPWP) hanya tampil dan dapat diubah oleh pengguna dengan
permission `talents.view_sensitive` | BRL-17 |



| FR-TAL-04 | Saat menyimpan talent baru, sistem memberi peringatan (tidak
memblokir) jika ada talent lain dengan email, nomor telepon, atau kombinasi
platform+username yang sama | BR-TAL-07 |



| FR-TAL-05 | Halaman detail talent menampilkan profil, akun sosial, alamat,
status akun portal, daftar collaboration (dengan status), dan activity log | BR-
TAL-06 |
| FR-TAL-06 | Talent yang memiliki collaboration tidak dapat dihapus permanen.
Tindakan "hapus" mengubah status menjadi `inactive` atau melakukan soft delete |
BRL-14 |



### 5.4 Campaign



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-CMP-01 | CRUD campaign dengan field sesuai 4.4. `end_date` ≥ `start_date` |
BR-CMP-01 |
| FR-CMP-02 | Status campaign: `draft` → `active` → `completed`; `cancelled`
dapat dipilih dari `draft` atau `active` | BR-CMP-04 |



| FR-CMP-03 | Halaman detail campaign menampilkan daftar collaboration, jumlah
talent unik, total nilai barter, total pembayaran (diajukan/dibayar), dan
progres deliverables (jumlah published / total) | BR-CMP-03 |



### 5.5 Collaboration



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-COL-01 | Form collaboration: talent (pencarian), campaign (opsional), tipe,
tanggal kesepakatan, PIC (default: pengguna yang login), catatan internal,
catatan untuk talent | BR-COL-01/02 |



| FR-COL-02 | Dari form collaboration, Admin dapat membuat talent baru secara
cepat (nama, kontak, tipe) tanpa meninggalkan halaman | BR-DAT-06 |



| FR-COL-03 | Nomor referensi dibuat otomatis saat disimpan | BR-COL-07 |



| FR-COL-04 | Halaman detail collaboration berbentuk tab: **Ringkasan**,
**Produk**, **Pengiriman**, **Konten**, **Pembayaran**, **Dokumen**,
**Riwayat**. Tab Ringkasan menampilkan status keempat proses berdampingan | BR-
COL-04/05 |
| FR-COL-05 | Lampiran dokumen kesepakatan dapat diunggah di tab Dokumen | BR-
COL-03 |



| FR-COL-06 | Transisi status mengikuti tabel di bawah. Setiap perubahan
tercatat di activity log | BR-COL-05 |



| FR-COL-07 | Saat status diubah ke `completed`, sistem memeriksa BRL-07. Jika
masih ada deliverable yang belum `published`/`rejected`, atau pengajuan yang
belum `paid`/`cancelled`, sistem menampilkan daftarnya dan hanya mengizinkan
penutupan jika Admin mengisi catatan pengecualian | BRL-07 |


**Transisi status collaboration:**

| Dari | Ke |
|---|---|
| `draft` | `agreed`, `cancelled` |
| `agreed` | `in_progress`, `on_hold`, `cancelled` |
| `in_progress` | `completed`, `on_hold`, `cancelled` |
| `on_hold` | Status sebelum ditahan (`status_before_hold`), `cancelled` |
| `completed`, `cancelled` | – (final) |


Status `draft` → `agreed` → `in_progress` diubah manual oleh Admin. Sistem
**sebaiknya** menyarankan perubahan ke `in_progress` saat pengiriman pertama
berstatus `shipped`, tetapi tidak mengubahnya otomatis.



### 5.6 Produk dan Alokasi



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-PRD-01 | CRUD master produk. SKU unik. Produk yang sudah dialokasikan hanya
dapat dinonaktifkan, tidak dihapus | BR-PRD-01 |
| FR-PRD-02 | Di tab Produk, Admin menambah alokasi: pilih produk, isi
kuantitas. `unit_value` terisi otomatis dari `reference_value` dan dapat diubah
| BR-PRD-02/03 |



| FR-PRD-03 | Perubahan `reference_value` di master tidak mengubah `unit_value`
alokasi yang sudah ada | BR-PRD-04 |
| FR-PRD-04 | Alokasi yang sudah masuk ke pengiriman tidak dapat dihapus, dan
kuantitasnya tidak dapat dikurangi di bawah jumlah yang sudah dikirim |
Integritas |



| FR-PRD-05 | Halaman Alokasi Produk menampilkan rekap kuantitas dan nilai per
produk, campaign, dan periode | BR-PRD-06 |



### 5.7 Pengiriman



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-SHP-01 | Di tab Pengiriman, Admin membuat pengiriman: pilih alamat talent
(alamat di-snapshot), ekspedisi, item dan kuantitas dari alokasi yang belum
terkirim, serta tanggal | BR-SHP-01/02/03 |



| FR-SHP-02 | Kuantitas total item terkirim per alokasi tidak boleh melebihi
kuantitas alokasi (pengiriman berstatus `cancelled` tidak dihitung) | Integritas
|



| FR-SHP-03 | Nomor resi wajib diisi saat status diubah ke `shipped` atau status
sesudahnya | Integritas |
| FR-SHP-04 | Jika `tracking_url_template` ekspedisi terisi, nomor resi
ditampilkan sebagai tautan ke halaman pelacakan ekspedisi | Kemudahan |
| FR-SHP-05 | Admin mengubah status melalui dialog berisi status baru dan
catatan opsional. Setiap perubahan disimpan di `shipment_status_histories` dan
memperbarui `last_status_changed_at` | BR-SHP-04 |
| FR-SHP-06 | Saat status diubah ke `delivered`, Admin wajib mengisi
`received_at` dan dapat mengunggah bukti terima | BR-SHP-05 |
| FR-SHP-07 | Admin dapat menambahkan catatan kendala/follow-up kapan saja | BR-
SHP-06 |



| FR-SHP-08 | Pengiriman ditandai **Macet** jika statusnya `shipped`,
`in_transit`, atau `out_for_delivery` dan tidak berubah lebih dari N hari
(default 3 hari, dapat diatur) | BR-SHP-07 |
| FR-SHP-09 | Daftar pengiriman global dengan filter status, ekspedisi, PIC,
penanda Macet, dan periode | BR-DAT-02 |



**Transisi status pengiriman:**



| Dari | Ke |
|---|---|



| `pending_preparation` | `ready_to_ship`, `cancelled` |



| `ready_to_ship` | `shipped`, `cancelled` |



| `shipped` | `in_transit`, `out_for_delivery`, `delivered`, `delivery_failed`,
`returned` |



| `in_transit` | `out_for_delivery`, `delivered`, `delivery_failed`, `returned`
|



| `out_for_delivery` | `delivered`, `delivery_failed`, `returned` |
| `delivery_failed` | `shipped` (kirim ulang dengan resi sama/baru), `returned`,
`cancelled` |
| `delivered`, `returned`, `cancelled` | Final. Koreksi hanya dapat dilakukan
Admin dengan alasan wajib |



### 5.8 Konten dan Deliverables



| ID | Kebutuhan | Ref |



|---|---|---|



| FR-CNT-01 | Di tab Konten, Admin membuat deliverable: platform, format, judul,
brief, deadline, dan **jumlah**. Jika jumlah > 1, sistem membuat N deliverable
terpisah dengan judul bernomor (misalnya "Reels #1", "Reels #2") | BR-CNT-01/02
|



| FR-CNT-02 | Admin memperbarui status konten sesuai tabel transisi di bawah |
BR-CNT-04 |



| FR-CNT-03 | Admin dapat menambah catatan dengan visibilitas **Internal** atau
**Untuk Talent**. Hanya catatan "Untuk Talent" yang tampil di portal. Saat
status diubah ke `revision_required`, catatan "Untuk Talent" wajib diisi | BR-
CNT-04, BR-TPL-05 |



| FR-CNT-04 | Admin dapat mengisi URL konten dan tanggal publikasi secara
langsung. Hal ini otomatis mengubah status ke `published` dan menandainya
terverifikasi | BR-CNT-03/06 |



| FR-CNT-05 | Submission dari talent (lihat FR-PTL-07) tampil sebagai "Menunggu
Verifikasi". Jika Admin menerima, URL dan tanggal disalin ke deliverable, status
menjadi `published`, lalu `verified_at` terisi. Jika Admin menolak, alasan wajib
diisi dan talent menerima notifikasi | BR-CNT-06, BRL-19 |



| FR-CNT-06 | Penanda dihitung saat ditampilkan, tidak disimpan sebagai
status:<br>• **Mendekati Deadline**: deadline dalam ≤ N hari (default 3) dan
status bukan `published`/`rejected`<br>• **Terlambat**: tanggal hari ini (WIB) >
deadline dan status bukan `published`/`rejected` | BR-CNT-05, BRL-13 |
| FR-CNT-07 | Daftar konten global dengan filter status, platform, PIC, penanda,
campaign, dan periode deadline | BR-DAT-02 |



**Transisi status konten:**



| Dari | Ke |



|---|---|



| `not_started` | `in_progress`, `draft_submitted`, `published`, `rejected` |
| `in_progress` | `draft_submitted`, `scheduled`, `published`, `rejected` |
| `draft_submitted` | `under_review` |



| `under_review` | `revision_required`, `approved`, `rejected` |



| `revision_required` | `draft_submitted`, `in_progress` |



| `approved` | `scheduled`, `published` |



| `scheduled` | `published` |



| `published`, `rejected` | Final. Koreksi oleh Admin dengan alasan wajib |



Alur draft (`draft_submitted` → `under_review`) tetap tersedia tetapi tidak
wajib, sambil menunggu keputusan OI-03. Fitur unggah draft oleh talent **tidak**
termasuk V1.0.



### 5.9 Pengajuan dan Pencatatan Pembayaran

| ID | Kebutuhan | Ref |
|---|---|---|
| FR-PAY-01 | Di tab Pembayaran collaboration, Admin membuat pengajuan: jenis pembayaran, alasan, nama penerima, dan data rekening (terisi otomatis dari data talent dan dapat diubah) | BR-FIN-01/02 |
| FR-PAY-02 | Admin menambahkan satu atau lebih termin: nama, nominal, dan jatuh tempo (opsional). Sistem menghitung `total_amount` dari jumlah termin | BR-FIN-03, BRL-11 |
| FR-PAY-03 | Admin mengunggah dokumen pendukung (invoice, kontrak, bukti konten, lainnya). KTP dan NPWP talent ditampilkan otomatis dari profil talent kepada Finance. Validasi dokumen wajib per jenis pembayaran mengikuti `payment_types.required_document_categories` | BR-FIN-04 **[TBC – OI-16]** |
| FR-PAY-04 | Saat disimpan, pengajuan langsung berstatus `unpaid` dan Finance menerima notifikasi. V1.0 tidak memiliki status Draft | BR-FIN-01 |
| FR-PAY-05 | Admin dapat mengubah pengajuan (termasuk menambah atau mengubah termin) selama belum ada termin `paid` | BR-FIN-08, BRL-10 |
| FR-PAY-06 | Admin dapat membatalkan pengajuan yang belum memiliki termin `paid`, dengan alasan wajib | BR-FIN-09 |
| FR-PAY-07 | Finance menandai termin sebagai Paid melalui dialog berisi tanggal bayar (wajib), referensi transfer (wajib), dan unggah bukti transfer (opsional). Nominal termin dianggap dibayar penuh | BR-FIN-06 |
| FR-PAY-08 | Finance dapat membatalkan tanda Paid (koreksi) dengan alasan wajib. Termin kembali `unpaid` | BR-FIN-10 |
| FR-PAY-09 | Status pengajuan dihitung ulang setiap kali termin berubah: `cancelled` jika dibatalkan; `paid` jika semua termin `paid`; `partially_paid` jika sebagian termin `paid`; `unpaid` jika belum ada termin `paid` | BR-FIN-07 |
| FR-PAY-10 | Finance dapat menambahkan catatan pada pengajuan. Admin pembuat dan PIC collaboration menerima notifikasi | BR-FIN-11 |
| FR-PAY-11 | Halaman Finance memiliki daftar pengajuan dengan filter status, jenis, periode, dan jatuh tempo. Ada juga tampilan "Termin Belum Dibayar" yang diurutkan dari jatuh tempo terdekat | BR-DASH-03 |
| FR-PAY-12 | Data rekening ditampilkan penuh hanya untuk Admin dan Finance. Role lain melihat informasi pengajuan tanpa rekening | BRL-17 |



**Batasan pajak:** pencatatan potongan PPh belum termasuk V1.0 **[TBC –
OI-15]**.



### 5.10 Portal Talent



| ID | Kebutuhan | Ref |
|---|---|---|



| FR-PTL-01 | **Beranda** menampilkan kartu ringkas: kerja sama aktif,
pengiriman dalam perjalanan, konten dengan deadline terdekat, dan pembayaran
terakhir | BR-DASH-05 |



| FR-PTL-02 | Navigasi bawah berisi: **Beranda**, **Kerja Sama**, **Konten**,
**Pembayaran**, **Profil**. Ikon notifikasi ada di header | BR-TPL-10 |
| FR-PTL-03 | **Kerja Sama**: daftar collaboration milik talent (status selain
`draft`), dengan detail berisi produk (tanpa nilai barter **[TBC]**), catatan
untuk talent, pengiriman, deliverables, dan pembayaran | BR-TPL-02/07 |
| FR-PTL-04 | Pada setiap pengiriman, talent melihat ekspedisi, nomor resi
(dengan tautan pelacakan bila tersedia), status, dan tanggal kirim | BR-TPL-02 |
| FR-PTL-05 | Talent dapat menekan "Konfirmasi Diterima" pada pengiriman
berstatus `shipped`, `in_transit`, atau `out_for_delivery`. Talent mengisi
tanggal terima dan dapat mengunggah foto. Konfirmasi tercatat sebagai `pending`,
lalu Admin menerima notifikasi. Setelah Admin memverifikasi, status pengiriman
menjadi `delivered` dengan `received_at` dari konfirmasi tersebut | BR-TPL-04,
BRL-19 |



| FR-PTL-06 | **Konten**: daftar deliverables milik talent, dikelompokkan
menjadi "Perlu Dikerjakan", "Menunggu Verifikasi", dan "Selesai". Daftar
menampilkan brief, deadline, penanda Terlambat, status, dan catatan "Untuk
Talent" | BR-TPL-02/05 |



| FR-PTL-07 | Talent dapat mengirim URL konten, tanggal publikasi, catatan, dan
bukti (gambar/PDF) untuk deliverable yang belum `published`/`rejected`.
Pengiriman baru tidak dapat dibuat selama masih ada submission `pending` untuk
deliverable yang sama | BR-TPL-03 |



| FR-PTL-08 | **Pembayaran**: daftar pengajuan milik talent dengan status,
termin, nominal, status Paid/Unpaid, dan tanggal bayar. Tanpa rekening, catatan
Finance, maupun dokumen | BR-TPL-06 |



| FR-PTL-09 | **Profil**: talent dapat mengubah nomor telepon dan alamat
(tambah, ubah, atur alamat utama), serta mengganti password. Setiap perubahan
tercatat dan PIC/Admin menerima notifikasi | BR-TPL-08 **[TBC – OI-17]** |
| FR-PTL-10 | Talent dapat membuka halaman Pemberitahuan Privasi kapan saja dari
menu Profil | NFR-PDP |



| FR-PTL-11 | Semua query portal **harus** dibatasi pada `talent_id` milik user
yang login (melalui Policy dan scope query). Akses ke ULID milik talent lain
menghasilkan respons 404 | BR-TPL-01, BRL-16 |



### 5.11 Dashboard



| ID | Kebutuhan | Ref |
|---|---|---|



| FR-DSH-01 | **Admin**: kartu jumlah collaboration aktif, pengiriman per
status, deliverables per status, dan pengajuan per status. Di bawahnya ada
daftar "Perlu Tindakan" berisi tujuh kategori BR-DASH-02, masing-masing dengan
jumlah dan tautan ke daftar terfilter | BR-DASH-01/02 |



| FR-DSH-02 | **Finance**: kartu total `unpaid`, `partially_paid`, dan nominal
outstanding; daftar 10 termin belum dibayar dengan jatuh tempo terdekat; daftar
10 pembayaran terakhir | BR-DASH-03 |



| FR-DSH-03 | **Management**: kartu talent aktif, collaboration aktif,
persentase deliverables tepat waktu, total nilai barter, serta total pembayaran
(diajukan/dibayar/sisa); grafik distribusi status pengiriman | BR-DASH-04 |
| FR-DSH-04 | **Superadmin**: jumlah pengguna per role, akun nonaktif, job gagal
di queue, dan waktu backup terakhir | Konsep §8 |
| FR-DSH-05 | Dashboard internal memiliki filter periode (default: bulan
berjalan), campaign, dan PIC | BR-DASH-06 |


### 5.12 Notifikasi


| ID | Kebutuhan | Ref |
|---|---|---|
| FR-NTF-01 | Notifikasi disimpan di database dan ditampilkan melalui ikon
lonceng dengan jumlah belum dibaca | BR-LOG-04/05 |
| FR-NTF-02 | Frontend memeriksa notifikasi baru dengan polling setiap 60 detik
saat tab browser aktif [DEFAULT]. Notifikasi real-time dijadwalkan di V2/V3 |
Keputusan arsitektur |
| FR-NTF-03 | Pengguna dapat menandai satu atau semua notifikasi sebagai sudah
dibaca. Mengklik notifikasi membuka halaman terkait | BR-LOG-05 |
| FR-NTF-04 | Notifikasi lebih dari 90 hari dihapus otomatis [DEFAULT] | – |



**Katalog notifikasi:**



| Kode | Pemicu | Penerima |
|---|---|---|
| N-01 | Pengajuan pembayaran baru | Semua Finance |
| N-02 | Termin ditandai Paid / tanda Paid dikoreksi | Admin pembuat, PIC
collaboration, talent |
| N-03 | Catatan baru dari Finance | Admin pembuat, PIC collaboration |
| N-04 | Talent mengirim konfirmasi terima | PIC collaboration |
| N-05 | Talent mengirim URL konten | PIC collaboration |
| N-06 | Deliverable masuk kategori Mendekati Deadline (sekali per deliverable)
| PIC collaboration, talent |



| N-07 | Deliverable menjadi Terlambat (sekali per deliverable) | PIC
collaboration, talent |
| N-08 | Pengiriman menjadi Macet (sekali per periode macet) | PIC collaboration
|
| N-09 | Pengiriman berstatus `delivery_failed` atau `returned` | PIC
collaboration |
| N-10 | Collaboration baru dibuat untuk talent (status ≠ `draft`) | Talent |
| N-11 | Pengiriman berstatus `shipped` | Talent |
| N-12 | Status konten menjadi `revision_required` atau submission ditolak |
Talent |
| N-13 | Talent mengubah profil atau alamat | PIC collaboration aktif; jika
tidak ada, semua Admin |



**Nilai yang dapat diatur di `settings`:**



| Key | Default |
|---|---|



| `deadline_warning_days` | 3 |



| `shipment_stuck_days` | 3 |
| `invitation_expiry_hours` | 72 |



### 5.13 Pencarian, Filter, dan Export



| ID | Kebutuhan | Ref |



|---|---|---|



| FR-DAT-01 | Pencarian global di header internal untuk talent (nama, username,
email, telepon) dan collaboration (nomor referensi, nama talent) | BR-DAT-01 |
| FR-DAT-02 | Setiap halaman daftar memiliki filter yang relevan. Filter
tersimpan di URL query string agar hasil filter dapat dibagikan | BR-DAT-02 |
| FR-DAT-03 | Tombol Export (XLSX/CSV) di halaman daftar dan laporan mengekspor
data sesuai filter aktif dan permission pengguna | BR-DAT-03 |
| FR-DAT-04 | Kolom rekening dan NPWP hanya disertakan dalam export oleh Admin
dan Finance | BRL-17 |



| FR-DAT-05 | Export dibatasi 10.000 baris per file [DEFAULT]. Jika melebihi,
pengguna diminta mempersempit filter | NFR |



| FR-DAT-06 | Setiap export dicatat di activity log (pengguna, jenis data,
filter, jumlah baris) | NFR-PDP |


### 5.14 Laporan


| ID | Laporan | Isi | Akses |



|---|---|---|---|
| FR-RPT-01 | Rekap Collaboration | Jumlah per status, campaign, PIC, periode |
Admin, Management |
| FR-RPT-02 | Rekap Produk Barter | Kuantitas dan nilai per produk, campaign,
talent, periode | Admin, Finance, Management |



| FR-RPT-03 | Status Pengiriman | Distribusi status, daftar Macet/bermasalah,
rata-rata hari dari `shipped_at` ke `received_at` | Admin, Management |



| FR-RPT-04 | Penyelesaian Deliverables | Jumlah per status, % tepat waktu
(`published_at` ≤ deadline), daftar terlambat | Admin, Management |



| FR-RPT-05 | Pengajuan & Pembayaran | Per status; total diajukan, dibayar,
outstanding; termin lewat jatuh tempo | Admin, Finance, Management |



| FR-RPT-06 | Ringkasan Campaign | Per campaign: talent, collaboration, nilai
barter, pembayaran, progres deliverables | Management, Admin |



| FR-RPT-07 | Aktivasi Portal Talent | Diundang, aktif, kedaluwarsa, belum
diundang | Admin |



Semua laporan memiliki filter periode dan dapat diekspor.


### 5.15 Activity Log


| ID | Kebutuhan | Ref |



|---|---|---|



| FR-LOG-01 | Sistem mencatat create/update/delete pada seluruh entitas bisnis,
perubahan status, login, logout, gagal login, export, unduh dokumen sensitif,
dan tindakan administratif | BR-LOG-01 |



| FR-LOG-02 | Setiap entri berisi pelaku, waktu, entitas, tindakan, nilai lama,
dan nilai baru | BR-LOG-01 |



| FR-LOG-03 | Field terenkripsi **tidak pernah** disimpan nilainya di log. Log
hanya mencatat "Data rekening diubah" | BRL-17 |



| FR-LOG-04 | Tab Riwayat di halaman detail menampilkan log entitas tersebut
secara kronologis | BR-LOG-02 |



| FR-LOG-05 | Tidak ada antarmuka untuk mengubah atau menghapus log | BR-LOG-03
|


### 5.16 Pengaturan (Superadmin)


| ID | Kebutuhan |



|---|---|



| FR-SET-01 | Manajemen pengguna internal (FR-AUTH-07) |



| FR-SET-02 | Master data: ekspedisi, platform, format konten, niche, jenis
pembayaran (termasuk dokumen wajib) |



| FR-SET-03 | Ambang batas di tabel `settings` |



| FR-SET-04 | Melihat daftar job gagal di queue |



Master data juga dapat dibaca oleh Admin. Penambahan atau perubahannya hanya
oleh Superadmin [DEFAULT].



### 5.17 Perlindungan Data Pribadi



| ID | Kebutuhan | Ref |
|---|---|---|
| FR-PDP-01 | Halaman Pemberitahuan Privasi menjelaskan data apa yang
dikumpulkan, tujuan, siapa yang dapat mengakses, lama penyimpanan, dan cara
mengajukan permintaan hak subjek data. Isi teks disediakan perusahaan **[TBC]**
| NFR-02 |



| FR-PDP-02 | Persetujuan talent dicatat dengan waktu (`privacy_accepted_at`) |
NFR-02 |
| FR-PDP-03 | Superadmin dapat menjalankan **anonimisasi talent** atas
permintaan yang sah:<br>• nama, kontak, alamat, akun sosial, NPWP, dan rekening
diganti atau dihapus;<br>• file KTP/NPWP dihapus;<br>• akun portal
dinonaktifkan;<br>• catatan transaksi (collaboration, pembayaran) tetap ada
untuk kebutuhan akuntansi | NFR-02 |



| FR-PDP-04 | Anonimisasi tidak dapat dibatalkan, membutuhkan konfirmasi ketik
ulang nama talent, dan tercatat di activity log | NFR-02 |



| FR-PDP-05 | Masa retensi dokumen keuangan disesuaikan dengan kewajiban
perpajakan dan akuntansi perusahaan **[TBC – Finance/legal]** | NFR-02 |



## 6. Antarmuka Pengguna



### 6.1 Peta Halaman Area Internal (`/app`)



text
/app                          Dashboard (sesuai role)
/app/talent                   Daftar talent (tab: Semua | KOL | Affiliate)
/app/talent/create
/app/talent/{ulid}            Detail (Profil, Sosial, Alamat, Data Sensitif*,
Akun Portal, Collaboration, Riwayat)
/app/campaign                 Daftar campaign
/app/campaign/{ulid}
/app/collaboration            Daftar collaboration
/app/collaboration/create
/app/collaboration/{ulid}     Detail (Ringkasan, Produk, Pengiriman, Konten,
Pembayaran, Dokumen, Riwayat)
/app/produk                   Master produk
/app/produk/alokasi           Rekap alokasi
/app/pengiriman               Daftar pengiriman
/app/pengiriman/{ulid}
/app/konten                   Daftar deliverables
/app/konten/{ulid}
/app/keuangan/pengajuan       Daftar pengajuan
/app/keuangan/termin          Termin belum dibayar
/app/keuangan/riwayat         Riwayat pembayaran
/app/keuangan/pengajuan/{ulid}
/app/laporan/{jenis}          RPT-01 s.d. RPT-07
/app/pengaturan/pengguna
/app/pengaturan/master/{jenis}
/app/pengaturan/sistem
/app/notifikasi
/app/akun                     Profil sendiri dan password




(*) hanya untuk Admin dan Finance.



Menu sidebar hanya menampilkan item yang diizinkan untuk role pengguna.



### 6.2 Peta Halaman Portal Talent (`/portal`)



text
/portal                       Beranda
/portal/kerja-sama
/portal/kerja-sama/{ulid}
/portal/konten
/portal/konten/{ulid}         Detail + form kirim URL
/portal/pembayaran
/portal/notifikasi
/portal/profil                Profil, alamat, password, privasi




### 6.3 Pedoman UI



1. Satu pustaka komponen bersama (button, input, tabel, badge status, dialog,
toast) dengan dua layout berbeda.



2. Warna badge status konsisten di seluruh aplikasi dan tidak hanya mengandalkan
warna (badge disertai teks).
3. Tabel di area internal berubah menjadi tampilan kartu pada layar < 768px.
4. Target sentuh di portal minimal 44×44 px.



5. Format tampilan:



| Data | Format | Contoh |
|---|---|---|
| Tanggal | `dd MMM yyyy` | 08 Des 2026 |
| Uang | `Rp` dengan pemisah titik | Rp1.250.000 |
| Waktu | WIB | |



6. GSAP dipakai untuk transisi halaman, munculnya dialog/drawer, dan umpan balik
aksi. Durasi ≤ 300 ms. Seluruh animasi dimatikan jika `prefers-reduced-motion`
aktif.



7. Setiap form menampilkan validasi per field dalam Bahasa Indonesia.
8. Tindakan yang tidak dapat dibatalkan (pembatalan pengajuan, koreksi Paid,
anonimisasi) memakai dialog konfirmasi.



### 6.4 Unggah File



| Aturan | Nilai |
|---|---|
| Format | PDF, JPG, JPEG, PNG |
| Ukuran maksimum | 5 MB per file |
| Validasi | Ekstensi **dan** MIME type diperiksa di server |
| Gambar | Metadata EXIF (termasuk lokasi GPS) dihapus saat diunggah [DEFAULT] |
| Jumlah per unggahan | Maksimal 5 file [DEFAULT] |



## 7. Kebutuhan Non-Fungsional



### 7.1 Keamanan



| ID | Kebutuhan |
|---|---|
| NFR-SEC-01 | Seluruh lalu lintas menggunakan HTTPS. HTTP dialihkan ke HTTPS.
Header HSTS aktif |
| NFR-SEC-02 | Otorisasi diperiksa di server (middleware, permission, dan
Policy) pada setiap request, termasuk unduhan file |
| NFR-SEC-03 | Proteksi CSRF, XSS (escaping bawaan React), dan SQL injection
(query builder/Eloquent) tidak boleh dinonaktifkan |
| NFR-SEC-04 | Cookie sesi bersifat `HttpOnly`, `Secure`, dan `SameSite=Lax` |
| NFR-SEC-05 | `APP_DEBUG=false` di Production. Pesan error tidak menampilkan
detail teknis kepada pengguna |
| NFR-SEC-06 | File `.env` dan `APP_KEY` tidak masuk repository. `APP_KEY`
disimpan cadangannya di password manager |



| NFR-SEC-07 | Field sensitif dienkripsi sesuai 3.9 |



| NFR-SEC-08 | Dependensi Composer dan npm diperiksa kerentanannya (`composer
audit`, `npm audit`) sebelum setiap rilis |
| NFR-SEC-09 | Akses SSH ke server hanya dengan key, login root langsung
dinonaktifkan, dan firewall hanya membuka port 22, 80, dan 443 |
| NFR-SEC-10 | Port PostgreSQL tidak terbuka ke internet |
| NFR-SEC-11 | Pengujian otorisasi otomatis wajib mencakup:<br>• talent A tidak
dapat mengakses data talent B;<br>• Management dan Superadmin tidak menerima
field rekening/NPWP;<br>• role non-Finance tidak dapat menandai Paid |



### 7.2 Kinerja



| ID | Kebutuhan |
|---|---|
| NFR-PRF-01 | Respons server untuk halaman daftar dan detail ≤ 1 detik
(persentil 95) pada volume hingga 50.000 collaboration |
| NFR-PRF-02 | Halaman portal termuat ≤ 3 detik pada koneksi 4G |
| NFR-PRF-03 | Semua daftar memakai paginasi di server (default 25 baris) |
| NFR-PRF-04 | Kolom yang sering difilter diberi index: status, foreign key,
deadline, `due_date`, `reference_no`, `created_at` |
| NFR-PRF-05 | Query dashboard tidak boleh memuat seluruh data ke memori.
Agregasi dilakukan di database |
| NFR-PRF-06 | Bundle JavaScript dipecah per area (Internal/Portal), agar talent
tidak mengunduh kode area internal |



### 7.3 Ketersediaan dan Pemulihan



| ID | Kebutuhan |
|---|---|
| NFR-AVL-01 | Target ketersediaan 99% per bulan (downtime maksimal sekitar 7
jam per bulan) |
| NFR-AVL-02 | Deployment dilakukan dengan mode maintenance singkat (`php
artisan down`), sebaiknya di luar jam kerja |
| NFR-AVL-03 | Backup otomatis database dan folder file setiap hari pukul 02.00
WIB, dengan retensi 30 hari |
| NFR-AVL-04 | Backup disimpan di lokasi **di luar VPS** **[TBC lokasi]**.
Backup di server yang sama tidak dianggap backup |
| NFR-AVL-05 | RPO 24 jam, RTO 1 hari kerja |
| NFR-AVL-06 | Uji pemulihan backup dilakukan minimal sekali sebelum go-live,
lalu setiap 3 bulan |



| NFR-AVL-07 | Queue worker otomatis hidup kembali jika berhenti (Supervisor) |



### 7.4 Pemeliharaan



| ID | Kebutuhan |
|---|---|
| NFR-MNT-01 | Kode mengikuti struktur modul pada 3.4. Kode TypeScript memakai
mode `strict` |
| NFR-MNT-02 | Perubahan skema database hanya melalui migration |
| NFR-MNT-03 | Seeder tersedia untuk role, permission, master data awal, dan
data dummy development |
| NFR-MNT-04 | Pengujian otomatis (Pest/PHPUnit) minimal mencakup otorisasi
(NFR-SEC-11), transisi status, perhitungan status pengajuan, dan validasi
kuantitas pengiriman |
| NFR-MNT-05 | README berisi cara setup development, variabel `.env`, prosedur
deploy, prosedur restore backup, dan prosedur rotasi `APP_KEY` |
| NFR-MNT-06 | Log aplikasi di-rotate harian dan disimpan 14 hari |



### 7.5 Usability dan Aksesibilitas



| ID | Kebutuhan |
|---|---|



| NFR-USA-01 | Seluruh teks antarmuka dalam Bahasa Indonesia. Teks dikumpulkan
dalam file terjemahan agar dapat ditambah bahasa lain nanti |



| NFR-USA-02 | Kontras warna teks memenuhi WCAG 2.1 AA |



| NFR-USA-03 | Semua elemen interaktif dapat diakses dengan keyboard di area
internal |
| NFR-USA-04 | Portal dapat digunakan penuh pada lebar layar 360 px |



### 7.6 Perlindungan Data Pribadi
| ID | Kebutuhan |
|---|---|
| NFR-PDP-01 | Data dan backup disimpan di Indonesia |
| NFR-PDP-02 | Prinsip minimisasi: sistem tidak menyimpan NIK sebagai teks; KTP
hanya disimpan sebagai file lampiran |
| NFR-PDP-03 | Akses ke dokumen sensitif dan export tercatat (FR-LOG-01, FR-
DAT-06) |
| NFR-PDP-04 | Jika terjadi kebocoran data, developer segera melapor ke
perusahaan. Prosedur pemberitahuan mengikuti kebijakan perusahaan dan UU PDP
**[TBC]** |
---
## 8. Tugas Terjadwal (Scheduler)
| Kode | Tugas | Jadwal (WIB) | Keterangan |
|---|---|---|---|
| SCH-01 | Periksa deliverables Mendekati Deadline dan Terlambat; kirim N-06 dan
N-07 | Setiap hari 07.00 | Notifikasi dikirim sekali per deliverable per kondisi
|
| SCH-02 | Periksa pengiriman Macet; kirim N-08 | Setiap hari 07.00 | |
| SCH-03 | Tandai undangan kedaluwarsa | Setiap jam | |
| SCH-04 | Hapus notifikasi > 90 hari | Setiap hari 03.00 | |
| SCH-05 | Backup database dan file | Setiap hari 02.00 | `spatie/laravel-
backup` |
| SCH-06 | Bersihkan backup > 30 hari | Setiap hari 02.30 | |
| SCH-07 | Hapus file sementara unggahan yang tidak terpakai > 24 jam | Setiap
hari 04.00 | |
| SCH-08 | Pangkas entri `failed_jobs` > 30 hari | Mingguan | |
Fondasi scheduler dan queue ini juga akan dipakai untuk sinkronisasi resi dan
import Sheets di V1.1.



## 9. Antarmuka Eksternal



| Sistem | Arah | Protokol | V1.0 |
|---|---|---|---|
| SMTP Gmail | Keluar | SMTP/TLS port 587 | Ya |
| Halaman pelacakan ekspedisi | Tautan saja | HTTPS (dibuka pengguna) | Ya
(tanpa API) |
| Lokasi backup eksternal | Keluar | Sesuai penyedia **[TBC]** | Ya |
| API ekspedisi, sosial media, marketplace | Keluar | REST | Tidak (V1.1/V2.0) |



Sistem tidak menyediakan API publik untuk sistem lain (keputusan arsitektur
nomor 25).



## 10. Prosedur UAT dan Go-Live
Karena hanya ada dua environment, UAT dilakukan di server Production **sebelum**
data asli dimasukkan.



1. Deploy aplikasi ke Production dengan domain final dan HTTPS.



2. Jalankan seeder role, permission, dan master data, ditambah seeder data uji.


`3. Uji pengiriman email ke alamat nyata (undangan dan reset password), termasuk memeriksa folder spam. 4. Lakukan UAT oleh perwakilan Admin, Finance, Management, dan 2–3 talent uji coba. Skenario minimal mengikuti kriteria penerimaan BRD bagian 19. 5. Catat dan perbaiki defect. Ulangi sampai tidak ada defect kritis. 6. Uji restore backup (NFR-AVL-06). 7. **Reset sebelum go-live:** jalankan perintah khusus `app:reset-for-golive`. Perintah ini:` 

   - `mengosongkan seluruh tabel bisnis dan file unggahan;` 

   - `mempertahankan master data yang sudah disetujui;` 

   - `membuat ulang akun internal asli.` 

- `Perintah ini **harus** menolak berjalan setelah flag `golive_completed` di `settings` bernilai `true`. 8. Set `golive_completed = true`. 9. Tim mulai menginput data aktif secara manual sampai tanggal cut-off **[TBC]**. 10. Undang talent ke portal secara bertahap.` 


## 11. Ketertelusuran BRD → SRS



| Kelompok BRD | Kebutuhan SRS |
|---|---|
| BR-AUTH-01–10 | FR-AUTH-01–07, FR-INV-01–08 |
| BR-DASH-01–06 | FR-DSH-01–05, FR-PTL-01 |
| BR-TAL-01–09 | FR-TAL-01–06, FR-INV-08 |
| BR-CMP-01–04 | FR-CMP-01–03 |
| BR-COL-01–07 | FR-COL-01–07 |
| BR-PRD-01–06 | FR-PRD-01–05 |
| BR-SHP-01–08 | FR-SHP-01–09, FR-PTL-05 |
| BR-CNT-01–07 | FR-CNT-01–07, FR-PTL-06–07 |
| BR-FIN-01–13 | FR-PAY-01–12 |
| BR-DAT-01–06 | FR-DAT-01–06, FR-COL-02 |
| BR-LOG-01–05 | FR-LOG-01–05, FR-NTF-01–04 |
| BR-TPL-01–10 | FR-PTL-01–11 |
| RPT-01–07 | FR-RPT-01–07 |
| NFR-01–13 (BRD) | NFR-SEC, NFR-PRF, NFR-AVL, NFR-MNT, NFR-USA, NFR-PDP, FR-PDP
|



## 12. Hal yang Masih Terbuka



| ID | Hal | Dampak ke SRS | Status |
|---|---|---|---|
| SRS-TBC-01 | Domain production | Email, HTTPS, URL undangan | Open |
| SRS-TBC-02 | Lokasi backup di luar VPS (di Indonesia) | NFR-AVL-04 | Open |
| SRS-TBC-03 | Teks Pemberitahuan Privasi | FR-PDP-01 | Open |
| SRS-TBC-04 | Dokumen wajib per jenis pembayaran (OI-16) | FR-PAY-03 | Open |
| SRS-TBC-05 | Pencatatan PPh (OI-15) | FR-PAY, model data | Open |
| SRS-TBC-06 | Talent boleh melihat nilai barter produk? | FR-PTL-03 | Open |
| SRS-TBC-07 | Perubahan alamat oleh talent perlu persetujuan Admin? (OI-17) |
FR-PTL-09 | Open |
| SRS-TBC-08 | Konfirmasi terima dari talent langsung final atau perlu
verifikasi (BRL-19) | FR-PTL-05; default: perlu verifikasi | Open |
| SRS-TBC-09 | Durasi timeout sesi | FR-AUTH-06 | Open |
| SRS-TBC-10 | Masa retensi dokumen keuangan | FR-PDP-05 | Open |
| SRS-TBC-11 | Approval konten sebelum tayang (OI-03) | 5.8 | Open |
| SRS-TBC-12 | Tanggal cut-off input manual | Bagian 10 | Open |
| SRS-ROADMAP-01 | 2FA/TOTP, recovery code, dan reset 2FA | Tidak termasuk V1.0; tinjau setelah V1.0 | Deferred |



## Lampiran A. Permission dan Pemetaan Role

| Permission | Superadmin | Admin | Finance | Management | Talent |
|---|:-:|:-:|:-:|:-:|:-:|
| `users.manage` | ✓ | | | | |
| `settings.manage` | ✓ | | | | |
| `master.view` | ✓ | ✓ | ✓ | ✓ | |
| `talents.view` | ✓ | ✓ | ✓ | ✓ | |
| `talents.manage` | | ✓ | | | |
| `talents.view_sensitive` | | ✓ | ✓ | | |
| `talents.invite` | | ✓ | | | |
| `talents.anonymize` | ✓ | | | | |
| `campaigns.view` | ✓ | ✓ | ✓ | ✓ | |
| `campaigns.manage` | | ✓ | | | |
| `collaborations.view` | ✓ | ✓ | ✓ | ✓ | |
| `collaborations.manage` | | ✓ | | | |
| `products.view` | ✓ | ✓ | ✓ | ✓ | |
| `products.manage` | | ✓ | | | |
| `shipments.view` | ✓ | ✓ | | ✓ | |
| `shipments.manage` | | ✓ | | | |
| `deliverables.view` | ✓ | ✓ | | ✓ | |
| `deliverables.manage` | | ✓ | | | |
| `payments.view` | ✓ | ✓ | ✓ | ✓ | |
| `payments.create` | | ✓ | | | |
| `payments.view_bank` | | ✓ | ✓ | | |
| `payments.mark_paid` | | | ✓ | | |
| `payments.add_note` | | | ✓ | | |
| `reports.operational` | | ✓ | | ✓ | |
| `reports.finance` | | ✓ | ✓ | ✓ | |
| `reports.management` | | | | ✓ | |
| `export.data` | ✓ | ✓ | ✓ | ✓ | |
| `activity_log.view` | ✓ | ✓ | ✓ | ✓ | |
| `system.jobs.view` | ✓ | | | | |
| `portal.access` | | | | | ✓ |

**Catatan:**

1. Talent tidak menggunakan permission data internal. Seluruh akses portal dikendalikan oleh `portal.access` dan Policy kepemilikan (FR-PTL-11).
2. Finance dengan `collaborations.view` hanya melihat collaboration yang memiliki pengajuan pembayaran. Batasan ini diterapkan oleh Policy.
3. Activity log yang terlihat dibatasi oleh Policy sesuai cakupan role (lihat matriks BRD bagian 9).



## Lampiran B. Variabel Environment Utama

| Variabel | Contoh / Keterangan |
|---|---|
| `APP_NAME` | `KOL & Affiliate Management` |
| `APP_ENV` | `local` / `production` |
| `APP_KEY` | Dibuat sekali; **wajib dicadangkan** |
| `APP_DEBUG` | `false` di production |
| `APP_URL` | `https://[domain]` |
| `APP_TIMEZONE` | `UTC` (tampilan dikonversi ke WIB) |
| `DB_CONNECTION` | `pgsql` |
| `QUEUE_CONNECTION` | `database` |
| `SESSION_LIFETIME` | `120` |
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_ENCRYPTION` | `smtp.gmail.com` / `587` / `tls` |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | Alamat Gmail / App Password |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Alamat pengirim / nama tampilan |
| `BACKUP_DISK` | Disk tujuan backup **[TBC]** |

