# Panduan Sistem KOL & Affiliate (V1.0)

> Dokumen kerja: penjelasan sistem, proses bisnis, dan alur per modul **sesuai aplikasi yang sudah dibangun**.
> Bahan awal untuk guidebook. Acuan desain: `ref/brd_kol_affiliate_system_v0.2.md` dan `ref/srs_kol_affiliate_system_v0.2.md`.
> Kode aturan (BRL-xx, FR-xx, N-xx) mengacu ke BRD/SRS agar mudah ditelusuri.

---

## Daftar isi

1. [Gambaran umum](#1-gambaran-umum)
2. [Istilah](#2-istilah)
3. [Pengguna, role, dan hak akses](#3-pengguna-role-dan-hak-akses)
4. [Data utama dan hubungannya](#4-data-utama-dan-hubungannya)
5. [Alur bisnis end-to-end](#5-alur-bisnis-end-to-end)
6. [Modul Talent dan undangan portal](#6-modul-talent-dan-undangan-portal)
7. [Modul Campaign](#7-modul-campaign)
8. [Modul Kerja Sama (Collaboration)](#8-modul-kerja-sama-collaboration)
9. [Modul Produk dan alokasi](#9-modul-produk-dan-alokasi)
10. [Modul Pengiriman](#10-modul-pengiriman)
11. [Modul Konten (Deliverable)](#11-modul-konten-deliverable)
12. [Modul Keuangan (Pembayaran)](#12-modul-keuangan-pembayaran)
13. [Portal Talent](#13-portal-talent)
14. [Notifikasi dan pengingat otomatis](#14-notifikasi-dan-pengingat-otomatis)
15. [Dashboard per role](#15-dashboard-per-role)
16. [Laporan dan export](#16-laporan-dan-export)
17. [Riwayat dan log aktivitas](#17-riwayat-dan-log-aktivitas)
18. [Pengaturan: pengguna, hak akses, master data, dan sistem](#18-pengaturan-pengguna-hak-akses-master-data-dan-sistem)
19. [Aturan bisnis ringkas](#19-aturan-bisnis-ringkas)
20. [Belum tersedia / rencana berikutnya](#20-belum-tersedia--rencana-berikutnya)

---

## 1. Gambaran umum

Sistem ini mengelola seluruh kerja sama perusahaan dengan **KOL** (Key Opinion Leader) dan **Affiliate**,
dari pencatatan talent sampai pembayaran, menggantikan pencatatan manual di Google Sheets.

Sebagian besar kerja sama berbasis **barter**: perusahaan mengirim produk, talent membuat konten.
Sebagian juga melibatkan **pembayaran uang** (fee), dibayar dalam satu atau beberapa termin.

Sistem terdiri dari dua bagian:

| Bagian | Alamat | Pengguna | Fungsi |
|---|---|---|---|
| **Aplikasi internal** | `/app` | Superadmin, Admin, Finance, Management | Mengelola talent, campaign, kerja sama, produk, pengiriman, konten, pembayaran, laporan |
| **Portal talent** | `/portal` | Talent | Melihat kerja sama sendiri, konfirmasi barang diterima, kirim link konten, pantau pembayaran, ubah profil |

Prinsip utama:

- **Satu sumber data.** Pengiriman, konten, dan pembayaran selalu terikat pada satu *kerja sama*.
- **Setiap perubahan tercatat.** Perubahan status dan data penting masuk riwayat dan log aktivitas.
- **Data sensitif dibatasi.** NPWP, rekening, dan file KTP/NPWP disimpan terenkripsi. Hanya role tertentu yang bisa melihatnya.
- **Pemisahan tugas.** Admin mengajukan pembayaran; hanya Finance yang menandai dibayar (BRL-09).
- **Waktu bisnis memakai WIB** (Asia/Jakarta): "hari ini", deadline, terlambat, dan jatuh tempo dihitung dalam WIB.

---

## 2. Istilah

| Istilah | Arti |
|---|---|
| **Talent** | KOL dan/atau Affiliate yang diajak bekerja sama. Jenis: KOL, Affiliate, KOL & Affiliate. |
| **Campaign** | Program pemasaran yang mengelompokkan beberapa kerja sama (opsional). Kode `CMP-YYYY-NNN`. |
| **Kerja sama (Collaboration)** | Kesepakatan dengan satu talent. Induk dari alokasi produk, pengiriman, konten, dan pembayaran. Nomor `COL-YYYY-NNNNN`. |
| **PIC** | Pengguna internal yang bertanggung jawab atas satu kerja sama. Menerima sebagian besar notifikasi kerja sama itu. |
| **Alokasi produk** | Produk dan jumlah yang dijatahkan untuk satu kerja sama (nilai barter). |
| **Pengiriman (Shipment)** | Paket produk yang dikirim ke talent. Nomor `SHP-YYYY-NNNNN`. |
| **Resi (AWB)** | Nomor resi ekspedisi. Wajib sejak status "Dalam pengiriman". |
| **Konten (Deliverable)** | Kewajiban konten talent (mis. 1 Reels Instagram) dengan brief dan deadline. |
| **Kiriman konten (Submission)** | Link draft atau link tayang yang dikirim talent dari portal, menunggu dicek tim. |
| **Pengajuan pembayaran (Payment Request)** | Permintaan pembayaran ke talent, dibuat Admin. Nomor `PAY-YYYY-NNNNN`. |
| **Termin** | Bagian dari pengajuan (mis. DP 50% dan Pelunasan 50%), masing-masing dengan nominal dan jatuh tempo. |
| **Macet** | Pengiriman "Dalam pengiriman" yang tidak berubah status lebih dari **3 hari** (default, diatur di Pengaturan → Sistem). |
| **Mendekati deadline** | Konten belum selesai dengan deadline dalam **3 hari** ke depan (default, diatur di Pengaturan → Sistem). |
| **Terlambat** | Konten belum selesai yang deadline-nya sudah lewat (WIB). |
| **Master data** | Daftar pilihan: Ekspedisi, Platform, Format konten, Niche, Jenis pembayaran. |

---

## 3. Pengguna, role, dan hak akses

### 3.1 Role

| Role | Peran singkat |
|---|---|
| **Superadmin** | Mengelola pengguna internal, master data, dan pengaturan sistem. Bisa mengelola data operasional, **tetapi tidak bisa melihat data sensitif dan tidak bisa menandai dibayar** (BRL-17). |
| **Admin** (tim KOL/Affiliate) | Pengguna operasional utama: talent, campaign, kerja sama, produk, pengiriman, konten, membuat pengajuan pembayaran. |
| **Finance** | Memproses pembayaran: menandai termin dibayar, koreksi, menambah catatan. Bisa melihat rekening dan data sensitif. |
| **Management** | Melihat data dan laporan (read-only). |
| **Talent** | Hanya mengakses portal talent, dan hanya datanya sendiri. |

### 3.2 Matriks hak akses

✓ = punya akses. Ini matriks **default** (`app/Domain/User/Permissions.php`). Superadmin dapat mengubahnya dari **Pengaturan → Hak akses** (lihat §18.2).

| Hak akses | Superadmin | Admin | Finance | Management | Talent |
|---|:-:|:-:|:-:|:-:|:-:|
| Kelola pengguna internal | ✓ | | | | |
| Atur hak akses role | ✓ | | | | |
| Kelola master data & ambang batas | ✓ | | | | |
| Lihat master data | ✓ | ✓ | ✓ | ✓ | |
| Lihat talent | ✓ | ✓ | ✓ | ✓ | |
| Tambah/ubah talent | ✓ | ✓ | | | |
| Lihat data sensitif talent (NPWP, rekening, KTP) | | ✓ | ✓ | | |
| Kirim undangan portal | ✓ | ✓ | | | |
| Lihat campaign / kerja sama / produk | ✓ | ✓ | ✓ | ✓ | |
| Kelola campaign / kerja sama / produk | ✓ | ✓ | | | |
| Lihat pengiriman & konten | ✓ | ✓ | | ✓ | |
| Kelola pengiriman & konten | ✓ | ✓ | | | |
| Lihat pembayaran | ✓ | ✓ | ✓ | ✓ | |
| Buat / ubah / batalkan pengajuan | ✓ | ✓ | | | |
| Lihat rekening lengkap | | ✓ | ✓ | | |
| Tandai dibayar / koreksi / catatan Finance | | | ✓ | | |
| Laporan operasional | | ✓ | | ✓ | |
| Laporan keuangan | | ✓ | ✓ | ✓ | |
| Export data | ✓ | ✓ | ✓ | ✓ | |
| Lihat riwayat / log aktivitas | ✓ | ✓ | ✓ | ✓ | |
| Pantau antrean sistem (jobs) | ✓ | | | | |
| Akses portal talent | | | | | ✓ |

Catatan:

- **Finance hanya melihat kerja sama yang memiliki pengajuan pembayaran.** Kerja sama tanpa pengajuan tidak tampil bagi Finance.
- Role tanpa akses rekening melihat nomor rekening tersamar, mis. `•••• 1234`.
- Data yang sudah selesai atau dibatalkan (status final) tidak bisa diubah lagi kecuali lewat koreksi yang disertai alasan.

### 3.3 Akun dan login

- **Pengguna internal** dibuat oleh Superadmin (Pengaturan → Pengguna). Pengguna baru menerima email berisi tautan untuk membuat password. Superadmin bisa mengirim ulang tautan dan menonaktifkan akun.
- **Talent** mendapat akun lewat **undangan email** dari Admin (lihat §6.3).
- Semua pengguna bisa mengubah profil dan password sendiri (`/app/akun`, atau `/portal/profil` untuk talent). Lupa password tersedia lewat tautan reset di email.

### 3.4 Tema terang dan gelap

Setiap pengguna, internal maupun talent, bisa memilih tema lewat menu akun di kanan atas → **Tema**:

- **Terang**
- **Gelap**
- **Ikuti perangkat** (bawaan): mengikuti pengaturan terang/gelap sistem operasi dan ikut berganti otomatis bila pengaturan itu berubah.

Pilihan disimpan di browser perangkat itu, jadi bisa berbeda antara laptop dan ponsel. Halaman login juga mengikuti pilihan terakhir di perangkat tersebut. Pratinjau konten Instagram/TikTok/YouTube tetap bertampilan aslinya karena dimuat dari situs masing-masing.

### 3.5 Pencarian global (FR-DAT-01)

Di header area internal ada kotak **Cari talent atau kerja sama**. Buka dari halaman mana pun dengan klik atau pintasan `Ctrl+K` (`⌘K` di Mac). Di ponsel, kotak ini berupa tombol kaca pembesar.

| Mencari | Berdasarkan |
|---|---|
| Talent | Nama, username akun sosial (dengan atau tanpa `@`), email, nomor telepon (`0812…` dan `62812…` sama-sama ditemukan) |
| Kerja sama | Nomor referensi, nama talent |

- **Cara mencari:** ketik minimal 2 huruf. Setiap kelompok menampilkan paling banyak 5 hasil. Pilih dengan panah atas/bawah lalu Enter, atau klik hasilnya.
- **Lihat semua hasil:** pilihan **Semua talent / Semua kerja sama untuk "…"** membuka halaman daftar dengan pencarian yang sama.
- **Batas hak akses:** hasil mengikuti hak akses. Kelompok yang tidak boleh dilihat tidak ikut dicari, dan Finance hanya menemukan kerja sama yang punya pengajuan pembayaran. Role yang tidak boleh melihat talent maupun kerja sama tidak melihat kotak ini.
- **Data sensitif:** NPWP dan nomor rekening tidak pernah ikut dicari.

---

## 4. Data utama dan hubungannya

```
Campaign (opsional)
   └── Kerja sama ──── Talent ──── Akun portal (User role Talent)
          │                 ├── Akun sosial media (platform + username)
          │                 ├── Alamat pengiriman (satu alamat utama)
          │                 └── Data sensitif (NPWP, rekening, file KTP/NPWP) (terenkripsi)
          │
          ├── Alokasi produk ──── Produk (master produk + gambar)
          ├── Pengiriman ──── item (dari alokasi) + snapshot alamat + bukti terima
          │        └── Konfirmasi terima dari talent
          ├── Konten (deliverable) ──── kiriman draft/tayang dari talent
          ├── Pengajuan pembayaran ──── Termin (DP, Pelunasan, …) + dokumen + catatan Finance
          └── Dokumen kerja sama (kontrak, dll.)
```

Aturan hubungan:

- Satu talent bisa punya banyak kerja sama. Satu kerja sama hanya untuk satu talent.
- Kerja sama boleh tanpa campaign.
- Pengiriman hanya boleh berisi produk yang sudah dialokasikan ke kerja sama tersebut, dan jumlahnya tidak boleh melebihi alokasi.
- Data dihapus secara *soft delete* (BRL-14): disembunyikan, tidak hilang dari database.

---

## 5. Alur bisnis end-to-end

Alur utama satu kerja sama, dari awal sampai tutup:

```mermaid
flowchart TD
    A[1. Catat talent<br/>status Prospek] --> B[2. Buat kerja sama<br/>status Draft, pilih PIC & campaign]
    B --> C[3. Undang talent ke portal<br/>email, berlaku 72 jam]
    B --> D[4. Kerja sama disepakati<br/>Draft → Disepakati]
    D --> E[5. Alokasikan produk]
    E --> F[6. Buat pengiriman<br/>Dikemas → Siap kirim → Dalam pengiriman]
    F --> G[7. Talent konfirmasi terima di portal<br/>tim verifikasi → Diterima]
    D --> H[8. Buat konten + brief + deadline]
    H --> I[9. Talent kirim draft → tim review<br/>Disetujui / Perlu revisi]
    I --> J[10. Talent kirim link tayang<br/>tim verifikasi → Tayang]
    D --> K[11. Admin buat pengajuan pembayaran<br/>termin + dokumen]
    K --> L[12. Finance tandai tiap termin dibayar<br/>→ Lunas]
    G & J & L --> M[13. Tutup kerja sama<br/>→ Selesai]
    M --> N[14. Dashboard & laporan]
```

Penjelasan langkah:

1. **Catat talent.** Admin menambah talent (status awal *Prospek*), lengkap dengan akun sosial, alamat, dan niche. Sistem memperingatkan bila ada calon duplikat.
2. **Buat kerja sama.** Pilih talent, jenis (KOL/Affiliate), PIC, dan campaign (opsional). Status awal **Draft**; belum terlihat di portal talent.
3. **Undang ke portal.** Admin mengirim undangan email. Talent membuat password, menyetujui kebijakan privasi, lalu bisa login ke portal.
4. **Sepakati.** Setelah sepakat, status diubah ke **Disepakati**. Mulai saat ini kerja sama tampil di portal talent dan talent menerima notifikasi N-10.
5. **Alokasi produk.** Tentukan produk dan jumlah barter. Nilai per unit diambil dari harga produk saat itu.
6. **Pengiriman.** Buat pengiriman dari alokasi, pilih alamat talent, isi ekspedisi. Saat diserahkan ke ekspedisi, status menjadi **Dalam pengiriman** dan resi wajib diisi. Talent mendapat N-11.
7. **Konfirmasi terima.** Talent mengonfirmasi barang diterima lewat portal (tanggal dan foto opsional). Tim memverifikasi, lalu status menjadi **Diterima**.
8. **Konten.** Admin membuat kewajiban konten: platform, format, brief, deadline. Status kerja sama biasanya diubah ke **Berjalan**.
9. **Draft.** Talent mengirim link draft. Status konten menjadi *Menunggu review*. Tim menyetujui atau meminta revisi dengan catatan.
10. **Tayang.** Setelah disetujui, talent mengirim link konten yang sudah tayang. Tim memverifikasi; status menjadi **Tayang**.
11. **Pengajuan pembayaran** (jika ada fee). Admin membuat pengajuan dengan termin, rekening, dan dokumen wajib. Semua Finance menerima N-01.
12. **Pembayaran.** Finance menandai tiap termin dibayar dengan tanggal dan nomor referensi transfer. Status pengajuan menjadi *Dibayar sebagian*, lalu **Lunas**.
13. **Tutup kerja sama.** Ubah status ke **Selesai**. Jika masih ada pengiriman, konten, atau pengajuan yang belum tuntas, sistem meminta *catatan pengecualian* (BRL-07).
14. **Pantau.** Dashboard dan laporan merangkum semuanya.

Langkah 5–7, 8–10, dan 11–12 berjalan **paralel**. Tidak ada urutan wajib di antara ketiganya.

---

## 6. Modul Talent dan undangan portal

Menu: **Talent** (`/app/talent`).

### 6.1 Data talent

- **Data umum:** nama, jenis (KOL / Affiliate / KOL & Affiliate), status (Prospek / Aktif / Nonaktif), email, telepon, niche, catatan.
- **Akun sosial media:** platform, username, URL, jumlah followers.
- **Alamat pengiriman:** bisa lebih dari satu; satu ditandai *utama*.
- **Data sensitif** (tab terpisah, hanya Admin dan Finance): NPWP, rekening bank (bank, nomor, nama pemilik), file KTP dan NPWP.
  - Nilainya disimpan **terenkripsi**.
  - Isinya tidak pernah masuk log; log hanya mencatat *kelompok data apa* yang berubah.
  - Hanya file terbaru yang disimpan; file lama dihapus.
- **Cek duplikat** (FR-TAL-04): saat menyimpan, sistem memperingatkan bila ada talent lain dengan email, telepon, atau platform+username yang sama. Hanya peringatan; penyimpanan tidak diblokir.
- **Tambah cepat:** saat membuat kerja sama, talent baru bisa ditambahkan langsung dari form.

### 6.2 Status talent

| Status | Arti |
|---|---|
| Prospek | Baru dicatat, belum bekerja sama. |
| Aktif | Sedang/pernah bekerja sama. |
| Nonaktif | Tidak lagi diajak bekerja sama. |

### 6.3 Undangan dan akun portal

```mermaid
stateDiagram-v2
    [*] --> BelumDiundang
    BelumDiundang --> Diundang: Admin kirim undangan
    Diundang --> Kedaluwarsa: lewat 72 jam
    Kedaluwarsa --> Diundang: kirim ulang
    Diundang --> Diundang: kirim ulang (undangan lama batal)
    Diundang --> Aktif: talent membuat password
    Aktif --> Nonaktif: Admin menonaktifkan
    Nonaktif --> Aktif: Admin mengaktifkan
```

Label di layar: *Belum diundang, Diundang (menunggu), Undangan kedaluwarsa, Aktif, Nonaktif*.

Aturan undangan:

- Talent harus punya email. Email tidak boleh sudah dipakai akun lain.
- Undangan berlaku **72 jam** (default, diatur di Pengaturan → Sistem; berlaku untuk undangan yang dikirim sesudahnya). Undangan baru otomatis membatalkan undangan sebelumnya.
- Token undangan hanya disimpan dalam bentuk hash; satu tautan hanya bisa dipakai sekali.
- Saat menerima undangan, talent membuat password dan **menyetujui kebijakan privasi** (persetujuan dicatat, FR-PDP-02). Akun talent lalu tertaut ke data talent.
- Talent yang sudah punya akun tidak bisa diundang lagi; gunakan aktif/nonaktif.

### 6.4 Anonimisasi talent (FR-PDP-03/04)

Atas permintaan sah dari pemilik data (UU PDP), pemilik izin **Anonimisasi talent** (bawaan hanya Superadmin) dapat menghapus identitas talent secara permanen. Caranya: buka detail talent → kartu **Zona berbahaya** → **Anonimkan talent**, isi alasan, lalu ketik ulang nama talent.

- **Syarat:** tidak ada kerja sama yang Disepakati, Berjalan, atau Ditunda, dan tidak ada termin yang belum dibayar. Bila syarat belum terpenuhi, kartu menampilkan alasannya dan tombolnya nonaktif.
- **Yang dihapus:**
  - nama (diganti "Talent anonim #id"), email, telepon, catatan internal;
  - akun sosial dan semua alamat;
  - NPWP, data rekening, dan file KTP/NPWP;
  - nama, telepon, dan alamat penerima di pengiriman;
  - nomor rekening dan nama pemilik rekening di pengajuan pembayaran;
  - akun portal: dinonaktifkan, email diganti, sesi diputus, notifikasinya dihapus.
- **Yang tetap disimpan:** kerja sama, alokasi, konten, angka pembayaran beserta nama penerima dan bank (catatan keuangan), serta laporan.
- **Riwayat:** nilai data pribadi di riwayat lama dan teks notifikasi diganti `[dianonimkan]`. Satu entri **Talent dianonimkan** dicatat beserta pelaku, waktu, dan alasannya.
- **Setelah dianonimkan:** halaman detail menampilkan penanda, data talent tidak bisa diubah, akun portal tidak bisa diundang atau diaktifkan, dan talent tidak bisa dipilih untuk kerja sama baru. Tindakan ini **tidak dapat dibatalkan**.

---

## 7. Modul Campaign

Menu: **Campaign** (`/app/campaign`).

- Campaign mengelompokkan kerja sama dalam satu program: nama, tujuan, deskripsi, periode (mulai–selesai), dan PIC.
- Campaign baru berstatus **Draft** dan mendapat kode `CMP-YYYY-NNN`.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Berjalan
    Draft --> Dibatalkan
    Berjalan --> Selesai
    Berjalan --> Dibatalkan
    Selesai --> [*]
    Dibatalkan --> [*]
```

- Halaman detail campaign merangkum kerja sama, konten, dan biaya di dalamnya.
- Laporan *Ringkasan campaign* (RPT-06) membandingkan antar campaign.

---

## 8. Modul Kerja Sama (Collaboration)

Menu: **Kerja Sama** (`/app/collaboration`). Ini adalah **pusat** seluruh proses.

### 8.1 Isi kerja sama

- Talent, jenis kerja sama (KOL / Affiliate), campaign (opsional), PIC, tanggal kesepakatan.
- **Catatan internal** (hanya tim) dan **catatan untuk talent** (tampil di portal).
- **Dokumen** kerja sama (kontrak, dll.).
- Tab di halaman detail: produk (alokasi), pengiriman, konten, pembayaran, dokumen, riwayat.
- Pengiriman, konten, dan pengajuan pembayaran **dibuat dari halaman detail kerja sama**.

### 8.2 Status

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Disepakati
    Draft --> Dibatalkan
    Disepakati --> Berjalan
    Disepakati --> Ditunda
    Disepakati --> Dibatalkan
    Berjalan --> Selesai
    Berjalan --> Ditunda
    Berjalan --> Dibatalkan
    Ditunda --> Disepakati: lanjut (kembali ke status sebelum ditunda)
    Ditunda --> Berjalan: lanjut (kembali ke status sebelum ditunda)
    Ditunda --> Dibatalkan
    Selesai --> [*]
    Dibatalkan --> [*]
```

| Status | Arti dan dampak |
|---|---|
| **Draft** | Masih disusun. **Tidak terlihat di portal talent.** |
| **Disepakati** | Sudah sepakat. Tampil di portal; talent mendapat N-10. Pengajuan pembayaran sudah bisa dibuat. |
| **Berjalan** | Pengiriman/konten sedang berlangsung. |
| **Ditunda** | Dihentikan sementara. Sistem mengingat status sebelumnya; saat dilanjutkan, kembali ke status itu. |
| **Selesai** | Ditutup. Final, tidak bisa diubah. |
| **Dibatalkan** | Batal. Final, tidak bisa diubah. |

### 8.3 Aturan penutupan (BRL-07)

Saat status diubah ke **Selesai**, sistem memeriksa kewajiban yang belum tuntas:

- pengiriman yang belum final (belum Diterima / Dikembalikan / Dibatalkan);
- konten yang belum final (belum Tayang / Dibatalkan);
- pengajuan pembayaran yang belum Lunas / Dibatalkan.

Jika ada, sistem menampilkan daftarnya (mis. "Pengiriman SHP-2026-00001 masih Dalam pengiriman").
Kerja sama tetap bisa ditutup **hanya jika diisi catatan pengecualian**. Catatan ini tersimpan dan terlihat di detail.

### 8.4 Aturan lain

- Pengajuan pembayaran hanya bisa dibuat saat status **Disepakati** atau **Berjalan**.
- Kerja sama berstatus final tidak bisa diubah, termasuk alokasi produknya. Dokumen masih bisa dikelola.
- Hapus kerja sama memakai soft delete.

---

## 9. Modul Produk dan alokasi

Menu: **Produk** (`/app/produk`).

### 9.1 Master produk

- SKU, nama, kategori, deskripsi, komposisi, harga per pcs (dipakai sebagai **nilai acuan** barter), status aktif/nonaktif.
- **Gambar produk:** maksimal 10 gambar (JPG/PNG/WebP), masing-masing maksimal 5 MB. Bisa diurutkan.
  - Gambar diproses ulang: metadata EXIF (termasuk lokasi GPS) dibuang, dan sisi terpanjang diperkecil ke 2000 px bila lebih besar.
- Produk nonaktif tidak bisa dipilih untuk alokasi baru.

### 9.2 Alokasi produk ke kerja sama

- Dari tab *Produk* di detail kerja sama: pilih produk, jumlah, dan nilai per unit.
- **Nilai per unit** otomatis diambil dari harga produk saat itu bila tidak diisi. Setelah tersimpan, nilai ini **tidak ikut berubah** bila harga produk diubah kemudian (BR-PRD-03/04). Nilai barter historis tetap akurat.
- Halaman **Produk → Alokasi** menampilkan semua alokasi lintas kerja sama, beserta berapa yang sudah terkirim.

---

## 10. Modul Pengiriman

Menu: **Pengiriman** (`/app/pengiriman`). Pengiriman dibuat dari detail kerja sama.

### 10.1 Membuat pengiriman

- Pilih item dari alokasi kerja sama beserta jumlahnya. **Total per alokasi tidak boleh melebihi jumlah alokasi.** Pengiriman yang dibatalkan tidak dihitung.
- Pilih alamat talent. Alamat **di-snapshot** saat dipilih; perubahan alamat talent setelahnya tidak mengubah pengiriman ini.
- Pilih ekspedisi. Ekspedisi bisa punya template URL pelacakan, sehingga nomor resi bisa diklik.
- Barang dan alamat hanya bisa diubah selama status **Dikemas** atau **Siap kirim**.

### 10.2 Status

```mermaid
stateDiagram-v2
    [*] --> Dikemas
    Dikemas --> SiapKirim
    Dikemas --> Dibatalkan
    SiapKirim --> Dikemas
    SiapKirim --> DalamPengiriman: resi wajib
    SiapKirim --> Dibatalkan
    DalamPengiriman --> Diterima: tanggal terima wajib
    DalamPengiriman --> GagalKirim
    DalamPengiriman --> Dikembalikan
    GagalKirim --> DalamPengiriman: kirim ulang
    GagalKirim --> Dikembalikan
    GagalKirim --> Dibatalkan
    Diterima --> DalamPengiriman: koreksi (alasan wajib)
    Diterima --> GagalKirim: koreksi
    Diterima --> Dikembalikan: koreksi
    Dikembalikan --> DalamPengiriman: koreksi
    Dikembalikan --> Diterima: koreksi
    Dibatalkan --> Dikemas: aktifkan lagi
```

Label di layar: *Dikemas, Siap kirim, Dalam pengiriman, Diterima, Gagal kirim, Dikembalikan, Dibatalkan*.

Aturan status:

- **Nomor resi wajib** sejak *Dalam pengiriman*. Tanggal kirim otomatis diisi hari ini bila kosong. Talent menerima **N-11**.
- **Diterima** wajib tanggal terima (tidak boleh sebelum tanggal kirim). Bukti terima opsional.
- Status final (**Diterima, Dikembalikan, Dibatalkan**) hanya bisa diubah sebagai **koreksi dengan alasan**. Koreksi tidak dikabarkan ulang ke talent.
- **Gagal kirim** atau **Dikembalikan**: PIC menerima **N-09**.
- Pengiriman batal yang diaktifkan lagi kembali dihitung terhadap alokasi; sistem mengecek kuotanya.
- Setiap perubahan tercatat di riwayat status.
- **Ubah status massal:** dari daftar pengiriman, beberapa pengiriman bisa diubah sekaligus. Yang tidak memenuhi aturan dilewati beserta alasannya; yang lain tetap diproses.

### 10.3 Konfirmasi terima dari talent (BRL-19)

```mermaid
sequenceDiagram
    participant T as Talent (portal)
    participant S as Sistem
    participant P as PIC / Admin
    T->>S: Konfirmasi diterima (tanggal + foto opsional)
    S->>P: N-04 Barang dikonfirmasi diterima
    Note over S: Status pengiriman BELUM berubah<br/>(konfirmasi "menunggu")
    alt Verifikasi
        P->>S: Verifikasi
        S->>S: Status → Diterima (tanggal dari talent)
    else Tolak (alasan wajib)
        P->>S: Tolak
        S->>T: N-14 Konfirmasi ditolak; foto dihapus
        T->>S: Boleh kirim konfirmasi ulang
    end
```

- Hanya bisa dikirim saat paket berstatus *Dalam pengiriman*.
- Hanya **satu konfirmasi menunggu** per pengiriman.
- Jika tim langsung mengubah status ke Diterima secara manual, konfirmasi yang masih menunggu ikut dianggap terverifikasi.

### 10.4 Pengiriman bermasalah

- **Macet:** *Dalam pengiriman* tanpa perubahan status lebih dari **3 hari** (default, lihat §18.4). PIC menerima **N-08** (sekali per periode macet; dihitung ulang bila status berubah lagi).
- **Bermasalah** = macet, gagal kirim, atau dikembalikan. Daftar pengiriman punya filter *Bermasalah* dan *Konfirmasi menunggu*.

---

## 11. Modul Konten (Deliverable)

Menu: **Konten** (`/app/konten`). Konten dibuat dari detail kerja sama.

### 11.1 Membuat konten

- Isi platform, format konten, judul, brief, deadline.
- **Jumlah > 1** membuat beberapa konten terpisah dengan judul bernomor, mis. "Reels #1", "Reels #2".
- Mengubah deadline mengaktifkan lagi pengingat N-06/N-07 untuk konten itu.
- Catatan konten bisa bersifat internal atau *Untuk talent* (tampil di portal).

### 11.2 Status

```mermaid
stateDiagram-v2
    [*] --> BelumMulai
    BelumMulai --> Dikerjakan
    BelumMulai --> MenungguReview
    Dikerjakan --> BelumMulai
    Dikerjakan --> MenungguReview
    MenungguReview --> PerluRevisi: catatan wajib
    MenungguReview --> Disetujui
    PerluRevisi --> MenungguReview
    PerluRevisi --> Dikerjakan
    Disetujui --> Terjadwal
    Disetujui --> Tayang: link + tanggal wajib
    Disetujui --> PerluRevisi
    Terjadwal --> Tayang
    Terjadwal --> Disetujui
    Tayang --> Disetujui: koreksi (alasan wajib)
    Tayang --> Terjadwal: koreksi
    Dibatalkan --> BelumMulai: aktifkan lagi
    Dibatalkan --> Dikerjakan: aktifkan lagi
```

Semua status non-final juga bisa ke **Dibatalkan**.
Label di layar: *Belum mulai, Dikerjakan, Menunggu review, Perlu revisi, Disetujui, Terjadwal, Tayang, Dibatalkan*.

Aturan status:

- **Perlu revisi** wajib catatan untuk talent. Catatan disimpan sebagai catatan *Untuk talent*, dan talent menerima **N-12**.
- **Menunggu review** bisa disertai link draft.
- **Tayang** wajib link konten dan tanggal tayang; langsung dianggap terverifikasi.
- Status final (**Tayang, Dibatalkan**) hanya bisa diubah sebagai **koreksi dengan alasan**. Koreksi dari Tayang membuat konten dianggap belum tayang, tetapi link lama tetap disimpan sebagai acuan.
- Link dan tanggal tayang konten yang sudah Tayang bisa dikoreksi langsung lewat ubah konten.
- **Ubah status massal** tersedia dari daftar konten, dengan aturan yang sama.

### 11.3 Kiriman konten dari talent

```mermaid
sequenceDiagram
    participant T as Talent (portal)
    participant S as Sistem
    participant P as PIC / Admin
    T->>S: Kirim link DRAFT
    S->>S: Konten → Menunggu review
    S->>P: N-05 Konten dikirim
    alt Terima draft
        P->>S: Terima → Disetujui
    else Tolak draft (catatan wajib)
        P->>S: Tolak → Perlu revisi
        S->>T: N-12 Perlu revisi + catatan
    end
    T->>S: Kirim link TAYANG (hanya setelah Disetujui/Terjadwal)
    S->>P: N-05 Konten dikirim
    Note over S: Status belum berubah sampai dicek
    alt Terima
        P->>S: Terima → Tayang (link & tanggal dari talent)
    else Tolak (alasan wajib)
        P->>S: Tolak, status tetap
        S->>T: N-15 Link tayang ditolak; boleh kirim ulang
    end
```

Aturan kiriman:

- **Draft** bisa dikirim dari status Belum mulai, Dikerjakan, atau Perlu revisi.
- **Link tayang** hanya bisa dikirim setelah konten **Disetujui** atau **Terjadwal**. Konten wajib disetujui dulu (keputusan V1.0).
- Hanya **satu kiriman menunggu** per konten.
- Jika tim mengubah status secara manual, kiriman yang masih menunggu ikut diselesaikan sesuai status tujuannya.

### 11.4 Penanda waktu

- **Mendekati deadline:** konten belum final dengan deadline ≤ 3 hari lagi (default, lihat §18.4). PIC dan talent menerima **N-06** sekali per konten.
- **Terlambat:** deadline sudah lewat (WIB) dan konten belum final. PIC dan talent menerima **N-07** sekali per konten.
- Daftar konten punya filter penanda *Terlambat* dan *Mendekati deadline*.

---

## 12. Modul Keuangan (Pembayaran)

Menu: **Keuangan** dengan tiga halaman:

- **Pengajuan** (`/app/keuangan/pengajuan`): daftar semua pengajuan.
- **Termin** (`/app/keuangan/termin`): antrean termin belum dibayar, untuk Finance.
- **Riwayat** (`/app/keuangan/riwayat`): termin yang sudah dibayar.

Di bawah kartu angka setiap halaman ada grafik. Setiap grafik punya tombol **Tabel** untuk melihat angka yang sama dalam bentuk tabel.

| Halaman | Grafik | Cakupan |
|---|---|---|
| Pengajuan | **Nilai pengajuan per bulan**: total termin menurut bulan pengajuan dibuat (WIB), 6 bulan terakhir, dipecah sudah/belum dibayar. Pengajuan dibatalkan tidak dihitung. | Semua pengajuan, sama dengan kartu angka. |
| Pengajuan | **Status pengajuan**: jumlah per status. Klik status untuk menyaring daftar. | Semua pengajuan. |
| Termin | **Umur termin**: nominal belum dibayar per kelompok (lewat > 30 hari, lewat 1–30 hari, 0–7 hari lagi, 8–30 hari lagi, > 30 hari lagi, tanpa jatuh tempo). Klik kelompok untuk menyaring. | Mengikuti filter campaign dan PIC. |
| Termin, Riwayat | **Per jenis pembayaran**: lima jenis terbesar, sisanya digabung "Lainnya". Klik jenis untuk menyaring. | Termin: campaign dan PIC. Riwayat: semua filter. |
| Riwayat | **Dibayar per bulan** menurut tanggal bayar: 12 bulan terakhir, atau bulan-bulan dalam periode yang dipilih (paling banyak 24 bulan terakhir). | Semua filter. |

### 12.1 Membuat pengajuan (Admin)

Dari tab *Pembayaran* di detail kerja sama (status Disepakati/Berjalan):

- **Jenis pembayaran** (master data). Tiap jenis menentukan **dokumen wajib**, mis. invoice atau kontrak.
  - KTP/NPWP tidak diunggah ulang; diambil dari data sensitif talent.
- **Alasan / keterangan** pembayaran.
- **Rekening penerima** (nama pemilik, bank, nomor).
  - Pengguna dengan akses rekening (Admin) bisa mengisinya.
  - Superadmin memakai rekening talent apa adanya dan tidak bisa mengubahnya (BRL-17). Jika talent belum punya rekening, pengajuan ditolak dengan pesan untuk melengkapi Data Sensitif lebih dulu.
- **Termin**: satu atau lebih, mis. DP dan Pelunasan, masing-masing dengan nominal dan jatuh tempo.
- **Total = jumlah nominal semua termin** (BRL-11), dihitung otomatis.
- Tidak ada draft: pengajuan langsung berstatus **Belum dibayar** (FR-PAY-04). Semua Finance menerima **N-01**.

### 12.2 Status pengajuan

Status pengajuan **dihitung otomatis dari termin**:

| Status | Kondisi |
|---|---|
| **Belum dibayar** | Belum ada termin yang dibayar. |
| **Dibayar sebagian** | Sebagian termin sudah dibayar. |
| **Lunas** | Semua termin sudah dibayar. |
| **Dibatalkan** | Dibatalkan Admin (alasan wajib). Tetap dibatalkan. |

```mermaid
stateDiagram-v2
    [*] --> BelumDibayar: pengajuan dibuat
    BelumDibayar --> DibayarSebagian: sebagian termin dibayar
    DibayarSebagian --> Lunas: semua termin dibayar
    BelumDibayar --> Lunas: semua termin dibayar
    DibayarSebagian --> BelumDibayar: koreksi tanda dibayar
    Lunas --> DibayarSebagian: koreksi tanda dibayar
    BelumDibayar --> Dibatalkan: Admin batalkan (alasan wajib)
```

### 12.3 Proses Finance

```mermaid
sequenceDiagram
    participant A as Admin
    participant S as Sistem
    participant F as Finance
    participant T as Talent
    A->>S: Buat pengajuan + termin + dokumen
    S->>F: N-01 Pengajuan baru
    F->>S: (opsional) Tambah catatan
    S->>A: N-03 Catatan Finance (ke Admin pembuat & PIC)
    F->>S: Tandai termin dibayar (tanggal + no. referensi + bukti opsional)
    S->>S: Hitung ulang status pengajuan
    S->>A: N-02 Termin dibayar
    S->>T: N-02 Termin dibayar
    opt Salah tandai
        F->>S: Koreksi tanda dibayar (alasan wajib)
        S->>A: N-02 Tanda dibayar dikoreksi
        S->>T: N-02
    end
```

Aturan pembayaran:

- **Hanya Finance** yang bisa menandai termin dibayar (BRL-09).
- **Tandai dibayar:** tanggal bayar dan nomor referensi transfer wajib; bukti transfer opsional.
  - Pengajuan dikunci saat diproses, sehingga dua Finance tidak bisa menandai termin yang sama bersamaan.
- **Koreksi tanda dibayar:** alasan wajib (BRL-12). Termin kembali *belum dibayar*. Data pembayaran lama tetap tercatat di riwayat, dan bukti transfer yang lama tidak berlaku lagi.
- **Pengajuan yang sudah punya termin dibayar tidak bisa diubah atau dibatalkan** (BRL-10). Untuk mengubahnya, koreksi tanda dibayarnya dulu.
- **Batalkan pengajuan:** hanya bila belum ada termin dibayar, alasan wajib.
- **Catatan Finance:** Finance bisa menambah catatan (mis. "invoice kurang tanda tangan"). Admin pembuat dan PIC menerima **N-03**. Dashboard Admin menampilkan pengajuan dengan catatan Finance yang perlu ditindaklanjuti.
- **Termin terlambat:** termin belum dibayar yang jatuh temponya sudah lewat (WIB). Tampil di dashboard Finance dan laporan pembayaran.

### 12.4 Pengingat jatuh tempo

- **Angka merah di menu.** Menu *Keuangan → Termin belum dibayar* menampilkan jumlah termin yang lewat jatuh tempo, untuk semua pengguna dengan akses pembayaran. Saat submenu Keuangan tertutup, angkanya pindah ke menu Keuangan.
- **Ringkasan di lonceng.** Setiap pagi pukul 07.00 WIB:
  - **N-18** bila ada termin yang baru masuk batas *mendekati jatuh tempo* (bawaan 3 hari, diatur di Pengaturan → Sistem).
  - **N-19** bila ada termin yang baru lewat jatuh tempo.
- **Satu baris per jenis, bukan per termin.** Isinya jumlah termin, total nominal, dan termin yang paling mendesak, misalnya "5 termin, total Rp8.550.000 sudah lewat jatuh tempo. Terlama: PAY-2026-00001 · Pelunasan (lewat 5 hari)."
  - Selama ringkasan itu **belum dibaca**, pengingat berikutnya memperbarui baris yang sama dan menaikkannya ke atas, tidak menambah baris baru.
  - Setelah dibaca, pengingat berikutnya membuat baris baru.
- **Penerima.** Finance menerima ringkasan semua termin. Admin pembuat pengajuan dan PIC kerja sama menerima ringkasan pengajuan miliknya saja ("… dari pengajuan Anda"). Talent tidak menerima.
- **Kapan diingatkan lagi.** Setiap termin memicu pengingat sekali per kondisi. Termin dapat memicu lagi bila jatuh temponya diubah atau tanda dibayarnya dikoreksi. Termin yang sudah terlambat tidak diberi pengingat "mendekati jatuh tempo".

---

## 13. Portal Talent

Alamat: `/portal`. Talent hanya melihat **datanya sendiri**, dan hanya kerja sama yang sudah **keluar dari Draft** (FR-PTL-03, FR-PTL-11).

| Menu | Yang bisa dilakukan talent |
|---|---|
| **Beranda** | Ringkasan: konten yang harus dikerjakan, pengiriman yang sedang jalan, pembayaran. Hanya hal yang masih menjadi tugas talent yang dihitung; konten yang sedang direview tidak ikut. |
| **Kerja sama** | Daftar dan detail kerja sama, termasuk catatan untuk talent, produk, pengiriman, konten, dan pembayaran. |
| **Pengiriman** (di detail kerja sama) | Melihat status dan resi; **konfirmasi barang diterima** (tanggal + foto). |
| **Konten** | Melihat brief, deadline, catatan revisi; **kirim link draft** dan **kirim link tayang**. |
| **Pembayaran** | Status pengajuan dan termin. Urutan: yang masih berjalan di atas, lalu lunas, lalu dibatalkan. |
| **Notifikasi** | Daftar notifikasi; tandai dibaca. |
| **Profil** | Ubah nomor telepon, password, alamat pengiriman (tambah/ubah/hapus/jadikan utama), dan akun sosial media. |

- Setiap perubahan profil dari portal mengirim **N-13** ke PIC kerja sama aktif talent itu. Jika tidak ada PIC aktif, N-13 dikirim ke semua Admin.
- Talent **tidak bisa** mengubah data sensitif (NPWP, rekening, KTP); itu diubah Admin.
- Pengiriman konfirmasi dan konten dibatasi 20 kali per menit untuk mencegah spam.

---

## 14. Notifikasi dan pengingat otomatis

Notifikasi tampil di ikon lonceng (aplikasi internal dan portal). Notifikasi lebih dari **90 hari** dihapus otomatis setiap hari pukul 02.30 WIB.

| Kode | Kejadian | Penerima | Pemicu |
|---|---|---|---|
| N-01 | Pengajuan pembayaran baru | Semua Finance | Admin membuat pengajuan |
| N-02 | Termin ditandai dibayar / tanda dibayar dikoreksi | Admin pembuat, PIC, talent | Finance |
| N-03 | Catatan baru dari Finance | Admin pembuat, PIC | Finance |
| N-04 | Talent mengonfirmasi barang diterima | PIC | Portal talent |
| N-05 | Talent mengirim link konten (draft/tayang) | PIC | Portal talent |
| N-06 | Konten mendekati deadline | PIC, talent | Terjadwal 07.00 WIB, sekali per konten |
| N-07 | Konten terlambat | PIC, talent | Terjadwal 07.00 WIB, sekali per konten |
| N-08 | Pengiriman macet (melewati batas macet) | PIC | Terjadwal 07.00 WIB, sekali per periode macet |
| N-09 | Pengiriman gagal kirim / dikembalikan | PIC | Perubahan status pengiriman |
| N-10 | Kerja sama baru (keluar dari Draft) | Talent | Perubahan status kerja sama |
| N-11 | Produk mulai dikirim | Talent | Status → Dalam pengiriman |
| N-12 | Konten perlu revisi (dengan catatan) | Talent | Status → Perlu revisi / draft ditolak |
| N-13 | Talent mengubah profil/alamat/sosmed | PIC kerja sama aktif, atau semua Admin | Portal talent |
| N-14 | Konfirmasi terima ditolak | Talent | Tim menolak konfirmasi |
| N-15 | Link tayang ditolak | Talent | Tim menolak kiriman tayang |
| N-16 | Error aplikasi baru (atau muncul lagi setelah ditandai selesai) | Pemilik *Pantau sistem* | Otomatis saat error server terjadi |
| N-17 | Job antrean gagal setelah semua percobaan | Pemilik *Pantau sistem* | Otomatis, paling banyak sekali per jam per jenis job |
| N-18 | Ringkasan termin mendekati jatuh tempo | Semua Finance; Admin pembuat dan PIC (hanya pengajuan miliknya) | Terjadwal 07.00 WIB, bila ada termin yang baru masuk batas |
| N-19 | Ringkasan termin lewat jatuh tempo | Semua Finance; Admin pembuat dan PIC (hanya pengajuan miliknya) | Terjadwal 07.00 WIB, bila ada termin yang baru terlambat |

Catatan:

- N-14 dan N-15 adalah tambahan V1.0 di luar daftar BRD.
- Jika kerja sama tidak punya PIC, notifikasi "untuk PIC" dikirim ke semua Admin.
- Email di luar notifikasi: undangan portal, pembuatan akun internal (tautan set password), dan reset password. Email dikirim lewat **queue**, jadi **queue worker harus berjalan** di server.

Jadwal otomatis (perlu **scheduler** berjalan di server):

| Jadwal | Perintah | Fungsi |
|---|---|---|
| Setiap hari 07.00 WIB | `app:kirim-pengingat` | N-06, N-07, N-08, N-18, N-19 |
| Setiap hari 02.30 WIB | `app:hapus-notifikasi-lama` | Hapus notifikasi > 90 hari |
| Setiap Minggu 03.00 WIB | `queue:prune-failed --hours=720` | Hapus job gagal > 30 hari (SCH-08) |
| Setiap Minggu 03.15 WIB | `model:prune` (SystemError) | Hapus error yang selesai > 30 hari atau tidak muncul lagi > 90 hari |

---

## 15. Dashboard per role

Halaman awal `/app` menampilkan dashboard sesuai role.

### Admin

- **Filter:** periode (dari–sampai), campaign, PIC.
- **Kartu tindakan**, masing-masing bisa diklik ke daftar yang sudah terfilter:
  - konten terlambat dan mendekati deadline;
  - kerja sama yang belum ada pengiriman;
  - pengiriman bermasalah;
  - konfirmasi terima yang menunggu verifikasi;
  - pengajuan dengan catatan Finance.
- Grafik status pengiriman, status konten, dan ringkasan kerja sama.

### Finance

- Termin belum dibayar, termin terlambat, termin jatuh tempo terdekat.
- Grafik jatuh tempo per minggu ke depan dan arus pembayaran.
- Pintasan ke antrean termin.

### Superadmin

- Jumlah pengguna per role.
- **Kesehatan sistem**: antrean job dan job gagal terbaru. Job yang menunggu terlalu lama menandakan queue worker tidak berjalan.
- Aktivitas login harian, termasuk login gagal.

### Management

- Statistik talent ringkas.
- Dashboard Management lengkap **ditunda ke V2**. Untuk sementara, Management memakai menu **Laporan**.

---

## 16. Laporan dan export

### 16.1 Laporan

Menu **Laporan** (`/app/laporan/...`). Setiap laporan punya filter (periode, campaign, PIC, sesuai laporannya) dan bisa di-export.

| Kode | Laporan | Alamat | Akses |
|---|---|---|---|
| RPT-01 | Rekap kerja sama | `laporan/kerja-sama` | Admin, Management |
| RPT-02 | Rekap produk barter | `laporan/produk-barter` | Admin, Finance, Management |
| RPT-03 | Status pengiriman | `laporan/pengiriman` | Admin, Management |
| RPT-04 | Penyelesaian konten | `laporan/konten` | Admin, Management |
| RPT-05 | Pengajuan dan pembayaran | `laporan/pembayaran` | Admin, Finance, Management |
| RPT-06 | Ringkasan campaign | `laporan/campaign` | Admin, Management |
| RPT-07 | Aktivasi portal talent | `laporan/portal-talent` | Superadmin, Admin |

### 16.2 Export

Tombol **Export** (XLSX atau CSV) tersedia di setiap laporan dan di halaman daftar:
Talent, Kerja Sama, Pengiriman, Konten, Pengajuan, Termin, Riwayat pembayaran, Campaign, Produk.

Aturan export:

- **Mengikuti filter yang sedang aktif** di halaman.
- **Maksimal 10.000 baris.** Jika lebih, export ditolak dengan pesan agar filter dipersempit.
- Tanggal dan waktu memakai **WIB**.
- Kolom rekening/data sensitif hanya muncul utuh untuk role yang berhak. Role lain mendapat nilai tersamar.
- Isi sel yang diawali `=`, `+`, `-`, atau `@` diamankan, agar tidak dieksekusi sebagai rumus oleh Excel.
- Setiap export **tercatat di log aktivitas**: siapa, kapan, data apa, dan filter apa.
- Tombol Export hanya tampil bagi role yang punya hak *Export data*; tanpa hak itu, alamat export juga ditolak.
- Dibatasi 20 export per menit per pengguna.

---

## 17. Riwayat dan log aktivitas

- Halaman detail campaign, kerja sama, pengiriman, konten, dan pengajuan punya tab **Riwayat**.
  - Riwayat mencatat siapa mengubah apa, kapan, dan dari nilai apa ke nilai apa.
  - Hanya terlihat oleh role dengan hak *lihat log aktivitas*.
- Pengiriman dan konten juga punya **riwayat status** tersendiri, termasuk alasan koreksi.
- **Data sensitif tidak pernah masuk log.** Log hanya mencatat bahwa kelompok data tertentu berubah.
- Export juga tercatat (log `export`).

---

## 18. Pengaturan: pengguna, hak akses, master data, dan sistem

### 18.1 Pengguna internal (Superadmin)

`/app/pengaturan/pengguna`:

- Tambah pengguna (nama, email, role). Pengguna menerima email tautan untuk membuat password.
- Ubah data dan role, aktif/nonaktifkan, kirim ulang tautan password.
- Pengguna nonaktif tidak bisa login dan tidak bisa dipilih sebagai PIC baru.

### 18.2 Hak akses role (Superadmin)

`/app/pengaturan/hak-akses`: matriks hak akses × role (Superadmin, Admin, Finance, Management) dengan kotak centang.

- Hak akses dikelompokkan per modul, masing-masing dengan penjelasan singkat.
- **Menu, halaman, dan tombol mengikuti hak akses**, jadi perubahan langsung berlaku pada klik berikutnya bagi semua pengguna di role itu. Tidak perlu logout.
- Cara simpan: centang/hapus centang → sel berubah ditandai kuning → **Simpan** → dialog ringkasan perubahan (+ ditambahkan, − dicabut) → konfirmasi.
- **Kembalikan ke default** per role (menu ⋯ di judul kolom), dengan pratinjau perubahannya.
- **Riwayat perubahan** tampil di bawah tabel: siapa, kapan, hak apa yang ditambahkan/dicabut.
- Role Talent tidak diatur di sini; akses portal tetap. Tidak ada penambahan role baru (keputusan V1.0).

Aturan pengaman (diperiksa di server; sel bergembok di layar):

| Aturan | Alasan |
|---|---|
| *Kelola pengguna* dan *Atur hak akses* hanya untuk Superadmin, tidak bisa dicabut atau diberikan ke role lain | Mencegah sistem terkunci dan role lain menaikkan aksesnya sendiri |
| *Kelola master data & ambang batas* selalu dimiliki Superadmin (boleh juga diberikan ke role lain) | Superadmin tetap bisa mengurus master data dan ambang batas |
| Superadmin tidak bisa diberi *data sensitif*, *rekening lengkap*, atau *tandai dibayar* | BRL-17 |
| *Buat pengajuan* dan *Tandai dibayar* tidak boleh dimiliki satu role | Pemisahan tugas BRL-09 (pengaju ≠ pembayar) |
| Hak *kelola* otomatis membutuhkan hak *lihat* yang sama (mis. Kelola konten → Lihat konten; Lihat pengiriman/konten → Lihat kerja sama). Mencentang menambah yang dibutuhkan; mencabut ikut mencabut yang bergantung | Tombol tidak tampil di halaman yang tidak bisa dibuka |

Yang **tidak** ikut diatur lewat halaman ini (masih ditentukan jenis role): isi dashboard, notifikasi pengajuan baru ke semua Finance, Finance hanya melihat kerja sama yang punya pengajuan, dan akses portal talent.

Catatan teknis: menjalankan ulang seeder saat deploy **tidak** menimpa pengaturan dari halaman ini; seeder hanya memasang default untuk hak akses yang baru ditambahkan.

### 18.3 Master data

`/app/pengaturan/master`. Superadmin bisa mengubah; role internal lain hanya melihat.

| Jenis | Fungsi |
|---|---|
| **Ekspedisi** | Daftar kurir untuk pengiriman. Template URL pelacakan membuat nomor resi bisa diklik. |
| **Platform** | Media sosial/marketplace untuk akun talent dan konten. |
| **Format konten** | Pilihan format saat membuat konten (Reels, Story, Video, dll.). |
| **Niche** | Kategori talent. |
| **Jenis pembayaran** | Jenis pengajuan beserta **dokumen wajib** yang harus dilampirkan. |

Data master tidak dihapus, hanya dinonaktifkan. Data lama yang sudah memakainya tetap utuh.

### 18.4 Sistem

`/app/pengaturan/sistem`. Terbuka untuk pemilik hak **Kelola master data & ambang batas** (`settings.manage`) atau **Pantau sistem** (`system.jobs.view`); default keduanya Superadmin.

**Ambang batas** (FR-SET-03). Diubah hanya oleh pemilik `settings.manage`; perubahan langsung berlaku dan tercatat di *Riwayat perubahan* (nilai lama → baru).

| Nilai | Default | Rentang | Dipakai untuk |
|---|---|---|---|
| Batas mendekati deadline | 3 hari | 1–30 | Penanda *Mendekati deadline* di daftar konten/dashboard dan pengingat N-06 |
| Batas mendekati jatuh tempo pembayaran | 3 hari | 1–30 | Pengingat N-18 untuk termin belum dibayar |
| Batas pengiriman macet | 3 hari | 1–30 | Penanda *Macet* di daftar pengiriman/laporan dan pengingat N-08 |
| Masa berlaku undangan portal | 72 jam | 1–168 | Undangan yang dikirim **setelah** nilai diubah; undangan lama tetap memakai masa berlakunya sendiri |

Mengubah batas tidak mengirim ulang pengingat yang sudah terkirim. Pengingat baru mengikuti nilai baru pada jadwal 07.00 WIB berikutnya.

**Antrean dan job gagal** (FR-SET-04), hanya untuk pemilik `system.jobs.view`:

- **Antrean:** jumlah job yang menunggu dan umur job tertua. Bila ada job menunggu lebih dari 10 menit, muncul peringatan bahwa *queue worker* kemungkinan mati (email dan notifikasi tertunda).
- **Job gagal:** job yang tetap gagal setelah dicoba ulang otomatis (biasanya email gagal terkirim). Klik untuk melihat error lengkap; tombol *Salin detail* untuk diteruskan ke developer. Halaman ini hanya untuk melihat: coba ulang dilakukan developer di server. Entri lebih dari 30 hari dihapus otomatis.
- **Info server:** lingkungan, mode debug (peringatan merah bila aktif di production), zona waktu, driver email dan antrean, versi PHP/Laravel.
- **Error aplikasi:** setiap error server tercatat otomatis, dikelompokkan per sumber, lengkap dengan jumlah kejadian, alamat halaman, pengguna, dan stack trace. Panel ini tampil paling atas bila ada error yang belum ditangani. Setelah developer memperbaiki, klik **Tandai selesai**; bila error yang sama muncul lagi, error dibuka kembali dan pemantau diberi tahu lagi.

**Peringatan masalah sistem.** Pemilik *Pantau sistem* melihat penanda merah "N masalah sistem" di header setiap halaman selama ada error yang belum ditangani atau job gagal dalam 24 jam terakhir. Penanda itu, notifikasi N-16/N-17 di lonceng, dan kartu "Error & job gagal" di dashboard Superadmin semuanya membuka halaman ini (langsung ke detailnya untuk notifikasi).

**Halaman error untuk pengguna.** Bila pengguna membuka halaman tanpa akses (403), alamat yang salah (404), terlalu sering mengirim (429), atau terjadi kesalahan server (500/503), tampil halaman error bergaya aplikasi dengan tombol kembali. Error 500 menampilkan **kode error** (`ERR-…`) yang bisa disalin; kode yang sama tercatat di panel Error aplikasi, sehingga laporan pengguna mudah dicocokkan. Saat mode debug aktif (lingkungan developer), error 500 tetap memakai halaman debug Laravel.

---

## 19. Aturan bisnis ringkas

| Kode | Aturan |
|---|---|
| BRL-07 | Kerja sama ditutup (Selesai) dengan kewajiban belum tuntas wajib disertai catatan pengecualian. |
| BRL-09 | Hanya Finance yang menandai termin dibayar. |
| BRL-10 | Pengajuan dengan termin dibayar tidak bisa diubah atau dibatalkan. |
| BRL-11 | Total pengajuan = jumlah nominal termin. |
| BRL-12 | Pembatalan pengajuan dan koreksi tanda dibayar wajib alasan. |
| BRL-14 | Penghapusan bersifat soft delete. |
| BRL-17 | Superadmin tidak melihat data sensitif dan tidak bisa menandai dibayar. |
| BRL-19 | Konfirmasi terima dari talent harus diverifikasi tim sebelum status menjadi Diterima. |
| — | Kerja sama Draft tidak terlihat oleh talent. |
| — | Pengiriman tidak boleh melebihi jumlah alokasi produk. |
| — | Resi wajib sejak Dalam pengiriman; Diterima wajib tanggal terima. |
| — | Konten Perlu revisi wajib catatan untuk talent; Tayang wajib link dan tanggal. |
| — | Link tayang dari talent hanya diterima setelah konten Disetujui. |
| — | Status final hanya bisa dikoreksi dengan alasan. |
| — | Nilai barter per unit dikunci saat alokasi dibuat. |
| — | Semua perhitungan "hari ini", terlambat, dan jatuh tempo memakai WIB. |

Daftar lengkap ada di BRD §BRL-01..20.

---

## 20. Belum tersedia / rencana berikutnya

| Hal | Status |
|---|---|
| **Dashboard Management** lengkap | Ditunda ke V2. |
| **Insight konten** (views, engagement) | V2. |
| **Invoice** otomatis | V2, perlu diskusi. |
| Persiapan go-live | Tersedia: backup harian terenkripsi, `app:cek-konfigurasi`, `app:reset-for-golive` dan `app:tandai-golive`. Lihat README. Tersisa: pemasangan server, lokasi backup luar VPS, dan uji pemulihan di server. |

---

*Disusun dari kode aplikasi per 11 Desember 2026 (branch `feature/laporan`). Jika aplikasi berubah, perbarui dokumen ini.*
