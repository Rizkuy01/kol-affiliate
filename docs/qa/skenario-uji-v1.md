# Skenario uji QA: KOL & Affiliate Management V1.0 (MVP)

Dokumen ini untuk tim QA yang menguji V1.0 sebelum go-live. Acuan kelulusan: BRD v0.2 §19. Rincian perilaku setiap modul ada di [`docs/panduan-sistem.md`](../panduan-sistem.md). Bila dokumen ini dan panduan berbeda, panduan yang berlaku.

## 1. Akses

### 1.1 Alamat

- Area internal: `https://<domain-qa>/app`
- Portal talent: `https://<domain-qa>/portal`

Keduanya memakai satu halaman login: `https://<domain-qa>/login`. Pengguna diarahkan sesuai role.

### 1.2 Akun uji

Semua password: `password`.

| Email | Role | Catatan |
|---|---|---|
| `superadmin@kol.test` | Superadmin | Pengguna, hak akses, master data, sistem, anonimisasi |
| `admin@kol.test` | Admin | PIC utama kerja sama |
| `rina@kol.test`, `bagas@kol.test`, `tiara@kol.test` | Admin | PIC tambahan |
| `finance@kol.test` | Finance | Menandai pembayaran |
| `management@kol.test` | Management | Hanya melihat, dashboard Management belum ada (lihat §5) |
| `talent@kol.test` | Talent | Portal talent atas nama **Nadia Kusuma** |
| `<nama>.<nama>@contoh.test` | Talent | Talent demo lain yang sudah aktif di portal, mis. dari halaman detail talent → Akun portal |

### 1.3 Data demo

- **Tema dan isi:** data demo bertema **Little Joy Indonesia** (MPASI):
  - 14 produk, sekitar 56 talent, 100 kerja sama, 70 pengiriman, 140 konten, dan 65 pengajuan pembayaran.
  - Tanggalnya relatif terhadap hari seeding: ada riwayat 6 bulan, aktivitas "hari ini", serta deadline dan jatuh tempo sampai 3 bulan ke depan.
- **Data bergerak sendiri:** bila `DEMO_MODE=true`, setiap pagi pukul 06.30 WIB beberapa paket diterima, draft dikirim, konten tayang, termin dibayar, dan 1 sampai 2 kerja sama baru dibuat. Nomor referensi bisa bertambah dari hari ke hari.
- **Bukan defect:**
  - Nilai acuan produk adalah perkiraan, dan ditandai di deskripsi produk.
  - Link konten tayang memakai post Instagram asli Little Joy, sehingga nama pembuat di pratinjau bisa berbeda dengan nama talent di aplikasi.
  - Link TikTok memakai profil resmi dan tampil sebagai tautan, bukan pratinjau video.
- **Reset data:** minta developer menjalankan `php artisan migrate:fresh --seed` di server QA. Semua data uji akan hilang.

## 2. Cara melapor defect

Satu defect satu laporan, berisi:

| Kolom | Isi |
|---|---|
| Judul | Singkat dan spesifik, mis. "Termin tidak bisa ditandai dibayar bila jatuh tempo kosong" |
| Tingkat | **Kritis:** data salah/hilang, kebocoran akses, alur utama terhenti. **Mayor:** fitur tidak berjalan tetapi ada jalan lain. **Minor:** tampilan, teks, kenyamanan |
| Akun dan role | Email yang dipakai |
| Langkah | Urutan klik/isian sampai masalah muncul |
| Diharapkan vs terjadi | Apa yang seharusnya, apa yang terjadi |
| Bukti | Screenshot atau rekaman layar, nomor referensi (`COL-…`, `SHP-…`, `PAY-…`), dan kode error bila ada (`ERR-…`) |
| Perangkat | Browser, desktop/ponsel, tema terang/gelap |

Kriteria lulus (BRD §19 butir 6): **tidak ada defect kritis yang terbuka**.

## 3. Skenario utama

### 3.1 Siklus kerja sama ujung ke ujung (BRD §19 butir 2)

Skenario ini juga dijalankan otomatis oleh test `tests/Feature/EndToEnd/CollaborationLifecycleTest.php`. Di QA, jalankan secara manual dengan talent baru.

| No | Aktor | Langkah | Hasil diharapkan |
|---|---|---|---|
| E1 | Admin | Tambah talent baru dengan email yang bisa Anda buka, lalu **Undang ke portal** | Email undangan terkirim. Periksa juga folder spam |
| E2 | Talent | Buka tautan undangan, buat password, setujui kebijakan privasi | Masuk ke portal. Detail talent menampilkan akun portal "Aktif" |
| E3 | Admin | Buat kerja sama untuk talent itu, tambah alokasi produk, ubah status ke **Disepakati** lalu **Berjalan** | Talent menerima notifikasi kerja sama dimulai |
| E4 | Admin | Buat pengiriman dari tab Pengiriman, ubah ke **Siap kirim**, lalu **Dalam pengiriman** dengan nomor resi | Talent menerima notifikasi paket dikirim. Klik resi membuka halaman lacak ekspedisi |
| E5 | Talent | Di portal, **Konfirmasi diterima** pada paket | Admin menerima notifikasi. Status menunggu verifikasi |
| E6 | Admin | Verifikasi konfirmasi terima | Status pengiriman **Diterima**, tanggal terima dari talent |
| E7 | Admin | Tambah konten di tab Konten | Konten tampil di portal talent |
| E8 | Talent | Kirim link draft dari portal | Konten **Menunggu review**. Admin menerima notifikasi |
| E9 | Admin | Setujui draft | Konten **Disetujui** |
| E10 | Talent | Kirim link konten tayang dan tanggal tayang | Menunggu verifikasi tim |
| E11 | Admin | Terima link tayang | Konten **Tayang**. Pratinjau Instagram tampil di detail konten |
| E12 | Admin | Buat pengajuan pembayaran dengan dua termin: **DP** dan **Pelunasan** | Pengajuan **Belum dibayar**. Finance menerima notifikasi |
| E13 | Finance | Tandai DP dibayar (tanggal, referensi transfer, bukti) | Pengajuan **Dibayar sebagian** |
| E14 | Finance | Tandai Pelunasan dibayar | Pengajuan **Lunas** |
| E15 | Admin | Ubah status kerja sama ke **Selesai** | Selesai tanpa diminta catatan pengecualian, karena semua kewajiban tuntas |

### 3.2 Pembatasan akses (BRD §19 butir 3, NFR-SEC-11)

| No | Langkah | Hasil diharapkan |
|---|---|---|
| A1 | Login sebagai talent A, buka URL detail kerja sama/pengiriman/konten milik talent B (salin ULID dari area internal) | 404. Data talent B tidak terlihat sama sekali |
| A2 | Login Management atau Superadmin, buka detail talent | Bagian **Data sensitif** (NPWP, rekening, KTP/NPWP) tidak tampil |
| A3 | Login Management, buka detail pengajuan pembayaran | Nomor rekening tersamar (`•••• 1234`) |
| A4 | Login Management atau Superadmin, export data talent/pembayaran | Kolom NPWP dan rekening tidak ada di file |
| A5 | Login Admin, coba **Tandai dibayar** pada termin | Tombol tidak ada. Akses langsung ke URL ditolak (403) |
| A6 | Login Finance, buka daftar kerja sama | Hanya kerja sama yang punya pengajuan pembayaran yang tampil |
| A7 | Login talent, buka `/app` | Ditolak dengan halaman "Anda tidak memiliki akses" |
| A8 | Login sebagai pengguna internal yang dinonaktifkan Superadmin | Login ditolak dengan pesan "Akun tidak aktif" |

Matriks lengkap ada di panduan §3.2. Superadmin dapat mengubah hak akses lewat **Pengaturan → Hak akses**. Bila matriks diubah saat QA, catat di laporan.

### 3.3 Skenario per modul

| No | Modul | Skenario | Hasil diharapkan |
|---|---|---|---|
| M1 | Login | Salah password 5 kali dalam 1 menit | Login ditahan sementara |
| M2 | Login | Lupa password, buka tautan reset dari email | Password baru bisa dipakai. Tautan hanya sekali pakai |
| M3 | Pencarian global | Tekan `Ctrl+K`, cari nama talent, username `@…`, nomor telepon `08…`, dan nomor `COL-…` | Hasil sesuai, maksimal 5 per kelompok. Enter membuka detail |
| M4 | Talent | Tambah talent dengan email/telepon yang sudah dipakai | Peringatan kemungkinan data ganda |
| M5 | Talent | Hapus talent yang punya kerja sama | Talent disembunyikan, tidak dihapus permanen |
| M6 | Anonimisasi | Superadmin menganonimkan talent tanpa kerja sama aktif (detail talent → Zona berbahaya) | Identitas berganti "Talent anonim #id", kontak/alamat/rekening/KTP hilang, akun portal tidak bisa login, riwayat lama berisi `[dianonimkan]` |
| M7 | Anonimisasi | Coba anonimkan talent yang masih punya kerja sama Berjalan | Tombol nonaktif disertai alasan |
| M8 | Campaign | Buat campaign, ubah status, lihat detail | Daftar kerja sama dan ringkasan tampil |
| M9 | Produk | Tambah produk dengan beberapa gambar, alokasikan ke kerja sama | Rekap alokasi bertambah. Nilai barter terkunci saat alokasi dibuat |
| M10 | Pengiriman | Ubah status massal beberapa pengiriman | Hanya transisi yang sah yang berhasil. Sisanya dilaporkan |
| M11 | Pengiriman | Biarkan pengiriman **Dalam pengiriman** lebih dari ambang batas | Tanda "Macet" muncul dan notifikasi pengingat terkirim keesokan pagi |
| M12 | Konten | Minta revisi tanpa catatan | Ditolak: catatan untuk talent wajib |
| M13 | Konten | Konten lewat deadline belum tayang | Penanda "Terlambat" |
| M14 | Keuangan | Koreksi termin yang sudah dibayar (Finance) | Wajib alasan. Termin kembali belum dibayar |
| M15 | Keuangan | Termin lewat jatuh tempo | Angka merah di menu Keuangan → Termin belum dibayar, dan notifikasi ringkasan tiap pagi (satu baris, bukan satu per termin) |
| M16 | Portal | Talent mengubah telepon dan alamat dari Profil | Tersimpan. Admin menerima notifikasi |
| M17 | Portal | Buka portal di ponsel lebar 360px | Semua halaman bisa dipakai tanpa geser ke samping |
| M18 | Notifikasi | Tandai semua dibaca | Angka di lonceng hilang |
| M19 | Laporan | Buka ketujuh laporan RPT-01 sampai RPT-07 dengan filter periode, lalu export | Angka sesuai daftar terkait, tanpa rekap manual (BRD §19 butir 5) |
| M20 | Export | Export lebih dari 10.000 baris | Diminta mempersempit filter |
| M21 | Riwayat | Ubah data talent/kerja sama, buka tab Riwayat | Perubahan tercatat (pelaku, waktu, nilai lama dan baru). Data terenkripsi tidak tampil nilainya |
| M22 | Pengaturan | Superadmin mengubah ambang batas di Pengaturan → Sistem | Penanda dan pengingat memakai nilai baru |
| M23 | Tampilan | Ganti tema Terang/Gelap/Ikuti perangkat dari menu akun | Semua halaman terbaca di kedua tema |
| M24 | Aksesibilitas | Navigasi dengan Tab, Enter, dan Escape saja | Fokus terlihat. Dialog bisa ditutup dengan Escape |

## 4. Pemeriksaan non-fungsional

| No | Hal | Cara cek | Hasil diharapkan |
|---|---|---|---|
| N1 | HTTPS | Buka `http://<domain-qa>/login` | Dialihkan ke `https://` (301) |
| N2 | Kesiapan server | Developer menjalankan `php artisan app:cek-konfigurasi` | Tidak ada GAGAL |
| N3 | Kecepatan | Buka halaman daftar dan detail | Terasa di bawah 1 detik. Portal di 4G di bawah 3 detik |
| N4 | Pesan error | Buka URL yang tidak ada | Halaman 404 berbahasa Indonesia, tanpa detail teknis |

## 5. Di luar cakupan V1.0 (bukan defect)

| Hal | Keterangan |
|---|---|
| Dashboard Management lengkap (BR-DASH-04) | Ditunda ke V2 atas keputusan bisnis (15 Des 2026). Management melihat ringkasan talent dan laporan |
| Login dengan Google (FR-AUTH-08) | Prioritas Could, di luar V1.0 |
| Insight konten (views, likes, engagement) | V2 |
| Invoice otomatis | V2, masih didiskusikan |
| Pelacakan resi otomatis lewat API ekspedisi | V1.1. Di V1 klik resi membuka halaman lacak resmi ekspedisi |
| Pratinjau video TikTok untuk link profil | Hanya link video (`/video/…`) yang punya pratinjau |
| Notifikasi lewat email/WhatsApp | V1 hanya notifikasi di aplikasi, kecuali email undangan dan reset password |
