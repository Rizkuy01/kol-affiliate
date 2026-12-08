# Business Requirements Document (BRD)

## KOL & Affiliate Management System

| Atribut | Keterangan |
|---|---|
| **Nama dokumen** | Business Requirements Document – KOL & Affiliate Management System |
| **Versi** | 0.2 (Draft) |
| **Tanggal** | 8 Desember 2026 |
| **Status** | Draft untuk review stakeholder |
| **Dokumen sumber historis** | [Dokumen Konsep v0.1](./kol_affiliate_system_concept_v0.1.md) |
| **Pemilik dokumen** | [Nama – Departemen KOL & Affiliate] |
| **Penyusun** | [Nama] |

> **Acuan bisnis utama:** BRD v0.2. Jika terdapat perbedaan antara dokumen ini,
> SRS, mockup, atau dokumen konsep, keputusan dan ruang lingkup bisnis di BRD ini
> yang berlaku.

### Riwayat Revisi

| Versi | Tanggal | Penyusun | Perubahan |
|---|---|---|---|
| 0.1 | 8 Des 2026 | [Nama] | Draft awal BRD berdasarkan dokumen konsep v0.1 |
| 0.2 | 8 Des 2026 | [Nama] | Keputusan OI-01 (data awal diinput manual, import Sheets di V1.1), OI-02 (portal talent penuh di V1.0), OI-04 (Finance mencatat Paid/Unpaid per termin termasuk DP; approval berjenjang ditunda; rekening hanya diketahui Admin dan Finance) |

### Konvensi Penandaan

- **[TBC]** – *To Be Confirmed*: perlu divalidasi dengan stakeholder sebelum BRD disetujui.
- **Prioritas** menggunakan MoSCoW:
  - **Must**: wajib ada agar MVP dapat menggantikan proses saat ini.
  - **Should**: penting, tetapi MVP tetap dapat berjalan tanpanya.
  - **Could**: diinginkan jika waktu dan sumber daya memungkinkan.
  - **Won't (V1.0)**: tidak dikerjakan di V1.0, direncanakan untuk versi berikutnya.

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen

Dokumen ini mendefinisikan kebutuhan bisnis untuk KOL & Affiliate Management System, dengan fokus pada **V1.0 (MVP)**. BRD ini menjawab pertanyaan *apa* yang dibutuhkan bisnis dan *mengapa*. Detail *bagaimana* sistem dibangun akan dijabarkan dalam PRD, SRS, dan dokumen desain teknis.

### 1.2 Pembaca Dokumen

| Pembaca | Kepentingan |
|---|---|
| Departemen KOL & Affiliate | Memvalidasi proses, kebutuhan operasional, dan prioritas |
| Finance | Memvalidasi alur pengajuan dan pencatatan pembayaran |
| Management | Menyetujui ruang lingkup, tujuan, dan ukuran keberhasilan |
| Tim Developer / IT | Memahami kebutuhan sebagai dasar PRD, SRS, dan estimasi |
| Desainer UI/UX | Memahami pengguna, alur, dan kebutuhan per role |

### 1.3 Ruang Lingkup Dokumen

BRD ini mencakup:

- Kebutuhan bisnis rinci untuk **V1.0 (MVP)**.
- Kebutuhan tingkat tinggi untuk V1.1, V2.0, dan V2.1 sebagai arah pengembangan.

BRD ini tidak mencakup:

- Desain database (ERD).
- API contract.
- Desain UI final.
- Estimasi biaya dan timeline.

---

## 2. Latar Belakang Bisnis

Departemen KOL & Affiliate mencari dan mendekati talent (KOL dan Affiliate) secara manual. Kerja sama umumnya berbentuk **barter**: perusahaan memberikan produk secara gratis sebagai imbalan atas konten atau aktivitas promosi. Produk tersebut tidak wajib dikembalikan. Pada kasus tertentu terdapat komponen pembayaran yang harus diproses oleh Finance, termasuk pembayaran dengan uang muka (DP).

Data operasional saat ini dikelola di Google Sheets dengan struktur yang belum terstandar. Informasi pendukung juga tersebar di chat dan catatan pribadi.

## 3. Permasalahan Bisnis

| ID | Permasalahan | Dampak |
|---|---|---|
| PB-01 | Data talent, kerja sama, pengiriman, dan konten tersebar di beberapa spreadsheet, chat, dan catatan | Waktu terbuang untuk mencari informasi; risiko data tidak konsisten atau hilang |
| PB-02 | Tidak ada satu tampilan status kerja sama dari awal hingga selesai | Sulit mengetahui posisi tiap kerja sama; follow-up terlewat |
| PB-03 | Pengiriman produk dipantau manual tanpa riwayat yang terstruktur | Kendala pengiriman terlambat diketahui; sulit menelusuri produk yang sudah keluar |
| PB-04 | Kewajiban konten dan deadline tidak terpantau secara sistematis | Konten terlambat atau tidak dipublikasikan tanpa terdeteksi |
| PB-05 | Pengajuan pembayaran ke Finance tidak memiliki alur dan jejak yang jelas | Status pembayaran sulit dilacak; dokumen tercecer |
| PB-06 | Pelaporan ke manajemen membutuhkan rekap manual | Laporan lambat, rawan salah, dan sulit dibandingkan antarperiode |
| PB-07 | Riwayat perubahan dan pelakunya tidak tercatat | Akuntabilitas rendah; sulit melakukan audit |
| PB-08 | Komunikasi dengan talent (resi, brief, tautan konten, konfirmasi terima) berlangsung di chat yang tersebar | Informasi mudah hilang; tim harus menagih ulang secara manual |

## 4. Tujuan Bisnis dan Ukuran Keberhasilan

### 4.1 Tujuan Bisnis

| ID | Tujuan | Terkait |
|---|---|---|
| TB-01 | Memusatkan data talent, campaign, produk, dan kerja sama dalam satu sistem sebagai *single source of truth* | PB-01 |
| TB-02 | Menyediakan pemantauan status kerja sama secara menyeluruh dalam satu tampilan | PB-02 |
| TB-03 | Melacak produk yang dialokasikan dan dikirim kepada talent | PB-03 |
| TB-04 | Memantau kewajiban konten, deadline, dan bukti publikasi | PB-04 |
| TB-05 | Menyediakan alur pengajuan dan pencatatan pembayaran yang terdokumentasi | PB-05 |
| TB-06 | Menyediakan dashboard dan laporan tanpa rekap manual | PB-06 |
| TB-07 | Mencatat riwayat aktivitas dan perubahan status beserta pelakunya | PB-07 |
| TB-08 | Menyediakan portal bagi talent untuk melihat kewajiban dan mengirim informasi secara langsung | PB-08 |
| TB-09 | Menyiapkan fondasi integrasi API eksternal secara bertahap | – |

### 4.2 Ukuran Keberhasilan (KPI Proyek)

Target berikut adalah usulan dan perlu disepakati **[TBC]**.

| ID | Indikator | Target usulan | Waktu pengukuran |
|---|---|---|---|
| KPI-01 | Collaboration aktif yang tercatat di sistem (bukan di Sheets) | 100% | 1 bulan setelah go-live |
| KPI-02 | Pengiriman yang memiliki nomor resi dan status terkini | ≥ 95% | 1 bulan setelah go-live |
| KPI-03 | Deliverables yang memiliki deadline tercatat | 100% | 1 bulan setelah go-live |
| KPI-04 | Pengajuan pembayaran yang diproses melalui aplikasi | 100% | 1 bulan setelah go-live |
| KPI-05 | Waktu menyiapkan laporan bulanan untuk Management | Berkurang ≥ 50% dari kondisi saat ini | 2 bulan setelah go-live |
| KPI-06 | Spreadsheet operasional yang tidak lagi dipakai sebagai pencatatan utama | Seluruh spreadsheet operasional | 2 bulan setelah go-live |
| KPI-07 | Talent aktif yang telah mengaktifkan akun portal | ≥ 70% **[TBC]** | 2 bulan setelah go-live |
| KPI-08 | URL konten yang dikirim langsung oleh talent melalui portal | ≥ 50% **[TBC]** | 2 bulan setelah go-live |

> Baseline kondisi saat ini (misalnya waktu penyusunan laporan) perlu diukur sebelum go-live agar KPI-05 dapat dibandingkan.

---

## 5. Stakeholder dan Pengguna

### 5.1 Stakeholder

| Stakeholder | Peran dalam proyek | Kepentingan utama |
|---|---|---|
| Kepala Departemen KOL & Affiliate | Business owner | Efisiensi operasional, visibilitas kerja sama |
| Tim KOL & Affiliate | Pengguna utama | Kemudahan pencatatan dan follow-up |
| Finance | Pengguna | Kelengkapan dokumen dan pencatatan pembayaran |
| Management | Sponsor dan pengguna laporan | Visibilitas biaya, aktivitas, dan hasil |
| Tim Developer / IT | Pelaksana teknis | Kejelasan kebutuhan, keamanan, dan pemeliharaan |
| KOL / Affiliate | Pengguna eksternal | Kejelasan kewajiban, pengiriman, dan pembayaran |

### 5.2 Role Pengguna

| Role | Pengguna | Tujuan utama |
|---|---|---|
| Superadmin | Tim developer / pengelola teknis | Konfigurasi teknis dan administrasi sistem |
| Admin | Tim KOL & Affiliate | Mengelola operasional dan seluruh data departemen |
| User (Talent) | KOL/Affiliate eksternal | Melihat informasi kerja sama miliknya, mengonfirmasi penerimaan produk, dan mengirim bukti konten |
| Finance | Tim Finance | Memeriksa pengajuan dan mencatat status pembayaran |
| Management | Pimpinan | Melihat dashboard dan laporan tanpa mengubah data |

---

## 6. Proses Bisnis

### 6.1 Kondisi Saat Ini (As-Is)

1. Tim mencari calon talent secara mandiri.
2. Tim menghubungi talent dan membahas kerja sama.
3. Jika disepakati, kesepakatan dicatat di spreadsheet atau chat.
4. Produk disiapkan dan dikirim; nomor resi dicatat manual dan dikirim ke talent lewat chat.
5. Tim memantau pengiriman dan melakukan follow-up secara manual.
6. Talent membuat dan mempublikasikan konten, lalu mengirim tautan lewat chat.
7. Tim memeriksa konten dan mencatat tautannya.
8. Jika ada pembayaran, tim mengajukannya ke Finance di luar sistem.
9. Data direkap manual untuk evaluasi dan laporan.

### 6.2 Kondisi yang Diharapkan (To-Be)

1. **Talent dicatat** di master talent sebagai Prospect.
2. **Collaboration dibuat** untuk talent, dengan atau tanpa campaign.
3. **Talent diundang ke portal** dan mengaktifkan akunnya.
4. **Produk dialokasikan** ke collaboration, berikut kuantitas dan nilai barter.
5. **Pengiriman dicatat** oleh Admin, termasuk ekspedisi, resi, dan status. Talent dapat melihat informasi pengiriman di portal, lalu **mengonfirmasi penerimaan**.
6. **Deliverables dicatat**, termasuk platform, format, brief, dan deadline. Talent melihat brief dan deadline di portal. Sistem menandai deliverables yang mendekati deadline atau terlambat.
7. **Konten dipublikasikan.** Talent mengirim URL dan bukti melalui portal (atau Admin menginputnya), lalu Admin memverifikasi.
8. **Jika ada pembayaran**, Admin membuat pengajuan dari collaboration, lengkap dengan termin (misalnya DP dan Pelunasan) dan dokumen pendukung.
9. **Finance mencatat pembayaran** dengan menandai setiap termin Paid ketika sudah dibayar. Talent dapat melihat status pembayarannya di portal.
10. **Collaboration ditutup** setelah seluruh kewajiban selesai.
11. **Dashboard dan laporan** tersedia langsung dari data sistem.

> Proses To-Be di atas belum divalidasi dengan seluruh pihak **[TBC]**. Diagram alur rinci (BPMN atau swimlane) akan disusun setelah validasi.

---

## 7. Ruang Lingkup

### 7.1 Dalam Ruang Lingkup V1.0 (MVP)

1. Authentication dan akses berbasis role, termasuk undangan dan aktivasi akun talent.
2. Dashboard per role.
3. Talent Management.
4. Campaign Management.
5. Collaboration Management.
6. Product Management dan alokasi produk.
7. Shipment Tracking (manual).
8. Content & Deliverables Tracking (manual).
9. Pengajuan pembayaran dan pencatatan pembayaran oleh Finance (Paid/Unpaid per termin, termasuk DP).
10. Search, filter, dan export.
11. Activity log dan notifikasi in-app.
12. **Portal Talent penuh.**

Data awal V1.0 diinput secara manual oleh tim. Import dari Google Sheets tidak termasuk V1.0.

### 7.2 Di Luar Ruang Lingkup V1.0

| Item | Rencana versi |
|---|---|
| Import data dari Google Sheets (data aktif dan historis) beserta laporan validasi | V1.1 |
| Approval Finance berjenjang (approve/reject/revisi, batas nominal) | V1.1 atau setelahnya **[TBC]** |
| Tracking ekspedisi otomatis via API | V1.1 |
| Reminder otomatis untuk pengiriman bermasalah | V1.1 |
| Insight konten otomatis dari Instagram/TikTok | V2.0 |
| Performa Affiliate dari TikTok Shop/Shopee | V2.0 |
| Analitik performa dan ROI | V2.0 |
| Dashboard management lanjutan dan rekomendasi talent | V2.1 |
| Budget monitoring | V2.1 |
| Notifikasi email/WhatsApp (selain email aktivasi akun dan reset password) | V2.1 (dapat dipercepat) |
| Integrasi langsung ke sistem Finance/ERP | Belum dijadwalkan |
| Pengelolaan stok gudang | Belum dijadwalkan **[TBC – OI-05]** |
| Otomatisasi outreach, social listening, pencarian creator | Belum dijadwalkan |

---

## 8. Kebutuhan Bisnis V1.0

### 8.1 Authentication & Role Access (AUTH)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-AUTH-01 | Pengguna dapat login dan logout menggunakan akun pribadi | Must |
| BR-AUTH-02 | Superadmin dapat membuat, menonaktifkan, dan mengubah role akun pengguna internal | Must |
| BR-AUTH-03 | Menu, halaman, data, dan tindakan yang tersedia menyesuaikan role pengguna | Must |
| BR-AUTH-04 | Pengguna dapat mereset password secara mandiri melalui email | Must |
| BR-AUTH-05 | Akun yang dinonaktifkan tidak dapat login, tetapi riwayat aktivitasnya tetap tersimpan | Must |
| BR-AUTH-06 | Sesi login berakhir otomatis setelah periode tidak aktif tertentu **[TBC durasi]** | Should |
| BR-AUTH-07 | Admin dapat mengundang talent untuk membuat akun. Undangan dikirim melalui email berisi tautan aktivasi yang memiliki masa berlaku | Must |
| BR-AUTH-08 | Satu akun talent terhubung ke tepat satu data talent | Must |
| BR-AUTH-09 | Admin dapat menonaktifkan akun talent dan mengirim ulang undangan | Must |
| BR-AUTH-10 | Sistem mengirim email transaksional untuk aktivasi akun dan reset password | Must |

### 8.2 Dashboard (DASH)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-DASH-01 | Admin melihat ringkasan collaboration aktif, pengiriman per status, deliverables per status, dan pengajuan pembayaran per status | Must |
| BR-DASH-02 | Admin melihat daftar pekerjaan yang perlu ditindaklanjuti:<br>• produk belum dikirim<br>• pengiriman bermasalah<br>• konfirmasi terima dan URL konten dari talent yang menunggu verifikasi<br>• produk diterima tetapi konten belum dipublikasikan<br>• deliverables mendekati deadline atau terlambat<br>• pengajuan pembayaran yang memiliki catatan dari Finance<br>• talent yang belum mengaktifkan akun | Must |
| BR-DASH-03 | Finance melihat daftar termin Unpaid (diurutkan dari tanggal jatuh tempo terdekat), pengajuan Partially Paid, dan pembayaran terakhir yang dicatat | Must |
| BR-DASH-04 | Management melihat ringkasan jumlah talent dan collaboration aktif, distribusi status pengiriman, penyelesaian deliverables, total nilai barter, serta total pembayaran (diajukan, dibayar, dan sisa) | Must |
| BR-DASH-05 | Talent melihat kerja sama aktif, status pengiriman, deliverables, deadline, catatan revisi konten, dan status pembayaran miliknya | Must |
| BR-DASH-06 | Dashboard internal dapat difilter berdasarkan periode, campaign, dan PIC | Should |

### 8.3 Talent Management (TAL)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-TAL-01 | Admin dapat membuat, melihat, mengubah, dan menonaktifkan data talent | Must |
| BR-TAL-02 | Setiap talent memiliki tipe KOL, Affiliate, atau keduanya dalam satu identitas | Must |
| BR-TAL-03 | Data talent mencakup nama, email, nomor telepon, alamat pengiriman, kategori/niche, dan catatan internal | Must |
| BR-TAL-04 | Satu talent dapat memiliki lebih dari satu akun sosial media (platform, username, URL, dan jumlah followers opsional) | Must |
| BR-TAL-05 | Talent memiliki status: Prospect, Active, Inactive **[TBC – mungkin perlu Blacklisted]** | Must |
| BR-TAL-06 | Halaman detail talent menampilkan riwayat seluruh collaboration dan status akun portal talent tersebut | Must |
| BR-TAL-07 | Sistem memperingatkan kemungkinan data ganda (misalnya username, email, atau nomor telepon yang sama) saat talent baru dibuat | Should |
| BR-TAL-08 | Talent dapat memiliki lebih dari satu alamat pengiriman **[TBC – OI-07]** | Could |
| BR-TAL-09 | Catatan internal tentang talent tidak pernah ditampilkan di portal talent | Must |

### 8.4 Campaign Management (CMP)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-CMP-01 | Admin dapat membuat dan mengelola campaign: nama, deskripsi, periode, tujuan, PIC, dan status | Must |
| BR-CMP-02 | Collaboration dapat dihubungkan ke satu campaign, atau tidak terhubung ke campaign mana pun | Must |
| BR-CMP-03 | Halaman detail campaign menampilkan daftar collaboration, jumlah talent, total nilai barter, total pembayaran, dan progres deliverables | Must |
| BR-CMP-04 | Status campaign: Draft, Active, Completed, Cancelled **[TBC]** | Must |

### 8.5 Collaboration Management (COL)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-COL-01 | Admin dapat membuat collaboration untuk seorang talent | Must |
| BR-COL-02 | Collaboration mencatat jenis kerja sama (KOL/Affiliate), tanggal kesepakatan, PIC, campaign (opsional), dan catatan | Must |
| BR-COL-03 | Collaboration dapat memiliki lampiran dokumen kesepakatan **[TBC – OI-08]** | Should |
| BR-COL-04 | Halaman detail collaboration menampilkan seluruh informasi terkait dalam satu tampilan: produk, pengiriman, deliverables, pengajuan pembayaran, dan riwayat aktivitas | Must |
| BR-COL-05 | Collaboration memiliki status sendiri, terpisah dari status pengiriman, konten, dan pembayaran | Must |
| BR-COL-06 | Total nilai barter collaboration dihitung dari produk yang dialokasikan | Must |
| BR-COL-07 | Setiap collaboration memiliki nomor referensi unik | Must |

Status collaboration yang diusulkan **[TBC]**:

| Status | Arti |
|---|---|
| Draft | Sedang disiapkan, belum disepakati |
| Agreed | Kesepakatan tercapai |
| In Progress | Produk dan/atau konten sedang berjalan |
| Completed | Seluruh kewajiban selesai |
| Cancelled | Dibatalkan sebelum selesai |
| On Hold | Ditunda sementara |

### 8.6 Product Management (PRD)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-PRD-01 | Admin dapat mengelola master produk: kode/SKU, nama, kategori, dan nilai acuan | Must |
| BR-PRD-02 | Admin dapat mengalokasikan satu atau lebih produk ke collaboration beserta kuantitasnya | Must |
| BR-PRD-03 | Nilai barter per alokasi tercatat. Nilai dapat diambil dari master produk lalu disesuaikan bila perlu | Must |
| BR-PRD-04 | Nilai barter yang tersimpan pada alokasi tidak berubah ketika nilai acuan di master produk diperbarui | Must |
| BR-PRD-05 | Admin dapat mencatat catatan pemenuhan atau pengeluaran produk | Should |
| BR-PRD-06 | Sistem menampilkan rekap kuantitas dan nilai produk yang dialokasikan per periode, produk, dan campaign | Should |

> **Catatan:** V1.0 **tidak** mengelola stok gudang. Integrasi atau pengurangan stok otomatis **[TBC – OI-05]**.

### 8.7 Shipment Tracking – Manual (SHP)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-SHP-01 | Admin dapat mencatat satu atau lebih pengiriman untuk satu collaboration | Must |
| BR-SHP-02 | Pengiriman mencatat ekspedisi (dari daftar master), nomor resi/AWB, alamat tujuan, tanggal kirim, dan estimasi tiba | Must |
| BR-SHP-03 | Pengiriman menunjukkan produk dan kuantitas mana yang dikirim, sehingga satu alokasi dapat dikirim bertahap | Should |
| BR-SHP-04 | Admin memperbarui status pengiriman secara manual, dan setiap perubahan tercatat di riwayat | Must |
| BR-SHP-05 | Admin dapat mencatat tanggal diterima dan mengunggah bukti penerimaan | Must |
| BR-SHP-06 | Admin dapat mencatat kendala dan catatan follow-up | Must |
| BR-SHP-07 | Sistem menandai pengiriman yang statusnya tidak berubah lebih dari N hari **[TBC nilai N]** | Should |
| BR-SHP-08 | Talent dapat mengonfirmasi penerimaan produk melalui portal (lihat BR-TPL-04) | Must |

Status pengiriman yang diusulkan: Pending Preparation, Ready to Ship, Shipped, In Transit, Out for Delivery, Delivered, Delivery Failed, Returned, Cancelled.

> **Catatan:** status *Returned* berarti paket dikembalikan oleh ekspedisi, misalnya karena gagal kirim. Status ini bukan pengembalian produk oleh talent.

### 8.8 Content & Deliverables Tracking – Manual (CNT)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-CNT-01 | Admin dapat mencatat satu atau lebih deliverables per collaboration | Must |
| BR-CNT-02 | Deliverable mencatat platform, format konten, jumlah, brief, dan deadline | Must |
| BR-CNT-03 | Setelah konten tayang, Admin atau talent (melalui portal) dapat mencatat URL konten, tanggal publikasi, dan bukti | Must |
| BR-CNT-04 | Admin memperbarui status konten dan mencatat catatan review. Catatan review dibedakan antara catatan untuk talent dan catatan internal | Must |
| BR-CNT-05 | Sistem menampilkan penanda **Mendekati Deadline** dan **Terlambat** berdasarkan tanggal. Penanda ini terpisah dari status konten | Must |
| BR-CNT-06 | Admin dapat menandai bahwa URL konten sudah diverifikasi | Must |
| BR-CNT-07 | Talent dapat mengunggah draft konten untuk direview sebelum tayang **[TBC – OI-03]** | Could |

Status konten yang diusulkan: Not Started, In Progress, Draft Submitted, Under Review, Revision Required, Approved, Scheduled, Published, Rejected.

> **Keputusan usulan:** *Overdue* tidak dijadikan status. Overdue adalah penanda yang dihitung dari deadline dan status, sehingga tahap proses konten tetap terlihat walaupun deadline sudah lewat.

### 8.9 Pengajuan & Pencatatan Pembayaran (FIN)

Pada V1.0, Finance **tidak** melakukan approve/reject. Finance hanya mencatat apakah setiap termin pembayaran sudah dibayar (Paid) atau belum (Unpaid). Approval berjenjang akan ditambahkan pada versi berikutnya.

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-FIN-01 | Admin dapat membuat pengajuan pembayaran dari sebuah collaboration | Must |
| BR-FIN-02 | Pengajuan mencatat jenis pembayaran, nominal total, alasan, nama penerima, dan rekening tujuan | Must |
| BR-FIN-03 | Pengajuan terdiri dari satu atau lebih termin (misalnya DP dan Pelunasan). Setiap termin memiliki nama, nominal, dan tanggal jatuh tempo (opsional) | Must |
| BR-FIN-04 | Admin dapat melampirkan dokumen pendukung: invoice, KTP, NPWP, kontrak/dokumen kesepakatan, dan bukti konten tayang. Dokumen yang wajib per jenis pembayaran **[TBC – OI-16]** | Must |
| BR-FIN-05 | Finance dapat melihat daftar pengajuan dan detailnya, termasuk dokumen pendukung dan ringkasan collaboration | Must |
| BR-FIN-06 | Finance menandai termin sebagai Paid dengan mencatat tanggal pembayaran, nominal dibayar, dan referensi/bukti transfer | Must |
| BR-FIN-07 | Status pengajuan dihitung otomatis dari status termin: **Unpaid** (belum ada termin Paid), **Partially Paid** (sebagian termin Paid), **Paid** (seluruh termin Paid) | Must |
| BR-FIN-08 | Admin dapat mengubah pengajuan selama belum ada termin berstatus Paid | Must |
| BR-FIN-09 | Admin dapat membatalkan pengajuan yang belum memiliki termin Paid. Pembatalan wajib disertai alasan | Must |
| BR-FIN-10 | Finance dapat membatalkan penandaan Paid (koreksi) dengan wajib mencantumkan alasan | Should |
| BR-FIN-11 | Finance dapat menambahkan catatan pada pengajuan (misalnya dokumen kurang), dan Admin menerima notifikasi | Should |
| BR-FIN-12 | Seluruh perubahan pengajuan dan status termin tercatat beserta pelaku dan waktunya | Must |
| BR-FIN-13 | Approval berjenjang (approve/reject/revisi berdasarkan nominal atau kewenangan) | Won't (V1.0) |

Status termin: **Unpaid**, **Paid**.
Status pengajuan (otomatis): **Unpaid**, **Partially Paid**, **Paid**, **Cancelled**.

> **Catatan desain:** data pengajuan dan riwayat keputusannya perlu disusun sehingga langkah approval berjenjang dapat ditambahkan kemudian tanpa mengubah data pembayaran yang sudah tercatat.

### 8.10 Search, Filter & Export (DAT)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-DAT-01 | Pengguna internal dapat mencari talent dan collaboration berdasarkan nama, username, atau nomor referensi | Must |
| BR-DAT-02 | Daftar data dapat difilter berdasarkan tipe talent, campaign, PIC, status, platform, dan periode | Must |
| BR-DAT-03 | Data hasil filter dapat diekspor ke XLSX/CSV sesuai hak akses role | Must |
| BR-DAT-04 | Import data talent dan collaboration dari Google Sheets | Won't (V1.0) – V1.1 |
| BR-DAT-05 | Laporan baris gagal saat import | Won't (V1.0) – V1.1 |
| BR-DAT-06 | Form input dirancang agar input data awal secara manual dapat dilakukan dengan cepat (misalnya membuat talent langsung dari form collaboration) | Should |

### 8.11 Activity Log & Notifikasi (LOG)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-LOG-01 | Sistem mencatat pembuatan data, perubahan status, dan tindakan penting beserta pelaku, waktu, nilai sebelum, dan nilai sesudah | Must |
| BR-LOG-02 | Riwayat aktivitas tampil di halaman detail collaboration, talent, pengiriman, deliverable, dan pengajuan pembayaran | Must |
| BR-LOG-03 | Activity log tidak dapat diubah atau dihapus oleh role mana pun melalui aplikasi | Must |
| BR-LOG-04 | Sistem mengirim notifikasi in-app kepada pengguna internal untuk:<br>• pengajuan pembayaran baru (ke Finance)<br>• termin ditandai Paid atau catatan dari Finance (ke Admin pembuat)<br>• konfirmasi terima dan URL konten dari talent (ke PIC)<br>• deliverable mendekati deadline atau terlambat (ke PIC)<br>• pengiriman bermasalah (ke PIC) | Must |
| BR-LOG-05 | Pengguna dapat melihat daftar notifikasi dan menandainya sudah dibaca | Must |

### 8.12 Portal Talent (TPL)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-TPL-01 | Talent hanya dapat melihat data miliknya sendiri | Must |
| BR-TPL-02 | Talent dapat melihat daftar dan detail kerja sama miliknya: produk, informasi pengiriman (ekspedisi, resi, status), brief, deliverables, dan deadline | Must |
| BR-TPL-03 | Talent dapat mengirim URL dan bukti publikasi konten. Data tersebut berstatus menunggu verifikasi Admin | Must |
| BR-TPL-04 | Talent dapat mengonfirmasi penerimaan produk dan mengunggah foto bukti terima | Must |
| BR-TPL-05 | Talent dapat melihat status review konten dan catatan revisi yang ditujukan kepadanya (catatan internal tidak tampil) | Must |
| BR-TPL-06 | Talent dapat melihat status pembayaran miliknya: nominal per termin, status Paid/Unpaid, dan tanggal bayar. Data rekening tidak ditampilkan | Must |
| BR-TPL-07 | Talent tidak dapat melihat data talent lain, nilai kerja sama pihak lain, catatan internal, nilai barter internal **[TBC]**, maupun laporan | Must |
| BR-TPL-08 | Talent dapat memperbarui kontak dan alamat pengiriman miliknya. Perubahan tercatat dan Admin menerima notifikasi **[TBC – OI-17]** | Should |
| BR-TPL-09 | Talent menerima notifikasi in-app untuk brief baru, produk dikirim, permintaan revisi konten, dan deadline yang mendekat | Must |
| BR-TPL-10 | Tampilan portal dioptimalkan untuk perangkat mobile | Must |

---

## 9. Matriks Hak Akses (V1.0)

Keterangan: **C** = Create, **R** = Read, **U** = Update, **D** = Delete/Nonaktifkan, **–** = Tidak ada akses.

| Modul / Data | Superadmin | Admin | Finance | Management | Talent |
|---|---|---|---|---|---|
| Akun & role pengguna internal | CRUD | – | – | – | – |
| Akun talent (undang, nonaktifkan) | CRUD | CRUD | – | – | R/U (akun sendiri) |
| Konfigurasi & master sistem (ekspedisi, platform, kategori) | CRUD | R | – | – | – |
| Talent (profil & kontak) | R | CRUD | R (terbatas) | R | R/U (milik sendiri, terbatas) |
| Catatan internal talent | R | CRUD | – | R | – |
| Campaign | R | CRUD | R | R | – |
| Collaboration | R | CRUD | R (terkait pengajuan) | R | R (milik sendiri) |
| Produk & alokasi | R | CRUD | R (terkait pengajuan) | R | R (milik sendiri) |
| Pengiriman | R | CRUD | – | R | R + konfirmasi terima (milik sendiri) |
| Deliverables & konten | R | CRUD | – | R | R + submit URL/bukti (milik sendiri) |
| Pengajuan pembayaran | R (tanpa rekening) | CRU + batal (sebelum ada termin Paid) | R | R (tanpa rekening) | R (status & nominal milik sendiri) |
| Penandaan termin Paid/Unpaid | – | R | CRU | R | R (milik sendiri) |
| **Data rekening talent** | **–** | **CRU** | **R** | **–** | **–** |
| Dashboard & laporan | R | R (operasional) | R (pembayaran) | R (seluruhnya, sesuai cakupan) | R (milik sendiri) |
| Export | ✓ (tanpa rekening) | ✓ | ✓ | ✓ (tanpa rekening) **[TBC]** | – |
| Activity log | R (nilai rekening disamarkan) | R (data departemen) | R (data pembayaran) | R **[TBC]** | – |

---

## 10. Aturan Bisnis

| ID | Aturan |
|---|---|
| BRL-01 | Satu talent dapat memiliki lebih dari satu collaboration. |
| BRL-02 | Satu collaboration hanya dimiliki oleh satu talent. |
| BRL-03 | Satu collaboration dapat memiliki banyak produk, banyak pengiriman, banyak deliverables, dan banyak pengajuan pembayaran. |
| BRL-04 | Collaboration tidak wajib terhubung ke campaign. |
| BRL-05 | Produk barter tidak wajib dikembalikan oleh talent. |
| BRL-06 | Status collaboration, pengiriman, konten, dan pembayaran dikelola secara independen. |
| BRL-07 | Collaboration tidak dapat berstatus Completed jika masih ada deliverable yang belum Published/Rejected atau pengajuan pembayaran yang belum Paid/Cancelled, kecuali diberi catatan pengecualian **[TBC]**. |
| BRL-08 | Pengajuan pembayaran hanya dibuat jika ada kebutuhan pembayaran. Collaboration barter murni tidak wajib memiliki pengajuan. |
| BRL-09 | Hanya Finance yang dapat menandai termin sebagai Paid atau membatalkan penandaan Paid. |
| BRL-10 | Pengajuan tidak dapat diubah oleh Admin setelah ada termin berstatus Paid. |
| BRL-11 | Jumlah nominal seluruh termin sama dengan nominal total pengajuan. Nominal dibayar per termin tidak melebihi nominal termin tersebut. |
| BRL-12 | Pembatalan pengajuan dan koreksi status Paid wajib disertai alasan. |
| BRL-13 | Penanda Terlambat muncul jika deadline sudah lewat dan status konten belum Published, Rejected, atau dibatalkan. |
| BRL-14 | Data yang sudah memiliki transaksi terkait tidak dihapus permanen, tetapi dinonaktifkan (*soft delete*). |
| BRL-15 | Metode penentuan nilai barter (HPP, harga jual, atau harga lain) berlaku seragam untuk seluruh produk **[TBC – OI-06]**. |
| BRL-16 | Talent hanya dapat mengakses data yang terhubung dengan identitas talent miliknya. |
| BRL-17 | Data rekening talent hanya dapat dilihat oleh Admin dan Finance. Nilai rekening disamarkan di activity log dan tidak ikut dalam export role lain. |
| BRL-18 | Akun talent terhubung ke tepat satu data talent. Satu data talent hanya memiliki satu akun aktif. |
| BRL-19 | URL konten dan konfirmasi terima yang dikirim talent tidak mengubah status internal secara final sebelum diverifikasi Admin **[TBC untuk konfirmasi terima]**. |
| BRL-20 | Saat approval berjenjang diterapkan, pengguna tidak dapat menyetujui pengajuan yang ia buat sendiri (*segregation of duties*). |

---

## 11. Kebutuhan Pelaporan (V1.0)

| ID | Laporan | Pengguna | Isi utama |
|---|---|---|---|
| RPT-01 | Rekap Collaboration | Admin, Management | Jumlah collaboration per status, campaign, PIC, dan periode |
| RPT-02 | Rekap Produk Barter | Admin, Management, Finance | Kuantitas dan nilai produk per produk, campaign, talent, dan periode |
| RPT-03 | Status Pengiriman | Admin, Management | Distribusi status, pengiriman bermasalah, dan rata-rata durasi kirim |
| RPT-04 | Penyelesaian Deliverables | Admin, Management | Jumlah deliverables per status, persentase tepat waktu, dan daftar yang terlambat |
| RPT-05 | Pengajuan & Pembayaran | Finance, Admin, Management | Pengajuan per status; total nominal diajukan, dibayar, dan sisa (outstanding); termin yang melewati jatuh tempo |
| RPT-06 | Ringkasan Campaign | Management | Talent, collaboration, nilai barter, pembayaran, dan progres deliverables per campaign |
| RPT-07 | Aktivasi Portal Talent | Admin | Jumlah talent diundang, sudah aktif, dan belum aktif |

Seluruh laporan dapat difilter berdasarkan periode dan diekspor ke XLSX/CSV sesuai hak akses. Laporan yang diekspor oleh role selain Admin dan Finance tidak memuat data rekening.

---

## 12. Kebutuhan Non-Fungsional (Tingkat Bisnis)

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Akses berbasis role diterapkan di sisi server, bukan hanya dengan menyembunyikan menu. |
| NFR-02 | Privasi data | Data pribadi talent (kontak, alamat, identitas, rekening) dikelola sesuai **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi**. Akses dibatasi sesuai kebutuhan tugas. |
| NFR-03 | Privasi data | Data rekening talent hanya dapat diakses oleh Admin dan Finance. Untuk role lain (termasuk Superadmin melalui aplikasi), data tersebut tidak ditampilkan dan tidak ikut diekspor. |
| NFR-04 | Audit | Tindakan sensitif, termasuk tindakan Superadmin, tercatat di audit log. |
| NFR-05 | Ketersediaan | Sistem dapat diakses melalui browser desktop dan mobile. Portal talent diutamakan *mobile-friendly*. |
| NFR-06 | Kinerja | Halaman daftar dan detail termuat dalam waktu wajar untuk volume data operasional **[TBC target]**. |
| NFR-07 | Backup | Data dicadangkan secara berkala dan dapat dipulihkan **[TBC frekuensi & retensi]**. |
| NFR-08 | Bahasa | Antarmuka menggunakan Bahasa Indonesia dan/atau Inggris **[TBC]**. |
| NFR-09 | Zona waktu | Tanggal dan waktu menggunakan WIB (UTC+7). |
| NFR-10 | Penyimpanan file | Lampiran memiliki batas ukuran dan jenis file yang diizinkan **[TBC]**. Dokumen identitas (KTP, NPWP) hanya dapat diakses oleh Admin dan Finance. |
| NFR-11 | Skalabilitas integrasi | Struktur data memungkinkan penambahan integrasi API dan approval berjenjang tanpa mengubah alur yang sudah ada. |
| NFR-12 | Email transaksional | Sistem mampu mengirim email aktivasi akun dan reset password secara andal kepada talent dan pengguna internal. |
| NFR-13 | Keamanan akun | Tautan aktivasi dan reset password memiliki masa berlaku dan hanya dapat digunakan sekali. |

---

## 13. Kebutuhan Data (Tingkat Tinggi)

Entitas bisnis utama yang perlu dikelola:

| Entitas | Deskripsi singkat |
|---|---|
| User | Akun pengguna internal dan talent, beserta role |
| User Invitation | Undangan dan aktivasi akun talent |
| Talent | Identitas KOL/Affiliate |
| Talent Social Account | Akun sosial media milik talent |
| Talent Address | Alamat pengiriman |
| Campaign | Program/kampanye pemasaran |
| Collaboration | Kesepakatan kerja sama dengan talent |
| Product | Master produk |
| Product Allocation | Produk dan kuantitas per collaboration |
| Shipment | Pengiriman per collaboration |
| Shipment Status History | Riwayat status pengiriman |
| Receipt Confirmation | Konfirmasi terima dari talent |
| Deliverable | Kewajiban konten |
| Content Submission | URL dan bukti konten dari talent atau Admin |
| Payment Request | Pengajuan pembayaran |
| Payment Term | Termin pembayaran (DP, Pelunasan, dan seterusnya) beserta status Paid/Unpaid |
| Payment Record | Catatan pembayaran aktual per termin |
| Attachment | Dokumen dan bukti |
| Activity Log | Riwayat aktivitas |
| Notification | Notifikasi in-app |
| Master Data | Ekspedisi, platform, kategori/niche, format konten, jenis pembayaran |

Struktur field dan relasi final akan ditetapkan di ERD/SRS.

---

## 14. Asumsi

1. Produk yang diberikan adalah barter dan tidak wajib dikembalikan.
2. Tim KOL & Affiliate mengelola proses kerja sama dan follow-up.
3. Finance memiliki role sendiri. Pada V1.0, Finance mencatat status pembayaran (Paid/Unpaid per termin) di aplikasi tanpa alur approval.
4. Talent eksternal mendapatkan akun portal melalui undangan Admin dan memiliki alamat email yang valid.
5. Data saat ini berada di Google Sheets. Untuk V1.0, data aktif diinput manual; struktur Sheets dianalisis untuk import V1.1.
6. Pembaruan pengiriman dan konten di V1.0 dilakukan secara manual oleh Admin, dengan bantuan input dari talent melalui portal.
7. Pengguna internal memiliki akses internet dan perangkat yang memadai.
8. Database aplikasi menjadi *single source of truth*. Google Sheets hanya digunakan untuk import (V1.1) dan pengolahan data hasil export.

## 15. Batasan

1. V1.0 tidak bergantung pada API eksternal mana pun, kecuali layanan pengiriman email transaksional.
2. API sosial media, marketplace, dan ekspedisi memiliki batasan akses, izin, dan kebijakan yang dapat berubah. Integrasi tidak dijanjikan sebelum divalidasi.
3. V1.0 tidak terintegrasi dengan sistem Finance/ERP maupun sistem gudang.
4. V1.0 tidak memiliki alur approval pembayaran. Kontrol pembayaran pada V1.0 mengandalkan kelengkapan dokumen dan riwayat perubahan.

## 16. Ketergantungan

| ID | Ketergantungan | Dampak jika tidak terpenuhi |
|---|---|---|
| DEP-01 | Akses ke spreadsheet yang berjalan untuk pemetaan import (V1.1) | Import V1.1 tertunda |
| DEP-02 | Daftar dokumen wajib per jenis pembayaran dari Finance | Validasi kelengkapan pengajuan tidak dapat difinalisasi |
| DEP-03 | Keputusan metode nilai barter | Laporan nilai barter tidak dapat dibandingkan |
| DEP-04 | Layanan pengiriman email transaksional | Talent tidak dapat mengaktifkan akun; portal tidak dapat digunakan |
| DEP-05 | Ketersediaan PIC dari tiap departemen dan beberapa talent untuk UAT | Penerimaan sistem tertunda |
| DEP-06 | Waktu tim untuk menginput data aktif secara manual sebelum cut-off | Go-live tertunda atau data tidak lengkap |

## 17. Risiko

| ID | Risiko | Kemungkinan | Dampak | Mitigasi |
|---|---|---|---|---|
| RSK-01 | Tim tetap menggunakan spreadsheet paralel setelah go-live, terutama karena data awal diinput manual | Tinggi | Tinggi | Tetapkan tanggal cut-off; input bertahap dimulai dari collaboration aktif; pantau kelengkapan data per PIC |
| RSK-02 | Kualitas data spreadsheet rendah (memengaruhi import V1.1) | Tinggi | Sedang | Analisis dan pembersihan data sebelum V1.1 |
| RSK-03 | Portal talent penuh memperbesar ruang lingkup dan waktu pengembangan MVP | Tinggi | Tinggi | Pisahkan rilis internal dan portal bila jadwal terancam; prioritaskan fitur portal berstatus Must |
| RSK-04 | Kebocoran data pribadi, dokumen identitas, atau rekening talent | Rendah | Tinggi | Pembatasan akses, masking, audit log, uji akses lintas talent, kepatuhan UU PDP |
| RSK-05 | Status terlalu banyak sehingga membingungkan pengguna | Sedang | Sedang | Validasi daftar status dengan pengguna |
| RSK-06 | Ekspektasi integrasi API di V2.0 tidak dapat dipenuhi | Sedang | Sedang | Validasi teknis dan legal per platform; fallback input manual |
| RSK-07 | Talent enggan atau kesulitan menggunakan portal | Sedang | Sedang | Onboarding sederhana, tampilan mobile, Admin tetap dapat menginput atas nama talent |
| RSK-08 | Penandaan Paid tanpa approval membuka risiko pembayaran tanpa kontrol | Sedang | Sedang | Dokumen pendukung wajib, riwayat perubahan lengkap, approval berjenjang diprioritaskan pada versi berikutnya |
| RSK-09 | Email aktivasi masuk folder spam atau tidak terkirim | Sedang | Sedang | Gunakan layanan email transaksional yang andal; sediakan fitur kirim ulang undangan |

## 18. Isu Terbuka

| ID | Isu | Keputusan / Opsi | PIC | Status |
|---|---|---|---|---|
| OI-01 | Import data awal saat go-live | **Diputuskan:** data awal V1.0 diinput manual. Import dari Google Sheets dikerjakan di V1.1 | – | Closed (8 Des 2026) |
| OI-02 | Portal talent di V1.0 | **Diputuskan:** portal talent penuh masuk V1.0 | – | Closed (8 Des 2026) |
| OI-03 | Apakah konten wajib diapprove sebelum tayang, atau cukup diverifikasi setelah tayang? | Memengaruhi daftar status konten dan BR-CNT-07 | [PIC] | Open |
| OI-04 | Alur Finance | **Diputuskan:** V1.0 Finance hanya menandai Paid/Unpaid per termin (mendukung DP). Approval berjenjang menyusul. Rekening hanya diketahui Admin dan Finance | – | Closed (8 Des 2026) |
| OI-05 | Apakah alokasi produk perlu terhubung atau mengurangi stok gudang? | V1.0 diasumsikan tidak | [PIC] | Open |
| OI-06 | Bagaimana nilai barter ditentukan (HPP, harga jual, harga lain)? | Memengaruhi laporan nilai | Finance / Management | Open |
| OI-07 | Apakah satu collaboration dapat dikirim ke lebih dari satu alamat? | Memengaruhi BR-TAL-08 dan BR-SHP | [PIC] | Open |
| OI-08 | Apakah ada kontrak atau dokumen kesepakatan formal? | Memengaruhi BR-COL-03 dan dokumen pembayaran | [PIC] | Open |
| OI-09 | Apakah Admin boleh melihat seluruh pengajuan pembayaran departemen, atau hanya miliknya? | – | Finance | Open |
| OI-10 | Apakah ada pembatasan data tertentu untuk Management? | – | Management | Open |
| OI-11 | Ekspedisi apa yang paling sering digunakan? | Menentukan prioritas V1.1 | [PIC] | Open |
| OI-12 | Platform mana yang paling penting untuk performa Affiliate? | Menentukan prioritas V2.0 | [PIC] | Open |
| OI-13 | Apakah ada target, KPI, atau SLA untuk posting dan follow-up? | Memengaruhi penanda keterlambatan dan reminder | [PIC] | Open |
| OI-14 | Bagaimana affiliate berbasis komisi dicatat di V1.0 sebelum modul performa V2.0 tersedia? | Usulan: melalui pengajuan pembayaran manual | [PIC] | Open |
| OI-15 | Apakah ada potongan pajak (PPh 21/23) yang perlu dicatat pada pengajuan atau pembayaran? | Memengaruhi field nominal bruto/neto | Finance | Open |
| OI-16 | Dokumen apa yang wajib untuk tiap jenis pembayaran? | Daftar kandidat: invoice, KTP, NPWP, kontrak, bukti konten tayang | Finance | Open |
| OI-17 | Apakah talent boleh mengubah alamat pengiriman sendiri, atau perlu persetujuan Admin? | Memengaruhi BR-TPL-08 | [PIC] | Open |
| OI-18 | Pada versi berapa approval berjenjang diterapkan, dan bagaimana jenjangnya? | V1.1 atau setelahnya | Finance | Open |

---

## 19. Kriteria Penerimaan V1.0

V1.0 dianggap memenuhi kebutuhan bisnis apabila:

1. Seluruh kebutuhan berprioritas **Must** telah tersedia dan lulus UAT oleh perwakilan Admin, Finance, Management, dan minimal beberapa talent uji coba.
2. Satu siklus collaboration dapat dijalankan end-to-end di sistem: talent diundang dan mengaktifkan akun → collaboration → alokasi produk → pengiriman → talent mengonfirmasi terima → talent mengirim URL konten → Admin memverifikasi → pengajuan pembayaran dengan DP dan pelunasan → Finance menandai Paid → collaboration selesai.
3. Pembatasan akses per role terbukti berjalan, termasuk:
   - talent tidak dapat melihat data talent lain;
   - data rekening dan dokumen identitas hanya terlihat oleh Admin dan Finance.
4. Seluruh collaboration aktif telah diinput manual ke sistem sebelum tanggal cut-off yang disepakati.
5. Laporan RPT-01 sampai RPT-07 dapat dihasilkan tanpa rekap manual.
6. Tidak ada defect berkategori kritis yang terbuka saat go-live.

---

## 20. Roadmap Versi Berikutnya (Tingkat Tinggi)

| Versi | Fokus | Kebutuhan utama |
|---|---|---|
| V1.1 | Operational Automation, Data Import & Courier Integration | Import data dari Google Sheets (aktif dan historis) dengan laporan validasi; tracking ekspedisi via API/aggregator; pemetaan status provider; penanganan resi tidak valid dan error API; reminder otomatis; approval Finance berjenjang **[TBC versi]** |
| V2.0 | Content Insight & Affiliate Performance | Metrik konten per deliverable (API atau input manual); snapshot metrik berkala; performa affiliate (clicks, orders, GMV, komisi); analitik per talent, platform, dan campaign; ROI bila data valid |
| V2.1 | Advanced Reporting & Workflow | Dashboard management lanjutan; analisis tren; segmentasi dan rekomendasi talent; budget monitoring; notifikasi email/WhatsApp; pemantauan kesehatan integrasi |

Rincian kebutuhan setiap versi akan dituangkan dalam BRD addendum atau PRD masing-masing versi.

---

## 21. Glosarium

| Istilah | Definisi |
|---|---|
| KOL | *Key Opinion Leader*; kreator/influencer yang membuat konten promosi |
| Affiliate | Talent yang mempromosikan produk dan dapat memperoleh komisi dari penjualan |
| Talent | Sebutan umum untuk KOL dan/atau Affiliate |
| Collaboration | Satu catatan kesepakatan kerja sama antara perusahaan dan satu talent |
| Campaign | Program pemasaran yang dapat menaungi beberapa collaboration |
| Barter value | Nilai produk yang diberikan sebagai kompensasi kerja sama |
| Deliverable | Kewajiban konten atau aktivitas promosi yang harus dipenuhi talent |
| Portal Talent | Bagian aplikasi yang diakses oleh talent eksternal untuk melihat dan mengirim informasi kerja sama miliknya |
| Termin | Bagian dari pengajuan pembayaran yang dibayar terpisah, misalnya DP dan Pelunasan |
| DP | *Down payment*; uang muka yang dibayar sebelum pelunasan |
| PIC | *Person in Charge*; penanggung jawab |
| AWB / Resi | Nomor pelacakan pengiriman ekspedisi |
| MVP | *Minimum Viable Product*; versi pertama yang dapat digunakan |
| UAT | *User Acceptance Testing*; pengujian penerimaan oleh pengguna |
| Cut-off | Tanggal setelah spreadsheet tidak lagi digunakan untuk pencatatan utama |
| Single source of truth | Satu sumber data utama yang menjadi acuan |
| Soft delete | Menonaktifkan data tanpa menghapusnya secara permanen |

---

## 22. Persetujuan

| Nama | Jabatan | Peran | Tanda tangan | Tanggal |
|---|---|---|---|---|
| | Kepala Departemen KOL & Affiliate | Business Owner | | |
| | Perwakilan Finance | Stakeholder | | |
| | Perwakilan Management | Sponsor | | |
| | Lead Developer / IT | Pelaksana Teknis | | |