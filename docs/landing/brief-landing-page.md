# Brief landing page: Mavren

Dokumen kerja untuk membangun situs promosi produk ini sebagai project dan repo terpisah dari aplikasi. Isinya: posisi produk di pasar, struktur halaman, sistem desain (warna, tipografi, tata letak), aturan anti-slop, aset screenshot, dan standar teknis.

Tanggal: 16 Des 2026, diperbarui 16 Des 2026 (arah putih dominan, gradasi mengambang, animasi GSAP). Sumber data pasar dan kompetitor dicantumkan di setiap baris. Angka dari pihak ketiga dicek ulang sebelum dipakai di copy publik.

> **Nama produk: Mavren** (diputuskan 16 Des 2026, lihat §3.1).
>
> **Belum diputuskan (rancangan bisnis, sengaja ditunda):** model langganan dan harga, multi-tenant, dan bentuk akun demo. Bagian yang bergantung pada keputusan ini ditandai **[MENUNGGU BISNIS]**. Halaman tetap bisa dibangun lebih dulu dengan placeholder yang jelas, misalnya `[HARGA]`. Jangan diisi angka karangan (anti-slop R-17, R-38).

---

## Daftar isi

1. [Ringkasan untuk yang terburu-buru](#1-ringkasan-untuk-yang-terburu-buru)
2. [Pasar dan kompetitor](#2-pasar-dan-kompetitor)
3. [Posisi dan pesan](#3-posisi-dan-pesan)
4. [Referensi situs](#4-referensi-situs)
5. [Arah desain dan dial](#5-arah-desain-dan-dial)
6. [Warna](#6-warna)
7. [Tipografi](#7-tipografi)
8. [Tata letak, ritme, dan gerak](#8-tata-letak-ritme-dan-gerak)
9. [Komponen](#9-komponen)
10. [Struktur halaman dan copy](#10-struktur-halaman-dan-copy)
11. [Aset screenshot produk](#11-aset-screenshot-produk)
12. [Aturan anti-slop untuk situs ini](#12-aturan-anti-slop-untuk-situs-ini)
13. [Teknis: stack, performa, SEO, aksesibilitas, privasi](#13-teknis)
14. [Checklist sebelum rilis](#14-checklist-sebelum-rilis)

---

## 1. Ringkasan untuk yang terburu-buru

- **Kompetitor yang sebenarnya:** Google Sheets dan WhatsApp, bukan platform luar negeri. Tim KOL di Indonesia masih mencatat talent, paket barter, resi, dan pembayaran di spreadsheet dan chat.
- **Yang dijual:** satu tempat kerja untuk seluruh siklus kerja sama, dari talent sampai pembayaran lunas. Termasuk barter produk dengan resi ekspedisi lokal, termin DP/pelunasan yang ditandai Finance, dan portal talent di ponsel. Berbahasa Indonesia dan sadar UU PDP.
- **Celah di pasar:** platform global berharga USD, menyembunyikan harga di balik demo, mengunci fitur pembayaran talent di paket atas atau memotong persentase, dan tidak ada yang menyebut UU PDP atau bahasa Indonesia. Pemain lokal kebanyakan agensi, marketplace kreator, atau alat untuk KOL, bukan alat kerja internal brand.
- **Arah desain:** bersih dengan **putih dominan**; teal hanya sebagai penambah (tombol, tautan, satu sorotan per layar). Kedalaman datang dari **gradasi mengambang** teal muda di belakang screenshot, maksimal dua tempat. Gerak memakai **GSAP**: masuk hero, reveal saat scroll, garis alur kerja yang tergambar mengikuti scroll, dan umpan balik tombol, semuanya punya tujuan dan berhenti saat pengguna meminta gerak dikurangi. Red Hat Text untuk judul, Instrument Sans untuk teks, Red Hat Mono untuk kode referensi. Tidak ada gradasi ungu, hero dengan tiga kartu, statistik karangan, atau ikon sparkle.
- **Bukti utama:** screenshot aplikasi sungguhan (sudah tersedia 13 buah di `docs/landing/screenshots/`) dan akun demo.
- **Stack yang disarankan:** Astro (statis) + Tailwind CSS v4 + GSAP di Cloudflare Pages (punya titik di Jakarta); R2 untuk media besar, Neon untuk menyimpan permintaan demo; analytics tanpa cookie, formulir dengan Turnstile.

---

## 2. Pasar dan kompetitor

### 2.1 Kondisi pasar Indonesia

| Fakta | Sumber |
|---|---|
| Belanja iklan influencer di Indonesia sekitar US$225 juta (2024); Asia Tenggara sekitar US$790 juta (2025). *Angka Indonesia dari cuplikan Statista, halaman aslinya tertutup; cek ulang sebelum dikutip.* | https://statista.com/outlook/amo/advertising/influencer-advertising/indonesia |
| Ekonomi digital Indonesia mendekati GMV US$99 sampai 100 miliar pada 2025; e-commerce sekitar US$71 miliar (+14%) | https://blog.google/intl/id-id/company-news/outreach-initiatives/e-conomy-sea-2025-ekonomi-digital-indonesia-mendekati-gmv-us100-miliar/ |
| Video commerce Indonesia: transaksi +90% menjadi 2,6 miliar, penjual +75% menjadi sekitar 800 ribu; fesyen dan kecantikan sekitar 50% GMV | https://blog.google/intl/id-id/company-news/outreach-initiatives/e-conomy-sea-2025-indonesia-memiliki-pertumbuhan-video-commerce-terbesar-di-asia-tenggara/ |
| Tokopedia dan TikTok Shop (Jan sampai Nov 2026): nilai transaksi afiliasi +66%, transaksi harian +54% | https://www.fortuneidn.com/business/transaksi-tokopedia-dan-tiktok-shop-melonjak-54-persen-kreator-afiliasi-jadi-penopang-00-ccw2k-mcnwdf |
| 76% konsumen Indonesia pernah membeli lewat konten kreator; komisi afiliasi umumnya 4% sampai 13% | https://www.marketing-interactive.com/study-76-of-indonesians-shop-through-creators-despite-declining-trust |
| Lebih dari 1 juta kreator di Indonesia, sekitar 60% penuh waktu | https://thejakartapost.com/business/2026/06/27/businesses-tap-tiktoks-creator-economy-to-boost-sales |
| 143 juta identitas media sosial di Indonesia; jangkauan iklan TikTok sekitar 108 juta (Jan 2025) | https://datareportal.com/reports/digital-2025-indonesia |
| 44% marketer mengelola influencer di Google Sheets (survei HypeAuditor; tahun belum terverifikasi) | https://www.bandt.com.au/new-data-shows-44-of-marketers-use-spreadsheets-to-manage-influencer-partnerships/ |
| UU PDP 27/2022 berlaku penuh sejak 17 Okt 2024; denda administratif hingga 2% pendapatan tahunan | https://www.hukumonline.com/berita/a/uu-pdp-berlaku--appdi-bakal-perkuat-praktisi-pelindungan-data-pribadi-lt6719e9bd2c1ca |

**Artinya untuk landing page:** jumlah kreator dan transaksi afiliasi naik cepat, sehingga jumlah talent, paket barter, dan pembayaran yang harus diurus tim KOL ikut naik. Spreadsheet tidak ikut naik dengan rapi. Ini cerita yang jujur untuk hero dan bagian masalah. Angka di atas hanya boleh dipakai dengan sumber tertulis di halaman (anti-slop R-17).

### 2.2 Kompetitor dan alat sejenis

| Alat | Tagline (dari situsnya) | Target | Harga | Trial/demo | Pola landing page | Sumber |
|---|---|---|---|---|---|---|
| GRIN | "Simple plans. Lower fees as you grow." | E-commerce/DTC | US$200 sampai 1.500/bulan (tahunan), plus potongan 10%/7%/5% dari deposit pembayaran; kuota hadiah 100/300/1.000 per bulan | Trial 14 hari tanpa kartu | Tabel paket dengan biaya dan kuota, label "Recommended" | https://grin.co/pricing/ |
| Modash | "Run creator campaigns from Modash or your AI, with human support on every plan." | SMB sampai menengah | US$199 sampai 499/bulan (tahunan); pembayaran talent mulai paket Performance; enterprise mulai US$14.700/tahun | Trial 14 hari tanpa kartu, kuota terbatas, plus demo | Toggle bulanan/tahunan dengan hemat 17 sampai 33% | https://modash.io/pricing |
| Aspire | "Powering commerce through creators" | E-commerce (Shopify) | Tidak ditampilkan | Hanya "Book a Demo" | Banyak screenshot UI asli, studi kasus dengan angka | https://www.aspire.io/ |
| Upfluence | "Custom Pricing: Pay Only For What You Need" | Brand dan agensi | Tidak ditampilkan; kontrak minimal 12 bulan | Trial setelah panggilan sales | Paket dinamai menurut pekerjaan, bukan Basic/Pro | https://www.upfluence.com/pricing |
| CreatorIQ | "Your creators are everywhere. Your intelligence shouldn't be." | Enterprise global | Penawaran khusus | Request a demo | Logo pelanggan besar, lencana analis | https://www.creatoriq.com/ |
| Traackr | "The AI creator marketing platform powering the top-performing brands." | Enterprise; kecantikan, fesyen, F&B | Penawaran khusus | Book a demo | Studi kasus berbasis persentase | https://www.traackr.com/ |
| Kolsquare | "The smarter way to run influencer marketing" | Brand dan agensi Eropa | Paket tanpa harga; pembayaran talent hanya paket Enterprise | Book a demo | Rating G2, lencana B Corp | https://www.kolsquare.com/en/pricing |
| AnyTag (AnyMind) | Discovery, kampanye, analitik; terhubung Shopee dan Lazada | Brand besar dan agensi | Tidak publik | Sales | | https://anymindgroup.com/news/press-release/wings-group-indonesia-25 |
| Partipost | "Performance-based Influencer Marketing That Drives Real Business Results" | Startup sampai enterprise di 8 negara Asia | Tidak ditampilkan | "Create Campaign" | Klaim 1,5 juta+ influencer | https://www.partipost.com/ |
| KOL.ID | "Buat Rate Card untuk KOL" | Terutama KOL | Ekstensi Rp299 ribu | "Coba Sekarang" | Alat untuk KOL, bukan untuk tim brand | https://kol.id/ |
| LEMON (C Channel) | "Your Influencer Marketing Partner in Indonesia" | Brand dan agensi | Layanan agensi, bukan SaaS | "Start a conversation" | | https://lemon.co.id/ |
| TikTok One | Kolaborasi brand dan kreator di dalam TikTok | Pengiklan TikTok | Tidak jelas | | Hanya TikTok | https://ads.tiktok.com/business/id/creatormarketplace |

### 2.3 Celah yang bisa dimiliki produk ini

| Celah | Bukti dari kompetitor | Fitur kita yang menjawab |
|---|---|---|
| Harga jelas dalam rupiah, daftar mandiri | Semua alat global berharga USD; sebagian besar enterprise menyembunyikan harga; Upfluence kontrak 12 bulan | **[MENUNGGU BISNIS]** paket IDR yang ditampilkan terbuka |
| Pembayaran talent tanpa potongan persentase dan dengan termin | GRIN memotong 5 sampai 10%; Modash dan Kolsquare mengunci pembayaran di paket atas; tidak ada yang menyebut DP/pelunasan atau persetujuan Finance | Pengajuan dengan beberapa termin, ditandai lunas oleh Finance, pemisahan tugas Admin dan Finance |
| Barter produk dengan resi ekspedisi lokal | GRIN hanya menghitung kuota hadiah; di Indonesia pencatatan sampel dan resi masih manual | Alokasi produk, pengiriman dengan JNE, J&T, SiCepat, dan lainnya, konfirmasi terima dari talent, penanda paket macet |
| Alat kerja internal tim brand | Pemain lokal berupa agensi, jaringan kreator, atau alat untuk KOL | Database talent milik brand sendiri, riwayat setiap perubahan |
| Bahasa Indonesia, WIB, UU PDP | Tidak ada alat global yang berbahasa Indonesia; tidak ada yang menyebut UU PDP | Antarmuka Indonesia, data sensitif terenkripsi, anonimisasi talent, akses per role |
| Talent bekerja dari ponsel | | Portal talent mobile: konfirmasi paket, kirim draft dan link tayang, cek pembayaran |

---

## 3. Posisi dan pesan

**Kalimat posisi (internal, bukan copy):** Untuk tim KOL dan affiliate di brand Indonesia yang masih mengurus kerja sama lewat spreadsheet dan WhatsApp, Mavren adalah satu tempat kerja dari talent sampai pembayaran lunas. Berbeda dengan platform discovery luar negeri, produk ini fokus pada operasional harian: barter dan resi, konten dan revisi, termin pembayaran, dengan bahasa dan aturan Indonesia.

### 3.1 Nama: Mavren

| Hal | Isi |
|---|---|
| Asal | Dari *maven*: orang yang ahli dan paham betul bidangnya. Kesan yang dituju: tim yang menguasai kerja sama KOL dari awal sampai lunas |
| Pengucapan | **MEV-ren** (seperti "maven" dengan akhiran -ren). Ditulis "Mavren", huruf kapital di awal saja, tanpa titik atau simbol |
| Penulisan di kalimat | "Mavren", tanpa artikel ("buka Mavren", "dicatat di Mavren"), bukan "aplikasi Mavren" berulang-ulang |
| Pemeriksaan awal (16 Des 2026) | Tidak ditemukan produk perangkat lunak, marketing, atau merek dagang dengan nama ini. Satu-satunya pemakaian lain: nama restoran kecil di aplikasi "Soren Ridge Mavren". **PDKI belum dicek** (tidak bisa otomatis) |
| Domain | `mavren.com` dan `mavren.app` sudah terdaftar pihak lain; `mavren.id` dan `mavren.co.id` kemungkinan tersedia. Rencana: `mavren.id` (situs) dan `app.mavren.id` (aplikasi), atau `.com` dengan awalan (`getmavren.com`, `mavrenhq.com`) |

**Sebelum situs dirilis:**

1. Cek manual di PDKI (https://pdki-indonesia.dgip.go.id): "Mavren" dan ejaan yang mirip bunyinya ("Maven", "Mavrin", "Mafren") di kelas 9, 35, dan 42.
2. Bila bersih, daftarkan merek Mavren ke DJKI untuk kelas 9 dan 42 (dan 35 bila ada layanan pendampingan).
3. Amankan `mavren.id`/`mavren.co.id` dan handle media sosial (Instagram, TikTok, LinkedIn, X) sebelum diumumkan.
4. Untuk pasar luar negeri nanti: cek WIPO Global Brand Database (https://branddb.wipo.int).

### 3.2 Pembeli dan pengguna

**Pembeli dan pengguna:**

| Peran | Yang dipedulikan | Bagian halaman yang menjawab |
|---|---|---|
| Kepala tim KOL/affiliate (pembeli utama) | Tidak ada kerja sama yang tercecer, laporan tanpa rekap manual | Hero, alur kerja, laporan |
| Admin/PIC kerja sama | Tahu apa yang harus dikerjakan hari ini | Dashboard "Perlu tindakan", pengiriman, konten |
| Finance | Tahu termin mana yang jatuh tempo, bukti bayar rapi | Bagian pembayaran |
| Talent (bukan pembeli, tapi pengaruh) | Paket dan pembayaran jelas tanpa chat berulang | Bagian portal talent |
| Management/pemilik usaha | Data aman, akses terbatas | Bagian keamanan dan UU PDP |

### 3.3 Pesan

**Pesan inti (pilih satu untuk hero, sisanya untuk subjudul bagian):**

1. Dari talent sampai lunas, satu tempat.
2. Kerja sama KOL tanpa spreadsheet.
3. Barter, konten, dan pembayaran talent dalam satu alur.

**Nada bahasa:** Indonesia baku yang luwes, kalimat pendek, kata kerja aktif, istilah yang dipakai tim di lapangan (KOL, barter, resi, DP, pelunasan, PIC). Jangan pakai bahasa Inggris campur bila ada padanan yang umum. Jangan pakai "solusi", "revolusioner", "seamless", "berbasis AI", "ultimate", "canggih" (anti-slop R-16).

---

## 4. Referensi situs

Situs berikut dibaca 16 Des 2026. Ambil **cara berpikirnya**, bukan tampilannya: anti-slop R-30 melarang meniru Linear, Vercel, Stripe, atau Notion.

| Situs | Yang layak dipelajari | Yang tidak ditiru | Sumber |
|---|---|---|---|
| Attio | Hero pendek, dua tombol (mandiri dan sales); panel UI asli di hampir setiap bagian; bagian "platform" dengan tab yang menampilkan layar berbeda per pekerjaan | Statistik pemakaian hanya boleh bila angkanya nyata | https://attio.com |
| Linear | Hero satu kalimat tanpa subjudul; **urutan bagian mengikuti alur kerja** (Intake, Plan, Build, Review); kutipan dengan nama, jabatan, perusahaan | Tombol "Get started" (R-15); estetika gelapnya (R-30) | https://linear.app |
| Plain | Bukti berupa angka hasil yang **disebut nama pelanggannya** (mis. waktu respons turun dari 1 jam ke 3 menit); bagian keamanan menutup halaman | Bar logo di hero (R-05) | https://www.plain.com |
| Cal.com | Halaman harga **tanpa toggle dan tanpa label "popular"**: setiap paket menulis kedua harga dalam teks ("2 per user/month, billed yearly; 6 billed monthly"); tombol berbeda per paket | Klaim "highest-rated" tanpa sumber | https://cal.com/pricing |
| Resend | Posisi produk dalam satu kalimat; kepercayaan dari pelanggan bernama dan sertifikasi yang benar-benar dimiliki | | https://resend.com |
| Aspire | Banyak screenshot UI asli dan studi kasus berangka | Statistik besar di hero (hanya bila nyata) | https://www.aspire.io/ |
| Jurnal (Mekari) | **Konvensi harga lokal:** `Rp399.000`, pilihan "Per tahun", catatan kaki syarat harga, FAQ "belum termasuk PPN", metode pembayaran, dan cara berhenti langganan | Label "Populer", harga dicoret "Diskon 25%", tombol "Pelajari selengkapnya" dan "Ambil promo sekarang" | https://www.jurnal.id/id/harga/ |

**Pola yang sama di situs yang bagus:**

- UI asli di hero atau tepat di bawahnya.
- Hero pendek.
- Dua tombol: satu mandiri, satu untuk demo atau sales.
- Kutipan dengan nama lengkap.
- Keamanan di dekat akhir.
- Ajakan penutup yang mengulang aksi hero.

**Pola yang dihindari:**

- Bar logo tepat di bawah hero.
- Tiga kartu harga sama besar dengan label "Popular".
- Harga dicoret dan promo mendesak.
- Tombol "Get started".

**Catatan pasar:** alat KOL lokal umumnya menyembunyikan harga ("hubungi kami"), mis. Kolr (https://www.kolr.ai/en/pricing). Menampilkan harga rupiah secara terbuka adalah pembeda nyata.

**Tolok ukur konversi:** median konversi landing page SaaS 3,8%; kuartil atas 11,6% ke atas (Unbounce 2024, https://unbounce.com/conversion-benchmark-report/saas-conversion-rate/). Baymard: tampilkan antarmuka asli, bukan ilustrasi, di bagian atas dan sepanjang halaman; sekitar 20% situs SaaS gagal melakukannya (https://baymard.com/blog/saas-website-ux-best-practices).

---

## 5. Arah desain dan dial

**Pembacaan desain:** situs promosi untuk tim marketing dan operasional brand Indonesia, dengan gaya bersih putih dominan yang menonjolkan produk asli, diberi kedalaman lewat gradasi mengambang dan gerak yang menjelaskan alur. Dial: ENERGI 2, RITME 2, GERAK 2.

| Dial | Nilai | Artinya | Alasan |
|---|---|---|---|
| Energi | 2 (seimbang) | Satu momen besar per layar: judul dan screenshot. Sisanya tenang | Lebih hidup dari aplikasi (energi 1) karena harus menarik perhatian, tapi tetap terasa alat kerja yang bisa dipercaya |
| Ritme | 2 (konsisten, sesekali berbeda) | Pola dasar teks dan gambar bergantian, dengan dua atau tiga bagian yang memecah pola (alur kerja, portal di ponsel, harga) | Halaman panjang yang terlalu seragam membosankan, terlalu acak terlihat tidak bisa dipercaya |
| Gerak | 2 (reveal saat scroll, transisi) | GSAP untuk masuk hero, reveal per bagian, garis alur kerja yang mengikuti scroll, parallax halus pada gradasi, dan umpan balik tombol. Rincian dan batasnya di §8.5 | Situs harus terasa hidup dan interaktif (keputusan owner), tapi setiap gerak menjelaskan sesuatu: urutan alur, fokus ke screenshot, atau respons aksi. Pengunjung tetap datang untuk menilai produk |

**Fokus per layar:** setiap layar punya satu titik fokus. Di hero: judul dan screenshot dashboard. Di bagian fitur: screenshot fitur tersebut.

**Motif identitas:** kode referensi dalam huruf mono, misalnya `KS-2026-0081`, `SHP-2026-00067`, `PAY-2026-00028`. Sama seperti di aplikasi, kode ini adalah benda yang paling sering dilihat tim: nomor kerja sama, resi, pengajuan. Pakai sebagai label kecil di atas judul bagian dan di keterangan screenshot, bukan sebagai hiasan di mana-mana.

**Putih dominan, satu aksen:** latar halaman putih `#ffffff` di hampir seluruh halaman. Teal `#00647c` hanya untuk tombol utama, tautan, status aktif, dan satu sorotan per layar, maksimal sekitar 5% permukaan layar. Warna status (hijau, kuning, merah) hanya muncul di dalam screenshot, tidak sebagai dekorasi.

**Referensi gaya:** prinsip dari https://design.zakacoding.dev/start dipakai sebagai inspirasi, bukan disalin: ruang putih didahulukan, warna hanya muncul di tempat terjadinya sesuatu, font di-host sendiri, nada bahasa lugas. **Tidak diambil:** palet enam warna pastel dan motif stiker, deretan chip toolbar di hero, maskot AI, blok tiga kartu "Three ways…", penghitung kursi tersisa, panah di setiap tombol, dan font Funnel Display/Geist.

---

## 6. Warna

Ambil dari aplikasi (`resources/css/app.css`) supaya situs dan aplikasi terasa satu keluarga. Bedanya: aplikasi memakai latar abu sangat muda (`#f4f6f8`) dengan panel putih, sedangkan situs memakai **latar putih** dengan garis tipis sebagai pemisah. Jangan menambah warna baru tanpa alasan tertulis (anti-slop R-29: maksimal 2 sampai 3 warna inti dan 1 aksen).

### 6.1 Token

| Token | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| `--color-primary` | `#00647c` | `#4cbfdc` | Tombol utama, tautan, satu sorotan per layar |
| `--color-on-primary` | `#ffffff` | `#00222b` | Teks di atas tombol utama |
| `--color-primary-soft` | `#e3f5fa` | `#133a45` | Latar label kecil, latar bagian yang perlu dibedakan halus |
| `--color-on-primary-soft` | `#00495b` | `#a8e3f2` | Teks di atas `primary-soft` |
| `--color-surface` | `#ffffff` | `#0f1416` | **Latar halaman** (putih dominan) |
| `--color-surface-container-lowest` | `#ffffff` | `#161c1f` | Panel, tabel harga, bingkai screenshot (dibedakan dengan garis, bukan warna) |
| `--color-surface-container-low` | `#f6f8f9` | `#1a2124` | Pita latar untuk **maksimal dua** bagian yang perlu dibedakan (mis. alur kerja, FAQ) |
| `--color-on-surface` | `#171c1e` | `#e1e6e9` | Judul dan teks utama |
| `--color-on-surface-variant` | `#566369` | `#a4b1b7` | Teks pendukung, keterangan |
| `--color-outline-variant` | `#e3e8ec` | `#283236` | Garis pemisah, tepi panel |
| `--gradient-teal-1` | `#00647c` pada opasitas 0,18 | | Inti gradasi mengambang (lihat §6.5) |
| `--gradient-teal-2` | `#4cbfdc` pada opasitas 0,22 | | Lapisan kedua gradasi |
| `--gradient-mist` | `#e3f5fa` | | Tepi gradasi yang memudar ke putih |

### 6.2 Kontras (sudah dihitung, WCAG AA)

| Pasangan | Terang | Gelap |
|---|---|---|
| Teks utama di latar putih | 17,2 : 1 | 14,8 : 1 |
| Teks pendukung di latar putih | 6,2 : 1 | 7,8 : 1 |
| Teal di latar putih (tautan) | 6,7 : 1 | 8,0 : 1 |
| Teks di atas tombol teal | 6,7 : 1 | 7,8 : 1 |

Teks pendukung **tidak boleh** dibuat lebih pudar (misalnya opasitas 60%). Di aplikasi, versi 70% sudah gagal kontras. Teks **tidak pernah** diletakkan di atas inti gradasi; bila sebagian teks bersinggungan dengan tepi gradasi, ukur ulang kontras di titik terburuk (anti-slop R-25).

### 6.3 Mode gelap

Aplikasi punya mode gelap lengkap. Situs **boleh** mengikuti `prefers-color-scheme`, tapi tidak wajib di versi pertama. Bila ada tombol tema, kedua mode harus jalan penuh, termasuk screenshot versi gelap (anti-slop R-21, R-34). Screenshot gelap sudah tersedia untuk dashboard (`10-dashboard-gelap.png`).

### 6.4 Yang dilarang

- Gradasi biru ke ungu, ungu ke pink, warna neon, atau gradasi di luar keluarga teal.
- Gradasi sebagai latar seluruh halaman, di belakang teks paragraf, atau di lebih dari dua tempat.
- Glow di tombol, kartu, atau teks.
- Latar grid titik atau garis blueprint.
- Warna status sebagai dekorasi (misalnya ikon hijau di setiap poin fitur).

### 6.5 Gradasi mengambang

Keputusan owner: ada objek gradasi mengambang sebagai overlay. Anti-slop R-01 membatasi gradasi dan orb sebagai bawaan, jadi di situs ini gradasi **punya tujuan tertulis dan batas jelas**.

**Tujuan:** memberi kedalaman di halaman yang hampir seluruhnya putih, dan menarik mata ke screenshot produk. Gradasi selalu berada **di belakang screenshot**, bukan sebagai hiasan mandiri.

| Hal | Aturan |
|---|---|
| Tempat | Maksimal dua: di belakang screenshot hero, dan di belakang bagian penutup. Tidak di setiap bagian |
| Bentuk | Dua sampai tiga elips lunak yang saling tumpang (bukan lingkaran sempurna, bukan blob 3D). Ukuran sekitar 40% sampai 60% lebar layar, sebagian keluar dari tepi |
| Warna | Hanya keluarga teal: `--gradient-teal-1`, `--gradient-teal-2`, memudar ke `--gradient-mist` lalu putih. Tidak ada ungu, biru elektrik, atau pink |
| Teknik | `radial-gradient` di elemen dengan `filter: blur(60px)` sampai `blur(80px)`, `pointer-events: none`, `aria-hidden="true"`, `z-index` di bawah konten. Opasitas total maksimal 0,35 |
| Gerak | Hanya mengikuti scroll (parallax halus lewat GSAP ScrollTrigger `scrub`), bergeser maksimal 40px. **Tidak melayang sendiri dalam loop**: gerak tanpa henti yang lebih dari 5 detik wajib punya tombol jeda (R-39), dan gradasi yang bergerak mengikuti scroll tidak perlu tombol itu |
| Kinerja | Satu lapisan per tempat, di-render sebagai CSS (bukan gambar besar). Hindari `backdrop-filter` di atasnya. Di ponsel, ukuran blur dikurangi |
| Mode gerak dikurangi | Gradasi tetap tampil, tapi diam |
| Mode gelap | Bila nanti ada, opasitas diturunkan ke 0,2 dan warna memakai `#2a9bb8` |

---

## 7. Tipografi

### 7.1 Huruf

Ketiganya open source (SIL Open Font License 1.1), variable font, tersedia di Google Fonts dan Fontsource, dan sudah dipakai aplikasi. Instrument Sans: sumbu berat 400 sampai 700 dan lebar 75 sampai 100. Red Hat Text dan Red Hat Mono: berat 300 sampai 700 (https://fontsource.org/fonts/instrument-sans, https://github.com/google/fonts/tree/main/ofl/redhattext).

| Peran | Huruf | Berat | Alasan |
|---|---|---|---|
| Judul (display, H1 sampai H3) | **Red Hat Text** | 600 dan 700 | Bentuknya tegas dan sedikit bulat, sama dengan judul di aplikasi. Alternatif untuk ukuran sangat besar: Red Hat **Display** (potongan display dari keluarga yang sama; cek ketersediaannya di Google Fonts sebelum dipakai) |
| Teks, tombol, navigasi | **Instrument Sans** | 400, 500, 600 | Lebar sedang, sangat terbaca di ukuran kecil, bukan huruf bawaan AI (Inter/Geist) |
| Kode referensi, angka contoh | **Red Hat Mono** | 500 | Motif identitas: nomor kerja sama, resi, pengajuan |

**Pemuatan:** self-host lewat `@fontsource-variable/*` atau file `woff2` subset Latin. Preload hanya dua berkas: Red Hat Text 700 dan Instrument Sans 400. Gunakan `font-display: swap`. Jangan memuat dari Google Fonts CDN, karena menambah koneksi ke pihak ketiga (performa dan UU PDP).

### 7.2 Skala

Situs promosi butuh ukuran judul lebih besar dari aplikasi (36px). Pakai skala cair dengan `clamp()` agar mulus dari ponsel 360px sampai desktop 1440px.

| Token | Ukuran (`clamp`) | Line-height | Letter-spacing | Huruf, berat | Dipakai untuk |
|---|---|---|---|---|---|
| `display` | `clamp(2.5rem, 1.6rem + 3.6vw, 4.25rem)` (40 sampai 68px) | 1.05 | -0.02em | Red Hat Text 700 | H1 hero, satu kali per halaman |
| `headline-lg` | `clamp(2rem, 1.5rem + 2vw, 3rem)` (32 sampai 48px) | 1.1 | -0.015em | Red Hat Text 700 | H2 bagian |
| `headline-md` | `clamp(1.5rem, 1.3rem + 0.8vw, 1.875rem)` (24 sampai 30px) | 1.2 | -0.01em | Red Hat Text 600 | H3, judul kartu harga |
| `headline-sm` | `1.25rem` (20px) | 1.3 | 0 | Red Hat Text 600 | Judul poin fitur |
| `body-lg` | `clamp(1.125rem, 1.05rem + 0.3vw, 1.25rem)` (18 sampai 20px) | 1.55 | 0 | Instrument Sans 400 | Subjudul hero dan bagian |
| `body` | `1rem` (16px) | 1.6 | 0 | Instrument Sans 400 | Paragraf |
| `body-sm` | `0.875rem` (14px) | 1.5 | 0 | Instrument Sans 400 | Keterangan screenshot, catatan kaki |
| `label` | `0.875rem` (14px) | 1.3 | 0 | Instrument Sans 600 | Tombol, navigasi |
| `eyebrow-code` | `0.8125rem` (13px) | 1.3 | 0 | Red Hat Mono 500 | Kode referensi di atas judul bagian |

### 7.3 Aturan

- **Panjang baris:** paragraf maksimal `65ch` (WCAG 1.4.8 membatasi 80 karakter; target 60 sampai 72); subjudul hero maksimal `48ch`; judul hero maksimal sekitar 16 kata dan dibatasi `max-width: 18ch` sampai `20ch` agar patah barisnya enak.
- **Huruf kapital:** kapital di awal saja ("Coba akun demo"), sama dengan aplikasi. Tidak ada label huruf besar semua dengan spasi lebar (anti-slop R-06).
- **Angka:** `font-variant-numeric: tabular-nums` untuk tabel harga dan angka dalam keterangan.
- **Rupiah:** `Rp1.500.000` (tanpa spasi, titik ribuan), atau `Rp1,5 jt` di ruang sempit, sama dengan aplikasi.
- **Tanda baca:** tidak ada em dash (—) di copy (anti-slop R-02). Pakai koma, titik dua, atau tanda kurung.
- **Satu H1 per halaman.** Tingkat judul tidak boleh melompat (H2 lalu H4).

---

## 8. Tata letak, ritme, dan gerak

### 8.1 Grid dan lebar

| Hal | Nilai | Alasan |
|---|---|---|
| Lebar konten maksimal | 1200px | Screenshot desktop tetap terbaca tanpa terlalu kecil |
| Lebar teks maksimal | 65ch | Keterbacaan |
| Grid | 12 kolom, gutter 24px (desktop), 16px (ponsel) | Sama dengan jarak di aplikasi (`gutter-lg`, `gutter-md`) |
| Margin halaman | 16px di ponsel, 24px tablet, 32px desktop | |
| Breakpoint | 360, 640, 768, 1024, 1280px | Portal talent diuji di 360px; situs harus sama |

### 8.2 Jarak vertikal

Kelipatan 8px, sama dengan aplikasi.

| Jarak | Nilai | Dipakai |
|---|---|---|
| Antar bagian | `clamp(4rem, 3rem + 4vw, 7.5rem)` (64 sampai 120px) | Ruang kosong sebagai struktur, bukan garis pemisah |
| Judul bagian ke isi | 32 sampai 48px | |
| Antar paragraf | 16px | |
| Di dalam kartu | 24px (ponsel), 32px (desktop) | |

### 8.3 Ritme halaman

Hindari setiap bagian berbentuk sama, yaitu judul tengah, subjudul, lalu grid kartu identik (anti-slop R-05, R-14). Pola yang disarankan:

| Urutan | Bentuk | Catatan |
|---|---|---|
| Hero | Teks rata kiri + screenshot besar yang terpotong di tepi kanan, dengan gradasi mengambang di belakang screenshot | Bukan teks tengah dengan kartu di bawah; tidak ada bar logo di bawahnya |
| Masalah | Satu kolom teks sempit + daftar singkat | Tanpa kartu |
| Alur kerja | Garis waktu horizontal (desktop) atau vertikal (ponsel), 6 langkah dengan kode referensi | Bagian pemecah ritme |
| Fitur | Bergantian kiri-kanan: teks dan screenshot. Ukuran screenshot berbeda-beda sesuai isi | Tidak semua fitur perlu bagian sendiri |
| Portal talent | Bingkai ponsel besar di tengah, teks di samping | Bagian pemecah ritme |
| Keamanan dan UU PDP | Daftar dua kolom, tanpa ikon gembok di setiap baris | |
| Harga | Satu tabel perbandingan, bukan tiga kartu sama besar | **[MENUNGGU BISNIS]** |
| FAQ | Akordeon satu kolom | Hanya pertanyaan nyata |
| Penutup | Latar putih dengan gradasi mengambang kedua di belakangnya, satu kalimat, dan dua tombol | Tempat kedua (dan terakhir) gradasi |

### 8.4 Radius dan bayangan

| Hal | Nilai | Catatan |
|---|---|---|
| Tombol, input | 10px | Sama dengan aplikasi; bukan pil |
| Kartu, panel | 16px | |
| Bingkai screenshot | 16px, dengan tepi `outline-variant` 1px | |
| Label kecil (badge) | Pil penuh | Satu-satunya elemen berbentuk pil |
| Pemisah | Garis 1px `#e3e8ec` | Di latar putih, panel dan tabel dibedakan dengan garis, bukan warna latar atau bayangan |
| Bayangan | Hanya untuk screenshot di hero (yang "mengambang" di atas gradasi) dan kolom paket yang disarankan di tabel harga: `0 24px 48px -16px rgba(0,73,91,.18)` | Bayangan bernuansa teal menyatu dengan gradasi; menandai elevasi, bukan bawaan setiap kartu (R-12) |

### 8.5 Gerak dan animasi (GSAP)

Keputusan owner: situs lebih interaktif dengan animasi GSAP (scroll, tombol, dan lainnya). Anti-slop R-19 meminta setiap animasi punya tujuan UX tertulis dan melarang pola bawaan "fade-up, melayang, scale, memantul di setiap elemen". Jadi daftar di bawah adalah **satu-satunya** animasi yang ada. Animasi baru ditambahkan ke tabel ini beserta tujuannya.

**Pustaka:** GSAP 3 dengan plugin ScrollTrigger (sejak 2025 seluruh GSAP termasuk plugin gratis untuk penggunaan komersial; cek syarat lisensi terbaru di https://gsap.com/pricing/ sebelum rilis). Dimuat sebagai modul di akhir halaman (`<script type="module">`), tidak di `<head>`.

| Animasi | Pemicu | Detail | Tujuan |
|---|---|---|---|
| Masuk hero | Halaman dimuat | Judul, subjudul, tombol: `opacity` 0 ke 1, `y` 12px ke 0, berurutan dengan jeda 80ms, total di bawah 700ms. Screenshot masuk terakhir dengan `y` 24px | Mengarahkan mata dari pesan ke produk |
| Parallax gradasi | Scroll | Gradasi bergeser maksimal 40px dengan `scrub` | Memberi kedalaman tanpa gerak sendiri |
| Screenshot hero | Scroll keluar dari hero | Sedikit mengecil (`scale` 1 ke 0,97) dengan `scrub` | Transisi halus ke bagian berikutnya |
| Reveal bagian | Bagian masuk 80% layar | **Hanya judul bagian dan screenshot-nya**, sekali jalan: `opacity` dan `y` 16px, 500ms, `ease: "power2.out"`. Paragraf dan daftar tidak dianimasikan | Menandai pergantian bagian tanpa membuat semua elemen bergerak |
| Garis alur kerja | Scroll di bagian alur kerja | Garis penghubung enam langkah tergambar mengikuti scroll (`scaleX` 0 ke 1, atau `scaleY` di ponsel, dengan `scrub`). Langkah yang dilewati garis berubah aktif: kode referensi menjadi teal | Menjelaskan bahwa kerja sama berjalan berurutan dari talent sampai lunas. Inilah bagian paling interaktif |
| Sorotan fitur | Screenshot fitur masuk layar | Satu penanda kotak tipis teal muncul di area yang dibahas (mis. kolom resi), 400ms | Menunjukkan bagian layar yang dimaksud teks |
| Bingkai ponsel portal | Scroll di bagian portal | Tiga layar portal bergeser bergantian (`scrub`), tanpa autoplay | Menunjukkan tiga hal yang dilakukan talent tanpa carousel otomatis |
| Tombol utama | Hover, fokus, tekan | Hover: latar ke `--color-primary-strong`, naik 1px, 150ms. Tekan: `scale` 0,98. Tanpa glow dan tanpa magnet | Umpan balik bahwa tombol bisa diklik |
| Tombol kedua dan tautan | Hover | Garis bawah tumbuh dari kiri, 200ms | Umpan balik ringan |
| Navigasi | Scroll turun lebih dari 80px | Garis bawah navigasi muncul, tinggi berkurang 8px | Navigasi tetap terlihat tanpa menutupi konten |
| Toggle harga | Klik | Angka harga berganti dengan `opacity` silang 200ms | Menunjukkan bahwa harganya berubah |
| FAQ | Buka dan tutup | Tinggi panel, 250ms | Membantu mengikuti panel yang terbuka |

**Aturan teknis:**

- **Hanya `transform` dan `opacity`.** Jangan menganimasikan `width`, `height`, `top`, atau `filter` saat scroll, agar CLS tetap 0 dan INP rendah. Pengecualian FAQ memakai pola `grid-template-rows` atau Flip.
- **Konten tampil tanpa JavaScript.** Keadaan awal tersembunyi hanya dipasang oleh skrip (mis. kelas `js-anim` di `<html>`), sehingga bila GSAP gagal dimuat semua konten tetap terlihat.
- **Gerak dikurangi:** bungkus semua animasi dengan `gsap.matchMedia()` dan `(prefers-reduced-motion: no-preference)`. Saat pengguna meminta gerak dikurangi, elemen langsung tampil di posisi akhir dan scrub dimatikan.
- **Tanpa scroll-jacking.** Tidak memakai pustaka smooth scroll yang mengambil alih scroll bawaan, dan tidak ada `pin` yang menahan pengguna lebih dari satu tinggi layar.
- **Tanpa autoplay tak berujung.** Video demo (bila ada, dari R2) tidak diputar otomatis tanpa tombol jeda.
- **Hemat:** GSAP inti dan ScrollTrigger sekitar 40 sampai 50 KB terkompresi; muat setelah konten utama. Ukur ulang INP setelah animasi dipasang.
- **Uji:** setiap animasi dicek di ponsel kelas menengah (throttle CPU 4x) dan dengan gerak dikurangi menyala.

---

## 9. Komponen

| Komponen | Spesifikasi | Larangan |
|---|---|---|
| Navigasi atas | Logo kiri; 4 tautan (Fitur, Alur kerja, Harga, FAQ); kanan: "Masuk" (teks) dan "Coba akun demo" (tombol utama). Sticky dengan latar putih padat, garis bawah muncul saat scroll, bukan blur kaca | Tautan ke bagian yang belum ada (R-24); glassmorphism di navbar dan kartu sekaligus (R-10) |
| Tombol utama | Teal, teks putih, tinggi 48px desktop / 44px minimal di ponsel, radius 10px; gerak hover dan tekan sesuai §8.5 | Panah di setiap tombol (R-08); glow; efek magnet |
| Tombol kedua | Garis tepi, latar putih | |
| Bingkai screenshot | Gambar asli + bingkai tipis + keterangan `body-sm` di bawah: apa yang terlihat, mis. "Dashboard Admin: 8 hal menunggu ditindaklanjuti" | Mockup laptop/ponsel 3D, skeleton abu-abu sebagai pengganti produk |
| Garis waktu alur kerja | 6 titik dengan kode referensi mono di atas setiap langkah | Tiga lingkaran bernomor "How it works" (R-05) |
| Harga | Satu **tabel perbandingan** (paket sebagai kolom, batas dan fitur sebagai baris berkelompok, kepala tabel sticky saat digulir). Setiap paket menulis kedua harga dalam teks: "Rp X/bulan, ditagih tahunan; Rp Y ditagih bulanan". Paket yang disarankan ditandai dengan kalimat siapa yang cocok ("Untuk tim satu brand"), bukan label | Tiga kartu harga sama besar (R-05); label "Most popular"/"Populer"; harga dicoret; fitur disembunyikan di balik "Lihat lebih banyak" |
| FAQ | Akordeon, bisa dibuka dengan keyboard | Pertanyaan template ("Apakah data saya aman?" tanpa jawaban spesifik) (R-28) |
| Formulir minta demo | Nama, email kantor, nama perusahaan, jumlah talent (pilihan); label terlihat; pesan berhasil dan gagal | Tombol yang tidak mengirim apa-apa (R-26) |

**Ikon:** pakai Phosphor (sama dengan aplikasi), gaya regular, hanya bila ikon itu membantu memindai. Tidak ada ikon sparkle, petir, robot, atau berlian (R-04). Bila tidak ada ikon yang cocok, jangan pakai ikon.

---

## 10. Struktur halaman dan copy

Copy di bawah adalah **draf awal**, bukan final. Tanda `[...]` harus diisi data nyata.

### 10.1 Halaman yang dibutuhkan

| Halaman | Isi |
|---|---|
| `/` Beranda | Semua bagian di bawah |
| `/harga` | **[MENUNGGU BISNIS]** Tabel perbandingan paket lengkap |
| `/demo` | Penjelasan akun demo + tombol masuk ke `app.[domain]/demo`, atau formulir minta demo |
| `/keamanan` | Rincian perlindungan data dan UU PDP |
| `/privasi`, `/syarat` | Kebijakan privasi dan syarat layanan (wajib sebelum ada pendaftaran) |

### 10.2 Bagian beranda

**1. Hero**

- Kode kecil: `KS-2026-0081 · COL · SHP · PAY`, atau tanpa kode bila terasa ramai
- H1: *Kerja sama KOL dari talent sampai lunas, dalam satu tempat.*
- Subjudul: *Catat talent, kirim produk barter dengan resi, review konten, dan bayar termin talent tanpa spreadsheet dan rekap manual. Dibuat untuk tim KOL dan affiliate di Indonesia.*
- Tombol: **Coba akun demo** (utama), **Lihat harga** (kedua)
- Visual: `01-dashboard-admin.png`, terpotong di tepi kanan, mengambang di atas gradasi teal dengan bayangan bernuansa teal
- Keterangan kecil di bawah tombol: *Akun demo berisi data contoh. Tidak perlu kartu kredit.* **[MENUNGGU BISNIS: sesuaikan dengan bentuk demo]**

**2. Masalah** (tanpa kartu)

- H2: *Kerja sama berjalan di lima tempat sekaligus.*
- Isi: talent di spreadsheet, paket barter di chat ekspedisi, draft konten di WhatsApp, termin pembayaran di email Finance, laporan dirapikan ulang setiap akhir bulan. Lalu satu kalimat: *Satu yang terlewat, talent menunggu pembayaran atau konten tayang tanpa direview.*

**3. Alur kerja** (garis waktu)

Enam langkah, masing-masing dengan kode dan satu kalimat:

| Kode | Langkah | Kalimat |
|---|---|---|
| `TAL` | Talent | Database talent milik tim Anda, dengan akun sosial, alamat, dan data rekening terenkripsi |
| `KS` | Kerja sama | Satu kerja sama berisi produk, konten, dan pembayaran |
| `SHP` | Barter | Kirim produk, isi resi JNE/J&T/SiCepat, talent konfirmasi terima dari ponsel |
| `KON` | Konten | Talent kirim draft, tim review, link tayang diverifikasi |
| `PAY` | Pembayaran | DP dan pelunasan, ditandai lunas oleh Finance dengan bukti transfer |
| `RPT` | Laporan | Tujuh laporan siap export, tanpa rekap manual |

**4. Fitur** (bergantian kiri-kanan, 4 sampai 5 bagian)

| Fitur | Screenshot | Judul draf |
|---|---|---|
| Dashboard per role | `01-dashboard-admin.png` | *Buka aplikasi, langsung tahu yang harus dikerjakan hari ini.* |
| Pengiriman barter | `05-pengiriman-detail.png`, `03-pengiriman.png` | *Setiap paket punya resi, status, dan bukti terima.* |
| Konten | `04-konten.png` | *Draft, revisi, dan link tayang tidak lagi tenggelam di chat.* |
| Pembayaran talent | `09-termin-belum-dibayar.png`, `08-dashboard-finance.png` | *Finance melihat termin yang jatuh tempo minggu ini, bukan menebak dari email.* |
| Pencarian dan laporan | `06-pencarian-global.png`, `07-laporan-kerja-sama.png` | *Cari talent atau nomor kerja sama dari halaman mana pun.* |

**5. Portal talent**

- H2: *Talent cukup buka dari ponsel.*
- Visual: `11-portal-beranda.png`, `12-portal-konten.png`, `13-portal-kerja-sama.png` dalam bingkai ponsel sederhana (persegi panjang membulat, tanpa mockup 3D)
- Poin: konfirmasi paket diterima, kirim draft dan link tayang, lihat status pembayaran, ubah alamat sendiri

**6. Keamanan dan UU PDP**

- H2: *Data talent dijaga sesuai UU PDP.*
- Poin nyata (semua sudah ada di aplikasi):
  - NPWP, nomor rekening, dan file KTP terenkripsi; hanya Admin dan Finance yang bisa melihat
  - Hak akses per role dapat diatur
  - Setiap perubahan tercatat: siapa, kapan, nilai lama dan baru
  - Anonimisasi talent atas permintaan pemilik data
  - Backup harian terenkripsi
- Jangan menulis "SOC 2", "ISO 27001", atau klaim uptime yang belum ada (R-36).

**7. Harga** **[MENUNGGU BISNIS]**

Format yang disarankan dari riset pasar:

- **Tampilan:** satu tabel perbandingan, bukan tiga kartu sama besar (anti-slop R-05). Kedua harga ditulis dalam teks per paket, gaya Cal.com. Bila memakai toggle bulanan/tahunan, toggle harus bisa dipakai dengan keyboard dan bawaannya tahunan.
- **Batas paket:** berdasarkan jumlah talent aktif, pengguna, dan campaign, ditambah "Hubungi kami" untuk grup multi-brand.
- **Mata uang dan biaya:** harga dalam rupiah, tanpa potongan persentase dari pembayaran talent.
- **Informasi wajib:** PPN termasuk atau belum, metode pembayaran, dan cara berhenti langganan, ditulis jelas seperti Jurnal.
- **Tata letak tabel (Baymard):** fitur dikelompokkan dengan subjudul, setiap fitur dijelaskan langsung, dan tidak ada yang disembunyikan.
- Kisaran pasar untuk perbandingan internal (bukan untuk halaman): alat global kelas menengah sekitar US$200 sampai 600 per bulan (Rp3,3 sampai 10 juta) (sumber: GRIN dan Modash, §2.2).

**8. FAQ** (hanya pertanyaan nyata, contoh)

- Apakah talent harus membuat akun? *Tidak wajib. Tim bisa mencatat semuanya sendiri; portal talent opsional.*
- Ekspedisi apa saja yang didukung? *JNE, J&T, SiCepat, AnterAja, Ninja, SPX, ID Express, dan lainnya; klik resi membuka halaman lacak resmi.*
- Apakah bisa mengatur siapa yang boleh menandai pembayaran? *Bisa. Hak akses diatur per role, dan pembuat pengajuan tidak bisa menandai lunas.*
- Di mana data disimpan? **[MENUNGGU BISNIS/INFRA]**
- Bisakah data dari spreadsheet dipindahkan? **[MENUNGGU: impor Google Sheets direncanakan V1.1]**

**9. Penutup** (latar putih dengan gradasi mengambang kedua)

- Kalimat: *Pindahkan kerja sama berikutnya ke Mavren.*
- Tombol: **Coba akun demo**, **Minta demo bersama tim**

### 10.3 Daftar kata

| Pakai | Hindari |
|---|---|
| Coba akun demo, Lihat harga, Minta demo bersama tim, Masuk | Get Started, Learn More, Mulai Sekarang, Pelajari lebih lanjut, Explore |
| Kerja sama, talent, barter, resi, termin, DP, pelunasan | Kolaborasi sinergis, ekosistem, solusi end-to-end |
| Angka nyata dari demo ("8 hal menunggu ditindaklanjuti") | "10.000+ pengguna", "99,9% uptime" tanpa sumber |

---

## 11. Aset screenshot produk

Diambil 16 Des 2026 dari aplikasi lokal dengan data demo **fiktif** (talent, brand, dan produk karangan seperti "Serum Vitamin C", "Earbuds TWS Pro"). Desktop 1440x900 @2x, ponsel 390x844 @3x, format PNG. Lokasi: `docs/landing/screenshots/`.

| Berkas | Isi | Saran pakai |
|---|---|---|
| `01-dashboard-admin.png` | Dashboard Admin: ringkasan, "Perlu tindakan", grafik | Hero |
| `02-kerja-sama-detail.png` | Detail kerja sama berjalan: status proses tiap tahap | Alur kerja |
| `03-pengiriman.png` | Daftar pengiriman dengan status, resi, penanda macet | Fitur barter |
| `04-konten.png` | Daftar konten dengan penanda deadline | Fitur konten |
| `05-pengiriman-detail.png` | Detail pengiriman: ekspedisi, resi, barang, alamat | Fitur barter |
| `06-pencarian-global.png` | Pencarian Ctrl+K dengan hasil talent dan kerja sama | Fitur pencarian |
| `07-laporan-kerja-sama.png` | Laporan rekap kerja sama | Fitur laporan |
| `08-dashboard-finance.png` | Dashboard Finance: termin jatuh tempo, arus pembayaran | Fitur pembayaran |
| `09-termin-belum-dibayar.png` | Umur termin dan per jenis pembayaran | Fitur pembayaran |
| `10-dashboard-gelap.png` | Dashboard mode gelap | Bila situs punya mode gelap |
| `11-portal-beranda.png` | Portal talent di ponsel: beranda | Bagian portal |
| `12-portal-konten.png` | Portal talent: daftar konten | Bagian portal |
| `13-portal-kerja-sama.png` | Portal talent: kerja sama | Bagian portal |

**Aturan memakai screenshot:**

- **Format:** konversi ke AVIF dan WebP dengan fallback PNG. Buat beberapa lebar (`srcset`: 640, 1024, 1440, 2048px). Selalu isi `width` dan `height` agar tidak ada pergeseran tata letak (R-40).
- **Hero:** pakai `<img>` biasa, `fetchpriority="high"`, tanpa `loading="lazy"`. Screenshot lain memakai `loading="lazy"`.
- **Alt text:** deskriptif, misalnya *"Dashboard Admin menampilkan 8 hal yang perlu ditindaklanjuti dan grafik paket diterima per minggu"*.
- **Tanpa rekayasa:** jangan edit angka di screenshot supaya terlihat lebih besar. Bila perlu angka berbeda, ubah data demo lalu ambil ulang.
- **Data demo:** jangan pakai screenshot dari data bertema brand asli (seeder Little Joy) tanpa izin tertulis dari brand tersebut. Ambil ulang screenshot setelah tema demo publik dibuat.
- **Ambil ulang:** skrip Puppeteer bisa dijalankan ulang setiap kali UI berubah. Simpan di repo situs agar screenshot selalu sesuai versi aplikasi.

---

## 12. Aturan anti-slop untuk situs ini

Pedoman: https://github.com/miqdadbadjuber/anti-slop. Aplikasi sudah lolos audit (`anti-slop/audit-001-2026-12-13.md`). Situs promosi lebih rawan, karena template landing page AI justru dibangun dari pola yang dilarang. Jalankan *delivery gate* anti-slop sebelum rilis.

| Aturan | Di situs ini berarti |
|---|---|
| R-01 | Gradasi hanya keluarga teal, maksimal dua tempat, selalu di belakang screenshot, dengan tujuan tertulis (§6.5). Tidak ada gradasi biru-ungu, orb bercahaya, atau latar neon |
| R-02 | Tidak ada em dash (—) di copy |
| R-04 | Tidak ada ikon sparkle, petir, robot, berlian sebagai ikon fitur |
| R-05 | Tidak ada pola hero + 3 kartu, bento grid bawaan, "How it works" 3 lingkaran, bar logo "Trusted by" tepat di bawah hero, tiga kolom harga sama besar, footer 4 kolom standar. Urutan bagian mengikuti alur kerja produk |
| R-06 | Tidak ada huruf Inter/Geist bawaan; tidak ada label kapital dengan spasi lebar |
| R-08 | Tidak ada panah di setiap tombol |
| R-09 | Tidak ada kapsul "AI Powered", "New", "Beta" tanpa fungsi |
| R-10, R-13 | Tidak ada glassmorphism di banyak elemen; tidak ada glow |
| R-15, R-16 | Tidak ada CTA generik dan kata buzzword (lihat §10.3) |
| R-17, R-18 | Tidak ada statistik, testimoni, logo pelanggan, atau foto avatar karangan. Bila belum punya pelanggan, bagian testimoni **tidak ada**. Pakai bukti dari produk: screenshot, akun demo, daftar fitur nyata |
| R-22 | Tidak ada ilustrasi Undraw/Storyset/3D blob. Visual utama adalah screenshot produk |
| R-24, R-26 | Semua tautan menuju halaman yang ada; semua tombol berfungsi |
| R-25 | Kontras AA (lihat §6.2) |
| R-28 | FAQ hanya pertanyaan nyata |
| R-36 | Tidak ada klaim keamanan atau kecepatan tanpa bukti |
| R-39 | Kursor tangan di semua kontrol; fokus keyboard terlihat; satu H1; label di setiap input |
| R-19 | Hanya animasi di tabel §8.5, masing-masing dengan tujuan. Tidak ada fade-up di setiap elemen, melayang sendiri, atau memantul. Video atau animasi yang berjalan lebih dari 5 detik punya tombol jeda; semua gerak berhenti saat `prefers-reduced-motion` |
| R-35 | Sebelum menyatakan lolos: klik setiap elemen satu per satu dan catat hasilnya, di setiap ukuran layar |
| R-40 | Ukuran gambar diisi; hero tidak lazy-load; tidak ada skrip pihak ketiga yang memblokir di `<head>` |

**Uji akhir (pertanyaan inti anti-slop):** bila logo dan nama produk ditukar dengan produk lain, apakah halaman ini masih terasa unik? Harus terasa milik produk ini karena screenshot, kode referensi, dan istilah lapangan (barter, resi, termin) yang tidak dimiliki template mana pun.

---

## 13. Teknis

### 13.1 Stack dan hosting

| Pilihan | Alasan | Sumber |
|---|---|---|
| **Astro** (situs statis, JavaScript hanya di bagian interaktif) | HTML statis tanpa beban JavaScript bawaan. Konten Markdown bertipe untuk blog dan FAQ. Bisa memakai komponen React dari aplikasi bila perlu. Next.js hanya bila situs harus berbagi kode atau login dengan aplikasi. Cloudflare mengakuisisi perusahaan Astro (Jan 2026), tapi Astro tetap MIT dan bisa di-deploy di mana saja | https://www.cloudflare.com/press/press-releases/2026/cloudflare-acquires-astro-to-accelerate-the-future-of-high-performance-web-development/ |
| **Tailwind CSS v4** | Sama dengan aplikasi, jadi token warna, radius, dan skala huruf bisa disalin dari `app.css` | |
| **GSAP 3 + ScrollTrigger** | Animasi scroll dan tombol (§8.5). Dimuat sebagai modul setelah konten | https://gsap.com/pricing/ |
| **Font** | `@fontsource-variable` untuk Red Hat Text, Instrument Sans, Red Hat Mono, di-host sendiri | https://fontsource.org/fonts/instrument-sans |
| **Ikon** | Phosphor lewat `astro-icon` (set `ph`), SVG disisipkan saat build | |
| **Gambar** | `astro:assets` (`<Picture>`): AVIF/WebP beberapa ukuran dibuat saat build | |
| **Cloudflare Pages/Workers** | Punya titik di Jakarta dan peering di IIX, JKT-IX, Biznet IX. Lokasi Jakarta untuk Vercel tidak terkonfirmasi | https://blog.cloudflare.com/indonesia/, https://vercel.com/docs/regions |
| **Formulir minta demo** | Pages Function yang menyimpan ke **Neon** (`@neondatabase/serverless`, jalan di Workers) atau meneruskan ke aplikasi. Pakai Cloudflare Turnstile, bukan reCAPTCHA, agar tidak ada pelacakan pihak ketiga | |
| **Cloudflare R2** | Media besar seperti video demo, lewat domain sendiri (mis. `media.[domain]`). Screenshot cukup di repo dan dioptimasi saat build | |
| **Kualitas** | Prettier, ESLint, Playwright (uji klik setiap tombol, R-35), Lighthouse CI (Core Web Vitals) | |
| **Analytics** | Cloudflare Web Analytics (gratis, tanpa cookie, terhubung dengan Pages), atau Plausible/Umami. Tanpa pixel iklan di versi pertama | https://plausible.io/data-policy |

### 13.2 Standar

| Hal | Standar |
|---|---|
| Core Web Vitals | LCP ≤ 2,5 detik, INP ≤ 200 ms, CLS ≤ 0,1 pada persentil ke-75 (https://web.dev/articles/defining-core-web-vitals-thresholds) |
| Bahasa | `<html lang="id">`, `og:locale` `id_ID`. Bila nanti ada versi Inggris: `/en/` dengan `hreflang="id"`, `hreflang="en"`, dan `x-default` |
| SEO | Judul dan deskripsi meta unik per halaman, sitemap, Open Graph dengan gambar 1200x630 dari screenshot asli |
| Data terstruktur | `Organization` dan `WebSite`. `SoftwareApplication` dengan `offers` (harga, `priceCurrency` IDR) boleh dipakai untuk makna, tetapi rich result Google **mewajibkan rating/ulasan asli**. Jangan memalsukannya (https://developers.google.com/search/docs/appearance/structured-data/software-app). Markup `FAQPage` tidak lagi memberi rich result untuk situs umum (https://developers.google.com/search/blog/2023/08/howto-faq-changes), jadi opsional |
| Aksesibilitas | WCAG 2.1 AA; navigasi keyboard penuh; `prefers-reduced-motion` dihormati |
| Privasi (UU PDP) | Analytics tanpa cookie. Pixel iklan atau analytics yang memakai data pribadi butuh persetujuan eksplisit (opt-in); diam tidak dianggap setuju. Formulir minta demo: kotak persetujuan, tujuan pengumpulan data, dan lama penyimpanan. Kebijakan privasi berbahasa Indonesia mencantumkan alat yang dipakai. Konfirmasi detail pasal dengan konsultan hukum (https://resourcehub.bakermckenzie.com/en/resources/cloud-compliance-center/apac/indonesia/topics/customer-data-subject-consents) |
| Domain | Situs di `[domain]`, aplikasi di `app.[domain]`; cookie aplikasi tidak dibagikan ke situs |

---

## 14. Checklist sebelum rilis

- [ ] Semua placeholder `[...]` dan **[MENUNGGU BISNIS]** sudah diisi data nyata, atau bagiannya dihapus
- [ ] Tidak ada angka, testimoni, logo, atau klaim tanpa sumber
- [ ] Delivery gate anti-slop dijalankan dan PASS
- [ ] Lighthouse/PageSpeed dengan data lapangan: LCP, INP, CLS hijau di ponsel
- [ ] Diuji di 360px, 768px, 1440px; mode terang (dan gelap bila ada)
- [ ] Navigasi keyboard, pembaca layar, kontras AA (termasuk teks yang bersinggungan dengan gradasi)
- [ ] Setiap animasi ada di tabel §8.5; diuji dengan gerak dikurangi menyala dan CPU di-throttle 4x; konten tetap tampil saat JavaScript mati
- [ ] Gradasi mengambang hanya di dua tempat dan tidak di belakang teks paragraf
- [ ] Tombol demo dan formulir benar-benar berfungsi, dengan pesan berhasil dan gagal
- [ ] Kebijakan privasi dan syarat layanan sudah ada
- [ ] Screenshot sesuai versi aplikasi terbaru dan tidak memakai data brand asli
- [ ] Open Graph tampil benar saat tautan dibagikan di WhatsApp dan LinkedIn
