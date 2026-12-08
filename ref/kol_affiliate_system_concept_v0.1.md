# KOL & Affiliate Management System

## Dokumen Ringkasan Konsep, Ruang Lingkup, dan Roadmap Versi

**Status dokumen:** Draft awal untuk review dan dasar rancangan UI\
**Versi dokumen:** 0.1\
**Tanggal:** 8 Desember 2026\
**Catatan:** Dokumen ini merupakan rangkuman konsep awal. Dokumen ini
**belum** merupakan BRD, PRD, SRS, ERD, atau spesifikasi teknis final.
**Dokumen ini bersifat historis dan telah digantikan sebagai acuan kebutuhan
oleh [BRD v0.2](./brd_kol_affiliate_system_v0.2.md) serta SRS v0.2.** Jika
contoh proses atau istilah di sini berbeda, ikuti BRD v0.2.

------------------------------------------------------------------------

## 1. Latar Belakang

Departemen KOL & Affiliate saat ini menjalankan proses pencarian dan
pendekatan talent secara manual. Kerja sama dilakukan dengan memberikan
produk perusahaan secara gratis sebagai barter atas konten atau
aktivitas promosi. Tim departemen memantau proses kerja sama, pengiriman
produk, kewajiban konten, serta melakukan follow-up kepada talent.

Pembayaran yang memerlukan proses keuangan ditangani oleh Finance. Ke
depannya, pengajuan dan approval Finance akan dilakukan melalui aplikasi
dengan role Finance tersendiri.

Data operasional saat ini dikelola menggunakan Google Sheets. Format dan
struktur Sheets yang berjalan belum ditetapkan sebagai standar final dan
akan dipetakan pada tahap analisis berikutnya.

Aplikasi yang direncanakan bertujuan menyatukan informasi dan aktivitas
tersebut dalam satu tempat agar status kerja sama mudah dipantau,
tanggung jawab lebih jelas, dan informasi dapat digunakan untuk
kebutuhan operasional maupun pelaporan manajemen.

## 2. Visi dan Tujuan Sistem

Membangun **KOL & Affiliate Management System** sebagai aplikasi
terpusat untuk mengelola siklus kerja sama perusahaan dengan KOL dan
Affiliate, mulai dari pencatatan talent, campaign, kesepakatan, alokasi
produk, pengiriman, kewajiban konten, pengajuan pembayaran, hingga
pelaporan.

Tujuan utama:

1.  Memusatkan data KOL, Affiliate, campaign, produk, dan kerja sama.
2.  Menyediakan pemantauan status kerja sama secara menyeluruh.
3.  Melacak produk yang dialokasikan dan dikirim kepada talent.
4.  Memantau kewajiban konten, deadline, tautan publikasi, dan status
    verifikasi.
5.  Menyediakan alur pengajuan dan approval pembayaran yang melibatkan
    Finance.
6.  Menyediakan dashboard dan laporan sesuai kebutuhan operasional serta
    manajemen.
7.  Mengurangi ketergantungan pada pencarian informasi dari banyak
    spreadsheet, chat, dan catatan terpisah.
8.  Menyiapkan fondasi integrasi API eksternal secara bertahap tanpa
    menjadikan integrasi tersebut sebagai syarat MVP.

## 3. Gambaran Proses Bisnis Saat Ini

Berdasarkan informasi awal, proses kerja secara garis besar adalah:

1.  Tim KOL & Affiliate mencari calon KOL atau Affiliate secara mandiri.
2.  Tim menghubungi talent dan membahas kemungkinan kerja sama.
3.  Jika disepakati, perusahaan memberikan produk secara gratis sebagai
    barter value atas konten atau aktivitas promosi.
4.  Tim mencatat talent, produk, kesepakatan, dan kewajiban promosi.
5.  Produk disiapkan dan dikirimkan kepada talent.
6.  Tim memantau status pengiriman dan melakukan follow-up bila
    diperlukan.
7.  Talent menerima produk dan membuat atau mempublikasikan konten
    sesuai kesepakatan.
8.  Tim memantau deadline, status konten, dan bukti publikasi.
9.  Jika terdapat komponen pembayaran yang perlu diproses, tim
    mengajukan permintaan melalui aplikasi kepada Finance.
10. Finance melakukan pemeriksaan dan approval sesuai kewenangannya.
11. Tim memantau status proses pembayaran.
12. Data kerja sama dan hasil aktivitas digunakan untuk evaluasi serta
    pelaporan.

Proses di atas adalah gambaran awal (*high-level process*), bukan alur
final yang sudah divalidasi dengan seluruh pihak terkait.

## 4. Prinsip dan Konsep Dasar Sistem

### 4.1 Collaboration sebagai pusat pencatatan

Objek utama sistem adalah **Collaboration**, yaitu satu catatan
kesepakatan kerja sama antara perusahaan dan seorang talent untuk
campaign atau aktivitas tertentu.

Satu talent dapat memiliki beberapa collaboration dalam periode berbeda.
Satu collaboration dapat mencakup satu atau lebih produk dan satu atau
lebih kewajiban konten.

Setiap collaboration idealnya menghubungkan:

-   Talent.
-   Campaign atau program, jika ada.
-   Jenis kerja sama.
-   Kesepakatan atau barter value.
-   Produk dan kuantitas.
-   Pengiriman produk.
-   Deliverables atau kewajiban konten.
-   Status pembayaran, jika ada.
-   Catatan, dokumen, dan riwayat aktivitas.

### 4.2 Master talent terpadu

KOL dan Affiliate disimpan dalam satu master talent. Seorang talent
dapat memiliki tipe KOL, Affiliate, atau keduanya. Jenis aktivitas atau
kerja sama ditentukan pada masing-masing collaboration, bukan dengan
membuat identitas talent yang terpisah.

### 4.3 Status dipisahkan berdasarkan proses

Status kerja sama tidak boleh hanya bergantung pada satu status umum.
Setidaknya status berikut dikelola secara independen:

-   Status collaboration.
-   Status persiapan dan pengiriman produk.
-   Status deliverables/konten.
-   Status pengajuan dan pembayaran Finance.
-   Status performa, pada versi yang mendukung analitik.

Contoh: produk dapat berstatus *Delivered*, konten *Published*,
sementara pengajuan pembayaran masih *Pending Finance Approval*.

### 4.4 Riwayat aktivitas

Perubahan status penting perlu memiliki catatan waktu dan pelaku
perubahan. Riwayat ini membantu tim mengetahui apa yang terjadi, kapan
terjadi, dan siapa yang melakukan pembaruan.

### 4.5 Manual-first, integration-ready

MVP harus tetap dapat digunakan tanpa API eksternal. Data pengiriman,
tautan konten, dan metrik dasar dapat dicatat manual. Integrasi API
ditambahkan setelah kebutuhan, akses, biaya, dan kelayakan teknis
divalidasi.

------------------------------------------------------------------------

## 5. Roadmap Pengembangan per Versi

Roadmap berikut merupakan usulan prioritas awal. Isi dan batas setiap
versi dapat disesuaikan setelah proses review dan validasi kebutuhan.

## 5.1 V1.0 --- MVP: Core Operations

**Tujuan:** menggantikan pencatatan operasional yang tersebar dengan
satu aplikasi yang dapat digunakan untuk mengelola talent, kerja sama,
pengiriman, konten, dan alur Finance secara manual-terstruktur.

### Modul V1.0

#### A. Authentication & Role Access

-   Login dan logout.
-   Pengelolaan akun pengguna.
-   Hak akses berdasarkan role.
-   Pembatasan akses data dan tindakan sesuai tanggung jawab.

#### B. Dashboard Operasional

-   Ringkasan jumlah talent.
-   Ringkasan collaboration aktif.
-   Ringkasan pengiriman berdasarkan status.
-   Ringkasan deliverables berdasarkan status.
-   Ringkasan pengajuan Finance berdasarkan status.
-   Daftar pekerjaan yang perlu ditindaklanjuti dan deadline terdekat.

#### C. Talent Management

-   Master data KOL dan Affiliate.
-   Tipe talent: KOL, Affiliate, atau keduanya.
-   Informasi kontak dan profil.
-   Platform dan username/URL akun sosial media.
-   Kategori atau niche.
-   Status talent, misalnya Prospect, Active, Inactive.
-   Catatan internal dan riwayat collaboration.

#### D. Campaign Management

-   Membuat dan mengelola campaign/program.
-   Nama, deskripsi, periode, tujuan, PIC, dan status.
-   Menghubungkan collaboration dengan campaign.
-   Campaign bersifat opsional untuk collaboration yang tidak terkait
    campaign formal.

#### E. Collaboration Management

-   Membuat collaboration untuk talent.
-   Menentukan jenis kerja sama: KOL atau Affiliate.
-   Mencatat tanggal kesepakatan dan PIC.
-   Mencatat barter value atau nilai produk.
-   Mencatat catatan dan lampiran kesepakatan bila diperlukan.
-   Mengelola status collaboration.
-   Menampilkan ringkasan seluruh proses dalam satu halaman detail
    collaboration.

#### F. Product Management

-   Master data produk.
-   Nama/kode produk dan informasi dasar.
-   Mencatat produk yang dialokasikan untuk setiap collaboration.
-   Kuantitas produk.
-   Nilai produk/barter value jika diketahui.
-   Mencatat catatan pengeluaran atau pemenuhan produk.

**Asumsi bisnis:** produk yang diberikan kepada KOL/Affiliate merupakan
produk gratis sebagai kompensasi/barter atas aktivitas promosi, bukan
barang pinjaman yang wajib dikembalikan.

#### G. Shipment Tracking --- Manual

-   Mencatat satu atau lebih pengiriman untuk collaboration.
-   Memilih ekspedisi.
-   Mencatat nomor resi/AWB.
-   Tanggal pengiriman dan estimasi penerimaan jika tersedia.
-   Status pengiriman yang diperbarui manual.
-   Tanggal diterima dan bukti penerimaan jika tersedia.
-   Riwayat perubahan status.
-   Catatan kendala dan follow-up.

Status awal yang diusulkan: - Pending Preparation. - Ready to Ship. -
Shipped. - In Transit. - Out for Delivery. - Delivered. - Delivery
Failed. - Returned. - Cancelled.

Daftar status final perlu disesuaikan dengan proses operasional dan
istilah ekspedisi.

#### H. Content & Deliverables Tracking --- Manual

-   Mencatat satu atau lebih deliverables untuk setiap collaboration.
-   Platform, format konten, jumlah, deskripsi/brief, dan deadline.
-   URL konten setelah dipublikasikan.
-   Tanggal publikasi.
-   Bukti publikasi atau lampiran bila diperlukan.
-   Status konten dan catatan review.
-   Reminder atau penanda keterlambatan.

Status awal yang diusulkan: - Not Started. - In Progress. - Draft
Submitted. - Under Review. - Revision Required. - Approved. -
Scheduled. - Published. - Rejected. - Overdue.

Status final dapat disederhanakan atau disesuaikan setelah alur approval
konten dikonfirmasi.

**Batasan V1.0:** sistem mencatat status dan informasi konten secara
manual. Pengambilan insight otomatis dari Instagram, TikTok, atau
platform lain tidak termasuk MVP.

#### I. Finance Request & Approval

-   Tim KOL & Affiliate membuat pengajuan pembayaran dari collaboration.
-   Mencatat jenis dan nominal pengajuan, alasan, dokumen pendukung,
    serta informasi yang diperlukan Finance.
-   Finance dapat meninjau pengajuan.
-   Finance dapat menyetujui, menolak, atau meminta revisi.
-   Tim dapat melihat status dan catatan Finance.
-   Mencatat status pembayaran dan tanggal pembayaran.
-   Riwayat keputusan dan perubahan status.

Status awal yang diusulkan: - Draft. - Submitted. - Under Review. -
Revision Requested. - Approved. - Rejected. - Processing Payment. -
Partially Paid. - Paid. - Cancelled.

**Catatan:** tidak semua collaboration barter produk memiliki pembayaran
tunai. Pengajuan Finance hanya digunakan jika terdapat kebutuhan
pembayaran yang memang harus diproses.

#### J. Search, Filter, dan Export

-   Pencarian talent dan collaboration.
-   Filter berdasarkan talent type, campaign, PIC, status, platform, dan
    periode.
-   Export data terpilih ke XLSX/CSV.
-   Menyiapkan kebutuhan import data awal dari Google Sheets, setelah
    format sumber dipetakan.

#### K. Activity Log & Notifications dasar

-   Riwayat perubahan status dan aktivitas penting.
-   Notifikasi di dalam aplikasi untuk pengajuan Finance, revisi,
    deadline, dan tindak lanjut.
-   Mekanisme notifikasi eksternal seperti email atau WhatsApp dapat
    dipertimbangkan kemudian.

### Yang tidak termasuk V1.0

-   Pengambilan insight konten otomatis dari Instagram/TikTok.
-   Sinkronisasi performa Affiliate otomatis dari TikTok Shop atau
    Shopee.
-   Tracking ekspedisi otomatis melalui API.
-   Integrasi langsung ke sistem Finance/ERP perusahaan.
-   Otomatisasi outreach atau pencarian KOL.
-   Social listening atau pencarian creator otomatis.
-   Perhitungan ROI lintas platform yang membutuhkan data performa
    otomatis.

------------------------------------------------------------------------

## 5.2 V1.1 --- Operational Automation & Courier Integration

**Tujuan:** mengurangi pembaruan manual pada proses operasional yang
paling sering dilakukan.

### Modul dan peningkatan

-   Integrasi tracking ekspedisi melalui API langsung atau aggregator,
    jika akses dan kelayakan provider sudah dikonfirmasi.
-   Dukungan ekspedisi yang diprioritaskan berdasarkan volume pengiriman
    perusahaan, misalnya J&T, JNE, Lion Parcel, dan ekspedisi lain yang
    digunakan.
-   Sinkronisasi status pengiriman terjadwal atau webhook jika didukung
    provider.
-   Penyimpanan shipment event/history dari respons API.
-   Pemetaan status provider ke status internal aplikasi.
-   Penanganan nomor resi tidak valid, API gagal, rate limit, dan status
    tidak dikenal.
-   Reminder otomatis untuk pengiriman bermasalah atau terlalu lama
    tidak berubah.
-   Peningkatan notifikasi dan audit trail.
-   Import data historis dari Google Sheets dengan validasi dan laporan
    data yang gagal diimpor.

**Catatan:** integrasi courier ditempatkan setelah MVP agar aplikasi
tetap dapat berjalan sejak awal tanpa menunggu akses API dari
masing-masing ekspedisi.

------------------------------------------------------------------------

## 5.3 V2.0 --- Content Insight & Affiliate Performance

**Tujuan:** menyediakan pengukuran performa konten dan aktivitas
Affiliate yang lebih terstruktur. Sesuai prioritas awal, fitur
monitoring insight tidak masuk MVP dan baru menjadi fokus V2.0.

### A. Content Performance

-   Menyimpan metrik performa konten per deliverable.
-   Pengambilan metrik melalui API jika platform, jenis akun,
    permission, dan persetujuan pemilik akun memungkinkan.
-   Dukungan input manual atau upload laporan sebagai fallback.
-   Riwayat snapshot metrik agar perkembangan performa dapat
    dibandingkan dari waktu ke waktu.
-   Metrik yang dapat dipertimbangkan: views, reach, impressions, likes,
    comments, shares, saves, dan engagement rate, sesuai ketersediaan
    masing-masing platform.
-   Tanggal dan sumber pengambilan data dicatat agar angka dapat
    ditelusuri.

### B. Platform Integration

Integrasi dievaluasi per platform, bukan diasumsikan semua data tersedia
melalui satu API.

-   Instagram: Meta/Instagram API untuk akun dan insight yang memenuhi
    persyaratan akses.
-   TikTok: TikTok API yang sesuai untuk profil/video dan permission
    yang tersedia.
-   TikTok Shop: API seller/affiliate yang tersedia untuk akun, region,
    dan scope yang disetujui.
-   Shopee: API atau mekanisme ekspor resmi yang tersedia bagi
    akun/program perusahaan.

### C. Affiliate Performance

-   Tracking link atau kode affiliate jika tersedia.
-   Clicks.
-   Orders dan valid orders.
-   Cancelled/refunded orders jika tersedia.
-   Produk terjual.
-   GMV/revenue yang teratribusi.
-   Komisi estimasi, approved, dan paid jika sumber data menyediakan.
-   Performa per Affiliate, produk, dan periode.

### D. Analytics

-   Performa per talent.
-   Performa per platform.
-   Performa per campaign.
-   Perbandingan biaya/barter value dengan hasil yang tersedia.
-   Engagement rate dan metrik turunan lain dengan definisi perhitungan
    yang terdokumentasi.
-   ROI hanya ditampilkan jika data biaya dan revenue yang teratribusi
    cukup valid.

**Catatan penting:** API sosial media dan marketplace memiliki batasan
akses, jenis akun, izin pengguna, cakupan wilayah, endpoint, serta
kebijakan yang dapat berubah. Setiap integrasi harus melalui validasi
teknis dan legal/operasional sebelum dijanjikan sebagai fitur.

------------------------------------------------------------------------

## 5.4 V2.1 --- Advanced Reporting & Workflow

**Tujuan:** meningkatkan kualitas pengambilan keputusan dan efisiensi
proses lintas departemen.

Fitur yang dapat dipertimbangkan: - Dashboard management yang lebih
komprehensif. - Analisis tren bulanan dan antar-campaign. - Analisis
efektivitas barter value dan biaya. - Segmentasi talent berdasarkan
niche dan performa. - Rekomendasi talent untuk campaign berdasarkan data
historis. - Budget monitoring dan realisasi. - Workflow approval
tambahan jika dibutuhkan. - Integrasi email atau kanal notifikasi
lain. - Sinkronisasi data yang lebih matang dan pemantauan kesehatan
integrasi.

------------------------------------------------------------------------

## 6. Role dan Hak Akses Pengguna

Lima role awal yang diusulkan:

  -----------------------------------------------------------------------
  Role                    Pengguna                Tujuan utama
  ----------------------- ----------------------- -----------------------
  Developer / Superadmin  Tim developer atau      Konfigurasi teknis dan
                          pengelola teknis sistem administrasi sistem

  Admin                   Tim departemen KOL &    Mengelola operasional
                          Affiliate               dan seluruh data
                                                  departemen

  User                    KOL/Affiliate yang      Melihat informasi kerja
                          bekerja sama dengan     sama dan memperbarui
                          perusahaan              informasi yang diminta

  Finance                 Tim Finance             Memeriksa dan memproses
                                                  pengajuan pembayaran

  Management              Pimpinan/manajemen      Melihat dashboard dan
                                                  laporan tanpa mengubah
                                                  data
  -----------------------------------------------------------------------

### 6.1 Developer / Superadmin

Akses: - Mengelola konfigurasi aplikasi. - Mengelola akun dan role
pengguna. - Mengelola master konfigurasi sistem. - Melihat log teknis
dan audit. - Mengelola konfigurasi integrasi API. - Melakukan tindakan
administratif tingkat sistem.

Prinsip: akses superadmin digunakan untuk kebutuhan teknis, bukan untuk
menjalankan pekerjaan operasional harian. Tindakan sensitif tetap perlu
tercatat di audit log.

### 6.2 Admin --- Departemen KOL & Affiliate

Akses: - Mengelola master talent. - Mengelola campaign. - Membuat dan
mengelola collaboration. - Mengelola data produk dan alokasi produk. -
Mencatat serta memperbarui pengiriman. - Mengelola deliverables dan
status konten. - Melakukan follow-up dan mencatat aktivitas. - Membuat
pengajuan Finance. - Melihat status dan catatan pengajuan Finance. -
Melihat dashboard dan laporan operasional. - Mengelola import/export
sesuai kewenangan.

Admin tidak otomatis memiliki hak untuk menyetujui pengajuan Finance
miliknya sendiri.

### 6.3 User --- KOL/Affiliate

Role ini ditujukan untuk talent eksternal yang diberikan akun akses,
bukan staf internal.

Akses yang diusulkan: - Melihat profil dan informasi kerja sama miliknya
sendiri. - Melihat produk yang akan atau telah dikirim. - Melihat
informasi pengiriman yang relevan. - Memperbarui konfirmasi penerimaan
produk jika diminta. - Melihat brief, deliverables, dan deadline. -
Mengirim URL atau bukti publikasi. - Melihat status review atau revisi
konten. - Melihat informasi pembayaran yang relevan jika memang
diizinkan.

Batasan: - Hanya dapat mengakses data miliknya sendiri. - Tidak dapat
melihat talent lain, data internal, nilai kerja sama pihak lain, atau
laporan departemen. - Tidak dapat mengubah status internal seperti
approval Finance atau status verifikasi Admin. - Hak akses final perlu
ditentukan setelah proses onboarding talent dipastikan.

### 6.4 Finance

Akses: - Melihat pengajuan pembayaran yang masuk. - Melihat informasi
collaboration dan dokumen pendukung yang diperlukan untuk verifikasi. -
Meminta revisi atau informasi tambahan. - Menyetujui atau menolak
pengajuan sesuai kewenangan. - Memperbarui status proses pembayaran. -
Mencatat tanggal, nominal, dan referensi/bukti pembayaran sesuai
kebijakan perusahaan. - Melihat riwayat pengajuan dan pembayaran. -
Melihat laporan Finance yang relevan.

Finance tidak perlu memiliki akses untuk mengubah data talent, campaign,
produk, atau deliverables.

### 6.5 Management --- View Only

Akses: - Melihat dashboard ringkasan. - Melihat laporan campaign,
talent, shipment, content, dan Finance sesuai cakupan akses yang
disetujui. - Melihat tren dan indikator kinerja. - Menggunakan filter
periode, campaign, platform, dan kategori.

Batasan: - Tidak dapat membuat, mengubah, atau menghapus data. - Tidak
dapat menyetujui pengajuan Finance. - Tidak dapat mengubah status
operasional.

------------------------------------------------------------------------

## 7. Gambaran Menu Aplikasi

Struktur menu berikut adalah usulan awal untuk membantu perancangan UI
di Google Stitch. Susunan dan penamaan menu belum final.

``` text
KOL & AFFILIATE MANAGEMENT SYSTEM
│
├── Dashboard
│
├── Talent
│   ├── All Talent
│   ├── KOL
│   └── Affiliate
│
├── Campaign
│   ├── Campaign List
│   └── Campaign Detail
│
├── Collaboration
│   ├── All Collaboration
│   ├── Create Collaboration
│   └── Collaboration Detail
│
├── Products
│   ├── Product List
│   └── Product Allocation
│
├── Shipment
│   ├── Shipment List
│   └── Shipment Detail
│
├── Content & Deliverables
│   ├── Content List
│   └── Content Detail
│
├── Finance
│   ├── Payment Requests
│   ├── Approval Queue
│   └── Payment History
│
├── Reports
│   ├── Operational Reports
│   └── Management Reports
│
└── Settings
    ├── Users & Roles
    ├── Master Data
    └── Integration Settings
```

Menu dan halaman yang tampil harus menyesuaikan role. Contohnya, talent
eksternal tidak melihat menu internal Admin, Finance, atau Management.

------------------------------------------------------------------------

## 8. Konsep Dashboard Berdasarkan Role

### Admin

Fokus pada pekerjaan harian: - Collaboration aktif. - Talent yang perlu
di-follow-up. - Produk belum dikirim. - Pengiriman dalam perjalanan atau
bermasalah. - Produk sudah diterima tetapi konten belum
dipublikasikan. - Deliverables mendekati deadline atau overdue. -
Pengajuan Finance yang perlu dibuat atau ditindaklanjuti.

### User --- KOL/Affiliate

Fokus pada kewajiban pribadi: - Kerja sama aktif. - Informasi produk dan
pengiriman. - Brief dan deadline. - Deliverables yang harus
diselesaikan. - Status review konten. - Informasi pembayaran yang boleh
dilihat.

### Finance

Fokus pada antrean pengajuan: - Pengajuan baru. - Menunggu
pemeriksaan. - Memerlukan revisi. - Disetujui dan menunggu pembayaran. -
Pembayaran sebagian atau selesai. - Riwayat keputusan dan pembayaran.

### Management

Fokus pada ringkasan dan pengawasan: - Jumlah collaboration dan talent
aktif. - Distribusi status pengiriman. - Penyelesaian deliverables. -
Nilai produk/barter dan pengajuan pembayaran. - Ringkasan campaign. -
Performa konten/Affiliate setelah modul analitik tersedia.

### Developer / Superadmin

Fokus pada administrasi teknis: - Pengguna dan role. - Konfigurasi
sistem. - Status integrasi. - Log dan audit teknis.

------------------------------------------------------------------------

## 9. Data dan Integrasi Eksternal

### 9.1 Database utama

Rekomendasi awal adalah menggunakan database relasional seperti
PostgreSQL atau MySQL sebagai sumber data utama aplikasi.

PostgreSQL menjadi rekomendasi awal, tetapi keputusan final dapat
dilakukan pada tahap perancangan teknis.

### 9.2 Google Sheets

Google Sheets tetap dapat digunakan sebagai sarana pendukung: - Import
data awal dari spreadsheet yang sudah ada. - Export data dan laporan. -
Pengolahan data ad hoc oleh tim yang berwenang.

Google Sheets tidak direkomendasikan sebagai database transaksi utama
untuk aplikasi jangka panjang. Database aplikasi menjadi sumber data
utama (*single source of truth*).

Format spreadsheet yang berjalan saat ini masih perlu diperiksa sebelum
pemetaan dan migrasi data ditetapkan.

### 9.3 Courier / Shipment API

Target integrasi potensial: - J&T. - JNE. - Lion Parcel. - Ekspedisi
lain yang digunakan perusahaan.

Pendekatan: - Integrasi langsung ke API masing-masing ekspedisi, atau -
Menggunakan aggregator tracking yang mendukung ekspedisi terkait.

Kelayakan harus diverifikasi berdasarkan akses API, kerja sama/akun,
cakupan layanan, biaya, batas request, dan dukungan webhook atau
polling.

### 9.4 Social Media dan Marketplace API

Target evaluasi untuk V2.0: - Meta/Instagram API. - TikTok API. - TikTok
Shop Open API. - Shopee API atau mekanisme laporan resmi yang tersedia.

Akses data bergantung pada jenis akun, otorisasi pemilik akun,
permission/scope, jenis endpoint, wilayah, dan kebijakan platform.

Sistem harus menyediakan input manual atau import file sebagai
alternatif jika API tidak tersedia.

------------------------------------------------------------------------

## 10. Asumsi Awal dan Hal yang Belum Diputuskan

Asumsi berikut digunakan hanya untuk menyusun konsep awal:

1.  Produk yang diberikan kepada KOL/Affiliate adalah produk gratis
    sebagai barter value dan tidak wajib dikembalikan.
2.  Tim KOL & Affiliate mengelola proses kerja sama dan follow-up
    operasional.
3.  Finance memiliki role sendiri dan melakukan approval pengajuan
    pembayaran di aplikasi.
4.  KOL/Affiliate dapat memperoleh akun eksternal, tetapi kebutuhan
    login dan cakupan aksesnya masih perlu divalidasi.
5.  Data saat ini berada di Google Sheets, tetapi struktur kolom dan
    kualitas datanya belum dianalisis.
6.  V1.0 menggunakan pembaruan manual untuk tracking pengiriman dan
    konten.
7.  Monitoring insight konten dan performa Affiliate otomatis ditunda ke
    V2.0.
8.  Integrasi courier direncanakan setelah MVP, dengan prioritas
    berdasarkan ekspedisi yang paling sering digunakan.
9.  Sistem perlu mendukung collaboration tanpa campaign formal.
10. Satu talent dapat memiliki beberapa collaboration dan satu
    collaboration dapat memiliki beberapa produk serta deliverables.
11. Nilai barter produk perlu dicatat jika tersedia, tetapi metode
    penentuan nilai dan sumber datanya belum ditetapkan.
12. Tidak semua kerja sama menghasilkan pengajuan pembayaran tunai.

### Hal yang perlu divalidasi pada tahap berikutnya

-   Apakah semua talent eksternal akan memperoleh akun login?
-   Apakah talent dapat mengonfirmasi penerimaan produk melalui
    aplikasi?
-   Apakah konten harus melalui approval sebelum dipublikasikan, atau
    hanya diverifikasi setelah tayang?
-   Apakah ada kontrak atau dokumen kesepakatan formal?
-   Apakah satu collaboration dapat melibatkan lebih dari satu alamat
    atau pengiriman?
-   Bagaimana proses pengajuan pembayaran, dokumen wajib, dan approval
    berjenjang di Finance?
-   Apakah Admin boleh melihat seluruh pengajuan Finance atau hanya
    pengajuan departemennya?
-   Apakah ada pembatasan data tertentu untuk Management?
-   Ekspedisi apa yang paling sering digunakan?
-   Platform mana yang paling penting untuk performa Affiliate?
-   Bagaimana nilai produk/barter ditentukan dan dicatat?
-   Apakah ada target, KPI, atau SLA untuk posting dan follow-up?

------------------------------------------------------------------------

## 11. Batas Dokumen Ini

Dokumen ini hanya menetapkan gambaran konsep, prinsip sistem, pembagian
role awal, usulan modul, dan roadmap versi.

Dokumen ini **belum menetapkan**: - Business Requirement Document
(BRD). - Product Requirement Document (PRD). - Software Requirements
Specification (SRS). - Entity Relationship Diagram (ERD). - Struktur
tabel dan field database final. - Detail API contract. - Detail UI/UX
final. - Aturan bisnis dan validasi final. - Estimasi biaya, timeline,
dan kapasitas infrastruktur.

Dokumen-dokumen tersebut disusun setelah konsep ini direview dan ruang
lingkup awal disepakati.

------------------------------------------------------------------------

## 12. Fokus Review Saat Ini

Sebelum masuk ke BRD, PRD, dan SRS, review dokumen ini dengan fokus
pada:

1.  Apakah gambaran proses bisnis sudah sesuai dengan pekerjaan
    departemen?
2.  Apakah pembagian V1.0, V1.1, dan V2.0 sudah tepat?
3.  Apakah lima role yang diusulkan sudah sesuai?
4.  Apakah batas akses User eksternal (KOL/Affiliate), Finance, dan
    Management sudah tepat?
5.  Apakah modul MVP sudah cukup untuk menggantikan pencatatan
    operasional saat ini?
6.  Apakah ada proses atau modul penting yang belum tercakup?

**Prioritas utama:** menyepakati ruang lingkup V1.0 sebagai MVP sebelum
merinci kebutuhan fungsional dan merancang database.
