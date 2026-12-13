# Implementation Plan — Pengaturan Hak Akses per Role (V1.0)

Tanggal rencana: 11 Des 2026 · Dikerjakan: 13 Des 2026 (selesai)
Branch: `feature/hak-akses` (dari `feature/laporan`). Commit dan push boleh, **jangan merge**.
Acuan: SRS v0.2 Lampiran A (matriks hak akses), FR-SET, BRL-09, BRL-17, NFR-SEC-11.

## 1. Tujuan

Superadmin bisa mengatur **hak akses tiap role** dari halaman Pengaturan. Halaman berbentuk matriks:
baris = hak akses (dikelompokkan per modul), kolom = role, sel = toggle/kotak centang.
Perubahan langsung berlaku untuk semua pengguna di role itu, termasuk menu sidebar dan tombol aksi.

## 2. Kondisi saat ini (hasil cek kode)

- Hak akses memakai spatie/laravel-permission. Matriks default ada di `database/seeders/RolePermissionSeeder.php` (`MATRIX`), dipasang dengan `syncPermissions`.
- Menu sidebar sudah berbasis permission (`resources/js/components/internal/navigation.ts`, properti `permission`). Route juga memakai middleware `permission:...`. Policy memakai `$user->can(...)`.
  → Mengubah permission role **otomatis** memengaruhi menu, route, dan tombol. Tidak perlu tabel "akses menu" terpisah.
- Masih ada logika yang **terikat nama role**, bukan permission:
  - `Collaboration::isLimitedToPayments()`: Finance hanya melihat kerja sama yang punya pengajuan.
  - `PaymentRequest` / `Notifier::role(Finance)`: N-01 dikirim ke semua user role Finance.
  - `DashboardController`: isi dashboard ditentukan role (Admin / Finance / Superadmin).
  - Portal: `portal.access` dan role Talent.
  Bagian ini **tidak** ikut berubah lewat toggle; dicatat di halaman sebagai keterangan.
- Bahaya: menjalankan ulang `RolePermissionSeeder` (mis. saat deploy) akan **menimpa** pengaturan dari UI.

## 3. Keputusan

K3 dan pemisahan tugas (§4) **sudah dikonfirmasi user (13 Des 2026)**. Yang lain: kolom "Usulan" dipakai jika tidak ada arahan lain.

| # | Topik | Usulan |
|---|---|---|
| K1 | Yang boleh mengatur | Hanya Superadmin (`settings.manage`). Tambah permission baru `roles.manage` khusus Superadmin, terkunci |
| K2 | Role yang bisa diatur | Admin, Finance, Management, Superadmin. Role **Talent tidak ditampilkan** (akses portal tidak berubah) |
| K3 | Tambah/hapus role baru | ✅ **Disetujui: tidak ada role baru.** Hanya mengatur role yang ada (dashboard & notifikasi masih terikat nama role) |
| K4 | Hak akses terkunci (tidak bisa di-toggle) | Lihat §4. Tampil dengan ikon gembok + alasan |
| K5 | Cara simpan | Satu tombol **Simpan** per halaman (bukan auto-save per toggle), dengan ringkasan perubahan dan konfirmasi |
| K6 | Reset | Tombol "Kembalikan ke default" per role, mengacu matriks default di seeder |
| K7 | Granularitas | Per permission yang ada (31 item), dikelompokkan per modul, dengan label & penjelasan bahasa Indonesia. Bukan sekadar "akses menu" |

## 4. Aturan pengaman (guardrail)

Diterapkan di server (bukan hanya disembunyikan di UI):

| Aturan | Alasan |
|---|---|
| `users.manage`, `settings.manage`, `roles.manage` selalu milik Superadmin dan tidak bisa dicabut | Mencegah tidak ada lagi yang bisa mengatur sistem |
| `payments.mark_paid` tidak boleh diberikan ke Superadmin | BRL-17 / NFR-SEC-11 |
| `talents.view_sensitive`, `payments.view_bank` tidak boleh diberikan ke Superadmin | BRL-17 |
| `portal.access` hanya Talent, tidak tampil di matriks internal | Pemisahan portal |
| `payments.mark_paid` dan `payments.create` tidak boleh dimiliki role yang sama | Pemisahan tugas BRL-09 (pengaju ≠ pembayar). ✅ Disetujui user |
| Ketergantungan: aksi `*.manage` / `*.create` otomatis butuh `*.view` yang sama | Mencegah tombol tampil tapi halaman 403. Centang `manage` otomatis mencentang `view`; mencabut `view` otomatis mencabut `manage` |

## 5. Database & data

- Tidak ada tabel baru untuk matriks: tetap memakai tabel spatie (`role_has_permissions`).
- Tambah tabel/kolom label? **Tidak**: label & deskripsi permission disimpan di kode (`app/Domain/User/Permissions.php`, lihat §6), agar sinkron dengan seeder.
- Migration data kecil: membuat permission `roles.manage` dan memberikannya ke Superadmin.
- **Seeder**: ubah `RolePermissionSeeder` agar
  - membuat permission yang belum ada (`firstOrCreate`),
  - **hanya** mengisi matriks default bila role belum punya permission apa pun (instalasi baru),
  - tidak `syncPermissions` di lingkungan yang sudah berjalan.
  Default tetap dipakai oleh tombol Reset (K6) dan oleh test.

## 6. Backend

1. `app/Domain/User/Permissions.php` (baru): satu sumber untuk
   - daftar permission + grup modul + label + deskripsi,
   - `DEFAULT_MATRIX` (dipindah dari seeder; seeder memakainya),
   - daftar terkunci & aturan terlarang (§4), ketergantungan view/manage.
2. `app/Domain/User/Actions/UpdateRolePermissions.php` (baru):
   - input: `role => [permission, ...]` untuk role yang diubah,
   - terapkan ketergantungan, validasi guardrail (tolak dengan pesan jelas),
   - `syncPermissions` dalam transaksi, lalu `forgetCachedPermissions()`,
   - catat ke log aktivitas: role, permission ditambah, permission dicabut, oleh siapa (`ActivityRecorder`, log `hak_akses`).
3. `ResetRolePermissions` (atau metode di action yang sama) untuk K6.
4. Controller `Internal/Pengaturan/RolePermissionController`: `index` (matriks), `update`, `reset`.
5. Route di `routes/internal.php`, grup `pengaturan`, middleware `permission:roles.manage`:
   - `GET pengaturan/hak-akses` → `internal.pengaturan.hak-akses.index`
   - `PUT pengaturan/hak-akses` → `.update` (throttle)
   - `POST pengaturan/hak-akses/{role}/reset` → `.reset`
6. Enforce `export.data` di semua route export (temuan sebelumnya): tambah middleware `permission:export.data`, agar toggle Export benar-benar berlaku.
7. Pengguna yang sedang login: permission dibaca ulang tiap request (cache spatie di-reset), jadi menu berubah di klik berikutnya. Tidak perlu logout paksa.

## 7. Frontend

- Halaman `resources/js/pages/internal/pengaturan/hak-akses.tsx`.
- Menu sidebar: Pengaturan → **Hak akses** (permission `roles.manage`), di `navigation.ts`.
- Tampilan:
  - Tabel matriks, header kolom = role (sticky), baris dikelompokkan per modul (Talent, Campaign, Kerja sama, Produk, Pengiriman, Konten, Keuangan, Laporan, Data & sistem, Pengaturan).
  - Tiap baris: label + deskripsi singkat; sel berisi checkbox (`components/ui/checkbox`).
  - Sel terkunci: checkbox nonaktif + ikon gembok + tooltip alasan.
  - Sel yang berubah diberi penanda (mis. latar kuning muda) sampai disimpan.
  - Bar bawah sticky: "N perubahan belum disimpan" · Batal · Simpan.
  - Simpan → dialog konfirmasi berisi ringkasan ("Finance: + Export data, − Laporan operasional").
  - Per kolom: menu "Kembalikan ke default".
  - Keterangan di atas: bagian yang masih ditentukan role (dashboard, notifikasi Finance, batasan data Finance, portal).
- Responsif: di layar sempit tabel bisa digulir horizontal, kolom nama hak akses tetap (sticky kiri).

## 8. Test (Pest)

- Hanya Superadmin yang bisa membuka/menyimpan; role lain 403.
- Simpan mengubah `role_has_permissions` dan langsung berlaku (`$user->can()` setelah simpan).
- Menu/route ikut: contoh cabut `shipments.view` dari Management → `/app/pengiriman` 403 dan menu hilang dari props.
- Guardrail: tidak bisa mencabut `users.manage` dari Superadmin; tidak bisa memberi `payments.mark_paid` / `payments.view_bank` / `talents.view_sensitive` ke Superadmin; pemisahan `create` vs `mark_paid`.
- Ketergantungan view/manage diterapkan otomatis.
- Reset mengembalikan matriks default role itu.
- Perubahan tercatat di log aktivitas.
- Seeder tidak menimpa pengaturan yang sudah diubah.
- `export.data` dicabut → route export 403 dan tombol Export tidak tampil.

## 9. Urutan kerja

1. `Permissions.php` + pindahkan matriks dari seeder; seeder versi aman; migration `roles.manage`.
2. Action update/reset + guardrail + log + test backend.
3. Middleware `export.data` di route export (+ sembunyikan tombol Export bila tidak punya izin).
4. Controller, route, navigation.
5. Halaman matriks + dialog konfirmasi.
6. Screenshot cek tampilan (desktop & layar sempit), full test, tsc/eslint/prettier/pint, build.
7. Perbarui `docs/panduan-sistem.md` §3 dan §18.
8. Commit, push `feature/hak-akses`, jangan merge.
