# Implementation Plan: Persiapan QA dan MVP V1.0

Tanggal rencana: 15 Des 2026 · Status: **rencana, belum dikerjakan**
Branch kerja: satu branch per bagian, dibuat dari `development`, lalu di-merge ke `development`. `staging` dan `master` hanya diubah atas permintaan user.
Acuan: BRD v0.2 §19 (kriteria penerimaan), SRS v0.2 (FR-DAT-01, FR-PDP-03/04, §8, §10, NFR-AVL, NFR-MNT-06).

## 1. Tujuan

Aplikasi siap diuji QA sebagai MVP V1.0. Untuk itu:

- Kebutuhan wajib yang belum ada harus dilengkapi.
- QA mendapat data demo yang terasa hidup dan bertema brand asli.
- QA mendapat panduan skenario uji.
- Perlengkapan go-live harus siap.

## 2. Keputusan yang sudah ada

| # | Topik | Keputusan |
|---|---|---|
| K1 | Dashboard Management (BR-DASH-04 / FR-DSH-03) | **Ditunda ke V2** (dikonfirmasi user 15 Des 2026). Dicatat resmi di dokumen QA sebagai "di luar cakupan V1", agar QA tidak mencatatnya sebagai defect. |
| K2 | Login Google (FR-AUTH-08) | Prioritas Could, di luar V1.0 (sesuai SRS). |
| K3 | Insight konten, invoice | V2 (keputusan sebelumnya). |
| K4 | Tracking ekspedisi via API | V1.1 (BRD §20). Di V1 resi membuka halaman lacak resmi. |

## 3. Ringkasan pekerjaan dan urutan

| Urutan | Bagian | Branch | Kebutuhan |
|---|---|---|---|
| 1 | Konfigurasi log dan email | `chore/konfigurasi-produksi` | NFR-MNT-06, SRS §3.10 |
| 2 | Pencarian global di header | `feature/pencarian-global` | FR-DAT-01 (Must) |
| 3 | Anonimisasi talent | `feature/anonimisasi-talent` | FR-PDP-03, FR-PDP-04 |
| 4 | Seeder demo Little Joy (realtime dan bisa diproyeksikan) | `feature/seeder-little-joy` | Kebutuhan QA dan demo |
| 5 | Uji ujung ke ujung dan dokumen skenario QA | `test/siklus-kerja-sama` | BRD §19 butir 2, NFR-MNT-04 |
| 6 | Backup otomatis | `feature/backup` | NFR-AVL-03/04/06, SCH-05/06 |
| 7 | Perintah reset sebelum go-live | `feature/reset-golive` | SRS §10 butir 7 dan 8 |
| 8 | Naik ke `staging` untuk QA | (merge) | |

Bagian 1 sampai 3 tidak saling bergantung. Bagian 4 sebaiknya setelah 2 dan 3, agar data demo ikut menguji keduanya. Bagian 5 memakai seeder dari bagian 4 untuk akun dan master data.

---

## 4. Bagian 1: Konfigurasi log dan email

**Kondisi sekarang:** `.env.example` memakai `LOG_STACK=single` (satu file log yang terus membesar) dan `MAIL_MAILER=log`, sehingga email tidak benar-benar terkirim.

**Perubahan:**

- **Log:** `.env.example` diubah ke `LOG_STACK=daily` dan `LOG_DAILY_DAYS=14` (NFR-MNT-06).
- **Email:** isian SMTP contoh di `.env.example`, tanpa kredensial. Ditambah catatan di README: undangan talent dan reset password butuh SMTP sungguhan di server QA (SRS §10 butir 3).
- **Sesi:** `SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT` dijelaskan di README untuk server ber-HTTPS (NFR-SEC-04).
- **Pengecekan konfigurasi:** perintah `app:cek-konfigurasi` (opsional, kecil) untuk memeriksa:
  - `APP_DEBUG=false`
  - HTTPS
  - mailer bukan `log`
  - queue worker hidup
  - scheduler berjalan

  Hasilnya ditampilkan sebagai daftar lolos/gagal. Berguna sebelum QA dan go-live.

**Test:** test untuk perintah `app:cek-konfigurasi` (bila dibuat).

---

## 5. Bagian 2: Pencarian global di header (FR-DAT-01)

**Kebutuhan:** dari halaman mana pun di area internal, pengguna bisa mencari:

- **Talent:** nama, username sosial, email, telepon.
- **Kerja sama:** nomor referensi, nama talent.

**Kondisi sekarang:**

- Setiap halaman daftar sudah punya pencarian sendiri.
- `SearchTerm` dan endpoint `internal.talent.lookup` (`/app/talent/cari`, dipakai pemilih talent di form kerja sama) sudah ada.

### Rancangan

- **Pemicu:**
  - Desktop: kotak "Cari talent atau kerja sama" di header, dengan pintasan `Ctrl+K` / `⌘K`.
  - Ponsel: tombol ikon kaca pembesar yang membuka dialog layar penuh.
- **Dialog hasil:** kombobox yang dapat diakses keyboard (pola yang sama dengan pemilih talent). Hasil dikelompokkan:
  - **Talent:** nama, username utama, status.
  - **Kerja sama:** nomor referensi, nama talent, status.

  Isinya maksimal 5 per kelompok, ditambah tautan "Lihat semua hasil", yang membuka halaman daftar dengan `?cari=` terisi.
- **Endpoint baru `GET /app/cari?q=`:**
  - Mengembalikan JSON.
  - Minimal 2 karakter, debounce 250 ms.
  - Hanya mengembalikan kelompok yang boleh dilihat pengguna (`talents.view`, `collaborations.view`).
  - Finance memakai aturan yang sama dengan daftar kerja sama: hanya kerja sama yang punya pengajuan.
- **Kolom yang dicari:**
  - Telepon dicocokkan setelah dinormalkan: `08…` sama dengan `628…`.
  - NPWP dan rekening **tidak** ikut dicari karena terenkripsi dan sensitif.
- **Kinerja:**
  - Memakai index yang sudah ada (`email`, `phone`).
  - Untuk `name` dan `reference_no`: `ILIKE` dengan batas hasil.
  - Target respons di bawah 300 ms pada data demo.
- **Peran tanpa izin talent maupun kerja sama:** kotak pencarian tidak ditampilkan.

### Berkas

- `app/Http/Controllers/Internal/GlobalSearchController.php`
- `app/Domain/Shared/Search/GlobalSearch.php`
- `resources/js/components/internal/global-search.tsx`
- Penambahan di `internal-layout.tsx`

### Test (Pest)

- Hasil per kelompok sesuai izin role.
- Finance hanya melihat kerja sama yang punya pengajuan.
- Telepon `08` dan `62` cocok.
- Query di bawah 2 karakter mengembalikan kosong.
- Management tanpa izin kerja sama tidak melihat kelompok itu.

---

## 6. Bagian 3: Anonimisasi talent (FR-PDP-03, FR-PDP-04)

**Kebutuhan:**

- Superadmin dapat menganonimkan talent atas permintaan yang sah (UU PDP).
- Proses ini tidak bisa dibatalkan, butuh ketik ulang nama talent, dan tercatat di activity log.
- Izin `talents.anonymize` sudah ada, fiturnya belum.

### Data yang diubah (hasil cek skema)

| Tabel | Kolom | Tindakan |
|---|---|---|
| `talents` | `name` | Diganti `Talent anonim #<id>` |
| `talents` | `email`, `phone`, `npwp`, `bank_name`, `bank_account_number`, `bank_account_holder`, `internal_notes` | Dikosongkan |
| `talent_social_accounts` | semua | Dihapus |
| `talent_addresses` | `recipient_name`, `phone`, `address_line`, `postal_code` | Dihapus (baris alamat dihapus) |
| `talent_documents` (KTP, NPWP) | file dan baris | File dihapus dari disk privat, baris dihapus |
| `talent_invitations` | `email` | Undangan dibatalkan, email dikosongkan |
| `users` (akun portal) | `name`, `email`, `password` | Akun dinonaktifkan, email diganti `anonim+<id>@invalid`, sesi diputus |
| `shipments` | `recipient_name`, `recipient_phone`, `address_text` | Diganti `[dianonimkan]` |
| `payment_requests` | `recipient_name`, `bank_*` | **Lihat keputusan A2** |
| `activity_log` | nilai lama/baru yang memuat data pribadi talent ini | **Lihat keputusan A3** |

Kerja sama, alokasi, konten (link publik), dan angka pembayaran **tetap ada**, agar laporan dan riwayat keuangan tetap utuh.

### Rancangan

- **Action:** `app/Domain/Talent/Actions/AnonymizeTalent.php`, dijalankan dalam satu transaksi database. File dihapus setelah commit.
- **Antarmuka:** di detail talent ada bagian "Zona berbahaya", hanya untuk pemilik izin `talents.anonymize`. Isinya:
  - Penjelasan dampaknya.
  - Kolom ketik ulang nama talent.
  - Tombol "Anonimkan talent" (merah).
- **Syarat penolakan:** proses ditolak bila talent masih punya kerja sama aktif (Disepakati atau Berjalan) atau termin yang belum dibayar.
- **Setelah dianonimkan:**
  - Talent berstatus Nonaktif.
  - Halaman detail menampilkan penanda "Dianonimkan pada <tanggal> oleh <nama>".
  - Form ubah talent terkunci.
- **Activity log:**
  - Satu entri `talent.anonymized`, berisi pelaku, waktu, dan alasan (wajib, maksimal 500 karakter), tanpa nilai data pribadi.
  - Log ini tidak bisa diubah (FR-LOG-05).

### Test

- Semua kolom pada tabel di atas benar-benar kosong atau terganti.
- File KTP/NPWP hilang dari disk.
- Akun portal tidak bisa login.
- Ketik nama yang salah ditolak.
- Role tanpa izin mendapat 403.
- Ditolak bila masih ada kerja sama aktif atau termin belum dibayar.
- Laporan dan total pembayaran tidak berubah.
- Entri log tidak memuat data pribadi.

---

## 7. Bagian 4: Seeder demo Little Joy

### Tujuan

Data demo memakai tema brand asli **Little Joy Indonesia** (MPASI), dengan tiga sifat:

- **Terasa realtime:** ada aktivitas "hari ini" dan "beberapa jam lalu".
- **Bisa diproyeksikan:** ada data ke depan, seperti campaign mendatang, deadline konten, dan jatuh tempo termin 1 sampai 3 bulan ke depan, sehingga grafik umur termin dan tren bulanan terisi.
- **Konten asli:** link konten berasal dari video atau post Instagram/TikTok yang nyata, sehingga pratinjau embed menampilkan isi sungguhan.

### Kondisi sekarang

- `RealisticDemoSeeder` (815 baris) sudah punya mesin yang tepat:
  - Kejadian dijadwalkan per tanggal relatif terhadap "sekarang", lalu dijalankan berurutan dengan waktu sistem dimundurkan, semuanya lewat action aplikasi.
  - Riwayat status, nomor referensi, dan activity log konsisten.
  - Kejadian setelah "sekarang" tidak dijalankan.
- Yang perlu diganti adalah **isinya**: produk fiktif (skincare, gadget), campaign generik, dan link konten acak (`tiktok.com/@demo/...`).
- `DatabaseSeeder` hanya menjalankan data demo saat `APP_ENV=local`. Server QA (`staging`) tidak akan mendapat data demo.

### Rancangan

1. **Pisahkan isi dari mesin.**
   - Katalog, campaign, ide konten, dan daftar link dipindah ke `database/seeders/data/little-joy.php`.
   - `RealisticDemoSeeder` membaca file tersebut. Tema lain bisa ditambah tanpa mengubah mesin.
2. **Katalog produk Little Joy.** Nama berasal dari situs resmi littlejoy.id. Harga belum terbaca dari situs, **lihat keputusan S2**.

   | SKU (usulan) | Nama | Kategori |
   |---|---|---|
   | LJ-SES-SLM | Salmon Egg Seaweed | MPASI siap saji |
   | LJ-FRM-CBF | Cheese Beef Frame | MPASI siap saji |
   | LJ-FRM-CTP | Chicken Tempe Frame | MPASI siap saji |
   | LJ-SPX-GLD | Suppamix Gold | Bumbu dan pelengkap MPASI |
   | LJ-PTM-SLM | Potamix Salmon | MPASI siap saji |
   | LJ-PTM-BEF | Potamix Beef | MPASI siap saji |
   | LJ-FRK-01 / 04 / 05 | Furikake by Little Joy (3 varian) | Bumbu dan pelengkap MPASI |
   | JB-WFR / JB-BRD / JB-CRK | Joyibites wafer, breadstick, crackers | Camilan anak |
   | LJ-HMP-BDAY | BDay Hampers | Paket hadiah |

3. **Niche talent:**
   - Parenting, ibu dan bayi, MPASI, kuliner keluarga, ditambah sebagian kecil lifestyle.
   - Ide konten disesuaikan, misalnya "Reels resep MPASI dengan %s", "TikTok GTM anak teratasi dengan %s", "Story unboxing BDay Hampers".
4. **Campaign.** Tanggal relatif terhadap hari seeding:
   - **Lampau:** sekitar 6 bulan, 5 campaign. Contoh: "MPASI Pertama Juli", "Promo 9.9 Furikake", "MomJoy 2.0".
   - **Berjalan:** 2 campaign. Contoh: "Harbolnas 12.12", "BDay Hampers Akhir Tahun".
   - **Mendatang:** 2 campaign berstatus Draft atau Aktif dengan tanggal mulai 2 sampai 10 minggu ke depan. Contoh: "Imlek Family Bites", "Ramadan Sahur Si Kecil".
5. **Kesan realtime:**
   - Hari terakhir diisi kejadian dengan jam yang tersebar sampai beberapa jam sebelum seeding, sehingga muncul notifikasi "3 jam lalu" dan log aktivitas pagi ini.
   - Tersedia antrean kerja nyata untuk Admin dan Finance: konfirmasi terima menunggu verifikasi, draft menunggu review, termin jatuh tempo minggu ini, dan pengiriman macet.
   - **Opsional (keputusan S4):** perintah terjadwal `app:demo-tick`, hanya aktif bila `DEMO_MODE=true`. Setiap pagi perintah ini memajukan beberapa proses yang sedang berjalan (paket diterima, draft dikirim, termin dibayar) dan membuat 1 sampai 2 kerja sama baru. Dengan begitu server QA terus terlihat hidup tanpa seeding ulang.
6. **Bisa diproyeksikan:**
   - Deliverable aktif punya deadline tersebar 1 sampai 60 hari ke depan.
   - Termin belum dibayar punya jatuh tempo 1 sampai 90 hari ke depan, sehingga semua kelompok di grafik umur termin terisi: lewat, 7 hari, 30 hari, dan lebih lama.
   - Volume kerja sama dibuat naik bertahap per bulan, dengan lonjakan di bulan campaign, sehingga grafik bulanan punya tren yang terbaca.
7. **Link konten asli.**
   - Disimpan sebagai daftar di file data. Setiap link dipakai sekali untuk konten Tayang.
   - Bila daftar habis, konten Tayang berikutnya memakai ulang link secara bergiliran.
   - Draft tetap memakai link Google Drive contoh, karena draft memang bukan konten publik.
   - Link yang sudah terverifikasi (dari grid Instagram publik @littlejoyindonesia, dibaca 15 Des 2026):

     | Sumber | URL |
     |---|---|
     | @littlejoyindonesia (reel) | https://www.instagram.com/littlejoyindonesia/reel/DgxVZrLx6Vm/ |
     | @littlejoyindonesia (post) | https://www.instagram.com/littlejoyindonesia/p/DguBbdTDjFG/ |
     | @littlejoyindonesia (post) | https://www.instagram.com/littlejoyindonesia/p/DgsD68CEaIT/ |
     | @joyibites.id (reel) | https://www.instagram.com/joyibites.id/reel/DgpYV0dh7-p/ |
     | @joyibites.id (reel) | https://www.instagram.com/joyibites.id/reel/Dghp443hMdJ/ |
     | @furikake.bylittlejoy (post) | https://www.instagram.com/furikake.bylittlejoy/p/DbaiHRik8wj/ |
     | Kreator (kolaborasi, reel) | https://www.instagram.com/theresiaindriani/reel/Dg2NUwQBZ4T/ |
     | Kreator (kolaborasi, reel) | https://www.instagram.com/meidisonatha/reel/Dg1QoB_xMdE/ |
     | Kreator (kolaborasi, reel) | https://www.instagram.com/kikakidsclub/reel/Dgrtj0LBzJ1/ |

   - **Kendala TikTok:** halaman profil TikTok @littlejoyindonesia menahan pembacaan otomatis (cek bot), sehingga belum ada satu pun link video TikTok yang terverifikasi. Akun Instagram `@littlejjoyindonesia` (dua huruf j) tidak ditemukan; yang ada `@littlejoyindonesia`. **Lihat keputusan S1.**
   - **Verifikasi sebelum dipakai:** semua link dicek dengan membuka pratinjau embed di aplikasi (Instagram dan TikTok), lalu dicatat di file data bersama tanggal cek.
8. **Data demo di server QA.**
   - Syarat `environment('local')` diganti dengan flag `DEMO_DATA=true` di `.env`, sehingga `staging` bisa diisi data demo dan `production` tetap tidak bisa.
   - Akun demo (`admin@kol.test` dan lainnya) tetap dipakai, dan panduan QA mencantumkannya.
9. **Determinisme:** seed acak tetap, sehingga hasil seeding sama setiap kali dijalankan pada tanggal yang sama. Ini memudahkan QA melaporkan defect berdasarkan nomor referensi.

**Test:**

- Seeder berjalan tanpa error di SQLite in-memory dengan volume kecil (mode `--ringan`).
- Setelah seeding, setiap kelompok grafik umur termin terisi.
- Ada kejadian bertanggal hari ini.
- Semua link konten Tayang berasal dari daftar terverifikasi.

---

## 8. Bagian 5: Uji ujung ke ujung dan dokumen skenario QA

### Test otomatis siklus penuh (BRD §19 butir 2)

`tests/Feature/EndToEnd/CollaborationLifecycleTest.php` menjalankan seluruh siklus lewat HTTP, berganti aktor di setiap langkah:

1. Admin mengundang talent. Talent membuka tautan, mengaktifkan akun, dan menyetujui privasi.
2. Admin membuat kerja sama (Disepakati), alokasi produk, lalu pengiriman.
3. Pengiriman Dalam pengiriman. Talent mengonfirmasi terima dari portal. Admin memverifikasi (Diterima).
4. Admin membuat deliverable. Talent mengirim draft. Admin menyetujui. Talent mengirim link tayang. Admin memverifikasi (Tayang).
5. Admin membuat pengajuan dengan termin DP dan Pelunasan. Finance menandai keduanya Paid (Lunas).
6. Admin menyelesaikan kerja sama (Selesai), dengan cek BRL-07 lolos.

Di setiap langkah dicek: status, notifikasi yang terkirim ke penerima yang benar, entri activity log, dan bahwa talent lain tidak bisa melihat data ini.

### Dokumen untuk QA: `docs/qa/skenario-uji-v1.md`

- **Cara mengakses:** URL server QA, akun per role, akun talent uji, dan cara mereset data demo.
- **Skenario per modul dan role:** langkah, data uji, dan hasil yang diharapkan. Skenarionya diturunkan dari BRD §19 dan FR yang berprioritas Must.
- **Matriks hak akses:** tabel yang harus dicek QA, termasuk NFR-SEC-11.
- **Di luar cakupan V1:** Dashboard Management (V2), Login Google, insight konten, invoice, dan tracking API ekspedisi (V1.1). Catatan ini agar QA tidak mencatatnya sebagai defect.
- **Format laporan defect:** tingkat (kritis, mayor, minor), langkah, hasil yang diharapkan dan yang didapat, serta screenshot.
- **Kriteria lulus:** tidak ada defect kritis yang terbuka (BRD §19 butir 6).

---

## 9. Bagian 6: Backup otomatis (NFR-AVL-03/04/06, SCH-05/06)

- **Paket:** `spatie/laravel-backup`.
  - Isi backup: database PostgreSQL (`pg_dump`) dan folder unggahan (`storage/app/private`, `storage/app/public`).
- **Jadwal (WIB):**
  - `backup:run` setiap hari pukul 02.00.
  - `backup:clean` pukul 02.30, menyimpan 30 hari.
  - `backup:monitor` setiap hari.
- **Lokasi:** disk lokal, ditambah disk di luar VPS (S3-compatible). Data harus tetap di Indonesia (NFR-PDP-01). **Lihat keputusan B1.**
- **Kegagalan backup:** dicatat ke tabel `system_errors` dan tampil di halaman Sistem (pemantauan yang sudah ada), ditambah email ke Superadmin bila SMTP tersedia.
- **Enkripsi arsip:** zip diberi password dari `BACKUP_ARCHIVE_PASSWORD`, karena arsip memuat data sensitif.
- **Prosedur restore:** ditulis di README, lalu diuji sekali sebelum go-live (NFR-AVL-06), dan hasilnya dicatat.

**Test:** test konfigurasi (jadwal terdaftar, disk benar). Backup sungguhan dicoba manual di server QA.

---

## 10. Bagian 7: Perintah reset sebelum go-live (SRS §10 butir 7 dan 8)

- **`php artisan app:reset-for-golive`:**
  - **Pengaman:**
    - Menolak berjalan bila setelan `golive_completed = true`.
    - Meminta konfirmasi ketik `RESET`. Opsi `--force` hanya untuk otomatisasi.
    - Menolak bila `APP_ENV=local`, agar tidak dijalankan tanpa sengaja saat pengembangan.
  - **Yang dikosongkan:** seluruh tabel bisnis (talent, kerja sama, produk, pengiriman, konten, pembayaran, notifikasi, activity log, `system_errors`), dikosongkan berurutan sesuai foreign key, ditambah folder unggahan.
  - **Yang dipertahankan:** master data, role dan hak akses (termasuk yang sudah diatur di UI), serta setelan ambang batas.
  - **Akun internal:** dibuat ulang dari file `storage/app/golive-users.json` (nama, email, role), yang diisi user dan tidak masuk repo. Setiap akun mendapat email "atur password" (tautan reset), tanpa password yang ditulis di mana pun.
- **`php artisan app:tandai-golive`:** mengisi `golive_completed = true`. Setelah itu reset tidak bisa dijalankan lagi.

**Test:**

- Data bisnis kosong. Master data dan hak akses tetap.
- Akun dibuat ulang dan email reset terkirim (fake).
- Perintah menolak setelah ditandai go-live.
- Perintah menolak tanpa konfirmasi.

---

## 11. Bagian 8: Naik ke `staging` untuk QA

1. **Selesai di `development`:** semua bagian 1 sampai 7 di-merge ke `development`, lalu test, lint, dan build dijalankan.
2. **Merge ke `staging`:** `development` di-merge ke `staging` (atas persetujuan user).
3. **Server QA:**
   - `.env` diatur: `APP_ENV=staging`, `DEMO_DATA=true`, `DEMO_MODE=true` bila S4 disetujui, SMTP, `LOG_STACK=daily`.
   - Lalu jalankan `migrate --seed`, queue worker, dan scheduler.
4. **Pengecekan:** `app:cek-konfigurasi`, lalu satu kali uji manual siklus penuh di server QA.
5. **Serah ke QA:** URL server, akun, dan `docs/qa/skenario-uji-v1.md`.

---

## 12. Keputusan yang dibutuhkan dari user

| # | Topik | Usulan bila tidak ada arahan lain |
|---|---|---|
| S1 | Link video TikTok asli | TikTok menahan pembacaan otomatis. Mohon kirim 10 sampai 20 link video dari aplikasi TikTok (Bagikan, lalu Salin tautan), dan bila ada, link reel Instagram kolaborasi lain. Tanpa itu, konten TikTok di demo tetap memakai link contoh. |
| S2 | Harga (nilai acuan) produk Little Joy | Harga tidak terbaca dari situs. Mohon daftar harga, atau saya pakai perkiraan yang ditandai "perkiraan" di deskripsi produk. |
| S3 | Talent di data demo | **Talent fiktif** (nama, kontak, dan rekening palsu) dengan link konten asli. Kreator asli (mis. Theresia Indriani) tidak dijadikan data talent, karena data kontak dan rekening palsu atas nama orang sungguhan tidak pantas. Akibatnya, nama pembuat di embed bisa berbeda dengan nama talent di aplikasi. |
| S4 | `app:demo-tick` (data terus bergerak setiap hari) | Dibuat, hanya aktif bila `DEMO_MODE=true`. |
| A1 | Syarat anonimisasi | Ditolak bila masih ada kerja sama aktif atau termin belum dibayar. |
| A2 | Data rekening di pengajuan pembayaran milik talent yang dianonimkan | Nama penerima dan bank tetap disimpan sebagai catatan keuangan. Nomor rekening dikosongkan. Masa retensi menunggu Finance/legal (FR-PDP-05, SRS-TBC-10). |
| A3 | Data pribadi di activity log lama | Nilai nama, telepon, dan email talent di log lama diganti `[dianonimkan]`. Ini pengecualian dari FR-LOG-05 yang dicatat di log itu sendiri, karena UU PDP mewajibkan penghapusan. |
| B1 | Lokasi backup di luar VPS | Object storage S3-compatible di region Indonesia. Penyedia dipilih user. Sampai ada keputusan, backup hanya lokal. |
| G1 | Daftar akun internal asli untuk go-live | Diisi user di `storage/app/golive-users.json` saat go-live. |

## 13. Risiko

- **Link Instagram/TikTok bisa dihapus atau diprivat** oleh pemiliknya. Pratinjau di aplikasi lalu menampilkan "Pratinjau tidak tersedia" (perilaku yang sudah ada). Daftar link dicek ulang sebelum demo.
- **Embed Instagram di server QA** butuh domain HTTPS, dan sebagian browser memblokir embed pihak ketiga. Ini perilaku normal, bukan defect.
- **Server QA tanpa scheduler:** pengingat dan backup tidak berjalan, dan `app:cek-konfigurasi` akan menandainya.
