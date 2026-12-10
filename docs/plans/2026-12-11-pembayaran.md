# Implementation Plan — Modul Pembayaran (V1.0)

Tanggal rencana: 10 Des 2026 · Dikerjakan: 11 Des 2026
Branch: `feature/payment` (dari `feature/content`). Commit dan push boleh, **jangan merge**.
Acuan: SRS v0.2 §4.9, §4.10, §5.9, Lampiran A · BRD BR-FIN-01..12, BRL-07..12, BRL-17.

## 1. Keputusan yang sudah disetujui

| Topik | Keputusan |
|---|---|
| Draft | Tidak ada. Pengajuan yang disimpan langsung berstatus `unpaid` (FR-PAY-04) |
| Status pengajuan | Dihitung dari termin: `unpaid` → `partially_paid` → `paid`, atau `cancelled`. Label: Belum dibayar, Dibayar sebagian, Lunas, Dibatalkan |
| Status kerja sama yang boleh diajukan | Hanya **Disepakati** dan **Berjalan** |
| Ubah/batal oleh Admin | Selama belum ada termin `paid` (BRL-10). Batal wajib alasan (BRL-12) |
| Tandai Dibayar | Hanya Finance (`payments.mark_paid`). Termin dibayar penuh. Wajib tanggal bayar + no. referensi; bukti transfer opsional |
| Koreksi Dibayar | Hanya Finance, wajib alasan. Termin kembali `unpaid` |
| Total | `total_amount` = jumlah nominal termin (dihitung server, bukan input) |
| Rekening | Snapshot dari data talent saat dibuat; bisa diubah per pengajuan. Nomor & nama pemilik **terenkripsi**, tidak pernah masuk log ("Data rekening diubah") |
| Superadmin | Boleh membuat pengajuan, **tidak** boleh melihat rekening. Rekening tetap disalin otomatis dari talent, ditampilkan tersamar (`•••• 1234`), dan tidak bisa diubah Superadmin |
| Lihat rekening | Hanya Admin & Finance (`payments.view_bank`) |
| Dokumen wajib | Mengikuti `payment_types.required_document_categories` (master). Saat ini kosong → belum ada yang diwajibkan |
| Pajak (PPh) | Tidak ada di V1.0 (OI-15) |
| Admin lihat pengajuan | Semua pengajuan (OI-09) |
| Komisi affiliate | Dicatat lewat pengajuan manual jenis "Komisi affiliate" (OI-14) |
| Notifikasi | Belum. Siapkan titik panggil (komentar `// N-01` dst.) untuk modul Notifikasi |

## 2. Database

Migration `2026_12_12_100000_create_payment_tables.php`:

**payment_requests**
- `id`, `ulid` (unique), `reference_no` (unique, `PAY-2026-00001` via `ReferenceNumber::next('PAY', 5)`)
- `collaboration_id` FK, `payment_type_id` FK
- `total_amount` numeric(15,2), `reason` text, `recipient_name`
- `bank_name` varchar, `bank_account_number` text (enc), `bank_account_holder` text (enc)
- `status` varchar index, `cancelled_reason` text null, `cancelled_at` null, `cancelled_by` FK null
- `created_by` FK, timestamps, softDeletes (BRL-14)

**payment_terms**
- `id`, `ulid`, `payment_request_id` FK cascade, `sequence` smallint, `name`, `amount` numeric(15,2)
- `due_date` date null, `status` (`unpaid`|`paid`) index
- `paid_at` date null, `payment_reference` null, `marked_paid_by` FK null, `marked_paid_at` timestamp null
- timestamps · unique (`payment_request_id`, `sequence`)

**payment_request_notes**
- `id`, `payment_request_id` FK, `author_id` FK, `body` text, timestamps

Lampiran memakai tabel `attachments` yang sudah ada (polimorfik):
- PaymentRequest: kategori `invoice`, `contract`, `content_proof`, `other`
- PaymentTerm: kategori `transfer_proof`

## 3. Domain (`app/Domain/Payment/`)

**Enums**
- `PaymentRequestStatus`: `label()`, `badge()` (unpaid=warning, partially_paid=primary, paid=success, cancelled=neutral), `isFinal()`
- `PaymentTermStatus`: Unpaid, Paid

**Models** (`HasPublicUlid`, `LogsBusinessActivity`)
- `PaymentRequest`
  - casts: `total_amount` decimal, `bank_account_number`/`bank_account_holder` encrypted, `status` enum
  - `$hidden` untuk dua kolom terenkripsi
  - `sensitiveActivityAttributes()`: grup "Data rekening"
  - relasi: `collaboration`, `paymentType`, `terms` (urut `sequence`), `notes`, `attachments`, `creator`
  - helper: `hasPaidTerm()`, `isEditable()`, `maskedAccountNumber()`
  - scope `visibleTo`
  - activity labels
- `PaymentTerm`
  - relasi: `request`, `attachments` (bukti transfer), `markedPaidBy`
  - helper: `isOverdue()` (`due_date` < hari ini WIB dan unpaid)
- `PaymentRequestNote`

**Relasi baru**
- `Collaboration::paymentRequests()`
- `Talent::paymentRequests()` (hasManyThrough)

**Actions**
- `SavePaymentRequest`
  - `create(Collaboration, array, User)`: validasi status kerja sama; snapshot rekening dari talent bila user tanpa `view_bank` atau field kosong; buat termin; hitung total; `status = unpaid`; nomor referensi; simpan lampiran; log
  - `update(PaymentRequest, array, User)`: tolak bila `hasPaidTerm()` atau cancelled; sinkron termin (tambah/ubah/hapus); hitung ulang total; Superadmin tidak bisa mengubah rekening
- `CancelPaymentRequest`: alasan wajib; tolak bila ada termin paid
- `MarkTermPaid`: tanggal bayar ≤ hari ini, referensi wajib, bukti opsional (`StoreAttachment`, kategori `transfer_proof`), lalu `RecalculateStatus`. Titik N-02
- `RevertTermPaid`: alasan wajib → kosongkan `paid_at`/`payment_reference`/`marked_paid_*`, lalu `RecalculateStatus`, log dengan alasan
- `RecalculatePaymentRequestStatus`: aturan FR-PAY-09; mencatat perubahan status di log
- `AddPaymentNote`: Finance (`payments.add_note`). Titik N-03

Semua action dalam `DB::transaction` + `lockForUpdate` pada pengajuan (mencegah dua Finance menandai bersamaan).

**Policy** `PaymentRequestPolicy` (daftarkan di `AppServiceProvider`)
- `viewAny` / `view`: `payments.view`
- `create(User, Collaboration)`: `payments.create` dan kerja sama Disepakati/Berjalan
- `update` / `cancel`: `payments.create` dan `isEditable()`
- `viewBank`: `payments.view_bank`
- `markPaid` / `revertPaid`: `payments.mark_paid` dan pengajuan tidak cancelled
- `addNote`: `payments.add_note`
- `viewActivity`

**Support**
- `PaymentPresenter`: `summary()`, `detail()` (rekening penuh hanya bila `viewBank`, selain itu tersamar), `statusOptions()`, `formOptions()` (jenis pembayaran aktif + dokumen wajibnya)

## 4. Integrasi ke modul yang ada

1. `Collaboration::scopeVisibleTo`
   - Finance hanya melihat kerja sama yang punya pengajuan: ganti `whereRaw('1 = 0')` dengan `whereHas('paymentRequests')`
   - Cek juga `CollaborationPolicy::view` untuk Finance
2. `CompletionBlockers`
   - Tambah blocker "Pengajuan PAY-… masih Belum dibayar/Dibayar sebagian" (BRL-07)
   - Hapus komentar placeholder
3. `CampaignController::show`
   - `payment_submitted` = total pengajuan non-cancelled
   - `payment_paid` = jumlah termin paid
   - Keduanya tanpa kerja sama yang dibatalkan
4. `CollaborationController::show`
   - props `paymentRequests`, `paymentForm` (jenis pembayaran, rekening default talent sesuai izin), `can.createPayment`
5. Routes (`routes/internal.php`)
   - Hapus 3 route `comingSoon` keuangan dan entri di `ComingSoonController`
   - Perbarui `ComingSoonTest` bila memakai `/app/keuangan/pengajuan` (ganti ke route laporan)
   - Route baru:
     - `POST collaboration/{collaboration}/pembayaran` → store
     - `keuangan.pengajuan.index`, `keuangan.pengajuan.show`, `update`, `batal`, `catatan.store`, `dokumen.store`/`destroy`
     - `keuangan.termin` (daftar termin belum dibayar)
     - `keuangan.riwayat` (termin dibayar)
     - `keuangan.termin.bayar`, `keuangan.termin.koreksi`
6. Navigation: menu Keuangan sudah ada (cek izin `payments.view`)
7. `ContentDemoSeeder`-style `PaymentDemoSeeder` (sambungkan ke `DatabaseSeeder`)
   - 1 unpaid (2 termin)
   - 1 partially_paid
   - 1 paid
   - 1 cancelled
   - Pakai kerja sama demo yang Disepakati/Berjalan

## 5. Controller (`app/Http/Controllers/Internal/Payment/`)

**`PaymentRequestController`**
- `index`
  - filter: `cari` (no. ref, talent, penerima), `status`, `jenis`, `dari`/`sampai` (tanggal dibuat), `jatuh_tempo` (`lewat` | `7hari`)
  - `PerPage`
  - urutan: belum final dulu, lalu terbaru
- `store` (dari tab kerja sama) · `show` · `update` · `cancel` · `storeNote` · `storeDocument` / `destroyDocument`

**`PaymentTermController`**
- `unpaid`: daftar termin unpaid dari pengajuan non-cancelled, urut `due_date` (null terakhir), penanda Lewat jatuh tempo
- `history`: termin paid, urut `paid_at` desc, filter periode
- `markPaid` · `revertPaid`

**Validasi** (FormRequest `PaymentRequestRequest`)
- `payment_type_id` aktif
- `reason` wajib
- `recipient_name` wajib
- rekening wajib (kecuali Superadmin → diambil dari talent; tolak bila talent belum punya rekening, dengan pesan jelas)
- `terms` 1..12, tiap termin: `name`, `amount` > 0 (maks 15,2), `due_date` opsional
- `documents.*` file (pdf/jpg/png, ≤ 10 MB mengikuti `StoreAttachment`)
- dokumen wajib per jenis: cek kategori yang diunggah + yang sudah ada

## 6. Frontend

**Types** `resources/js/types/payment.ts`

**Komponen** `components/internal/payment/`
- `payment-status-badge.tsx`
- `payment-form-dialog.tsx`
  - jenis, alasan, penerima, rekening, termin dinamis (tambah/hapus/urut)
  - total otomatis
  - shortcut "Bagi 50/50"
  - unggah dokumen + daftar dokumen wajib
- `payments-tab.tsx` (tab Pembayaran kerja sama)
  - daftar + tombol Buat pengajuan
  - pesan bila status kerja sama tidak mengizinkan
- `mark-paid-dialog.tsx` (tanggal, referensi, bukti)
- `revert-paid-dialog.tsx` (alasan)
- `cancel-request-dialog.tsx` (alasan)
- `terms-table.tsx`

**Pages** `pages/internal/keuangan/`
- `pengajuan/index.tsx`: daftar + filter, kartu ringkas (total belum dibayar, dibayar sebagian, outstanding)
- `pengajuan/show.tsx`
  - header (no. ref, status, total, talent, kerja sama)
  - termin dengan aksi Finance
  - kartu Rekening (penuh/tersamar), Dokumen pendukung
  - KTP/NPWP talent (Finance/Admin, dari data sensitif talent)
  - Konten tayang kerja sama (pakai `ContentPreviewCard` ringkas / daftar link)
  - Catatan Finance, Riwayat
- `termin.tsx`: tabel termin belum dibayar + tombol Tandai dibayar langsung
- `riwayat.tsx`: termin dibayar + bukti transfer

**Halaman lain**
- `collaboration/show.tsx`: isi tab Pembayaran (`?tab=pembayaran`), ProcessTile ringkasan pembayaran
- Format angka pakai `formatRupiah`. Pakai `ClickableRow`, `SectionCard`, `StatCard`, `Badge` yang sudah ada

## 7. Tests (`tests/Feature/Internal/PaymentTest.php`)

**Membuat pengajuan**
- Admin membuat pengajuan: status unpaid, total = jumlah termin, nomor PAY-…, rekening terenkripsi di DB
- Tolak bila kerja sama Draft/Ditunda/Selesai/Dibatalkan
- Superadmin membuat: rekening dari talent, tidak bisa override; respons tidak memuat rekening penuh
- Validasi: termin kosong, nominal ≤ 0, dokumen wajib per jenis

**Mengubah dan membatalkan**
- Admin ubah termin sebelum ada paid; ditolak setelah ada paid
- Batal wajib alasan; ditolak bila ada termin paid

**Termin (Finance)**
- Finance tandai paid: status partially_paid lalu paid
- Hanya Finance; Admin/Superadmin 403
- Koreksi paid wajib alasan: status kembali unpaid/partially_paid

**Catatan**
- Hanya Finance yang bisa menambah catatan

**Visibilitas dan privasi**
- Rekening hanya terlihat Admin/Finance; Management/Superadmin tersamar
- Activity log tidak memuat nomor rekening
- Finance hanya melihat kerja sama yang punya pengajuan

**Integrasi**
- Penutupan kerja sama terblokir pengajuan belum lunas
- Ringkasan campaign: diajukan/dibayar
- Daftar termin belum dibayar: urutan jatuh tempo, penanda lewat; filter daftar pengajuan
- Update `RolePermissionTest` / `ComingSoonTest` bila terdampak

## 8. Urutan kerja & verifikasi

1. Migration + enums + models + factories → `php artisan migrate`
2. Actions + policy + tests domain (Pest) → hijau
3. Controller + routes + FormRequest → tests HTTP
4. Integrasi (visibleTo, blockers, campaign, collaboration show)
5. Frontend tab kerja sama → halaman Keuangan → detail
6. Seeder demo → `php artisan db:seed --class=PaymentDemoSeeder`
7. `npx tsc --noEmit`, `eslint`, `prettier`, `pint`, `php artisan test`, `npm run build`
8. Screenshot puppeteer (scratchpad `shot/`)
   - login Admin: buat pengajuan
   - login Finance (`finance@kol.test`): tandai dibayar, koreksi, catatan
   - mobile
9. Update roadmap di `dashboard.tsx` (Pengiriman, Konten, Pembayaran = selesai)
10. Commit per tahap (pesan Bahasa Indonesia, via `git commit -F`), push `feature/payment`, laporkan ke user

## 9. Di luar cakupan hari ini

- Notifikasi N-01/N-02/N-03 (modul Notifikasi)
- Pembayaran di portal talent (FR-PTL-08)
- Dashboard Finance (FR-DSH-02)
- Laporan RPT-05
- Export
