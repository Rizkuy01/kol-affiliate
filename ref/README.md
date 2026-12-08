# Dokumentasi KOL & Affiliate Management System

## Urutan acuan

1. [BRD v0.2](./brd_kol_affiliate_system_v0.2.md) adalah sumber utama keputusan
   dan ruang lingkup bisnis.
2. [SRS v0.2](./srs_kol_affiliate_system_v0.2.md) merinci kebutuhan sistem dan
   harus mengikuti keputusan bisnis di BRD.
3. [Design system](./kol_affiliate_v1.0_design_system.md) mengatur visual,
   terminologi UI, dan pola komponen.
4. Mockup HTML bersifat statis dan ilustratif; mockup tidak mengubah kebutuhan
   BRD atau SRS dan belum terhubung ke aplikasi.
5. [Dokumen konsep v0.1](./kol_affiliate_system_concept_v0.1.md) adalah
   referensi historis, bukan acuan kebutuhan terbaru.

Jika ditemukan perbedaan, utamakan BRD untuk keputusan bisnis, lalu selaraskan
SRS dan mockup. Perubahan keputusan sebaiknya dicatat di BRD terlebih dahulu.

## Peta mockup

| Area | Desktop | Mobile |
|---|---|---|
| Login | `auth_login_desktop.html` | `auth_login_mobile.html` |
| Data talent | `master_data_talent_desktop.html` | `master_data_talent_mobile.html` |
| Collaboration | `collaboration_list_detail_desktop.html` | `collaboration_detail_mobile.html` |

Mockup login menggambarkan login tanpa registrasi publik: akun internal dikelola
Superadmin dan akun talent diaktifkan melalui undangan. Mockup pembayaran
menggambarkan status termin Paid/Unpaid dan status pengajuan Unpaid, Partially
Paid, Paid, atau Cancelled tanpa approval berjenjang.

## Status ruang lingkup

2FA/TOTP ditunda dan bukan persyaratan V1.0. Keputusan dan pencatatan pembayaran
V1.0 mengikuti BRD v0.2: Finance menandai termin Paid/Unpaid, tanpa alur
approval berjenjang.
