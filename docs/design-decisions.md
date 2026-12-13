# Keputusan desain UI

Setiap pilihan visual di aplikasi ini punya alasan yang bisa ditulis dalam satu kalimat. Bila alasannya hanya "biasanya begitu" atau "terlihat modern", pilihan itu perlu ditinjau ulang. Dokumen ini mengikuti pedoman [anti-slop](https://github.com/miqdadbadjuber/anti-slop) dan design system di `ref/kol_affiliate_v1.0_design_system.md`.

## Arah

Alat kerja internal untuk tim marketing, operasional, dan finance, ditambah portal talent di ponsel. Pengguna membukanya berulang kali setiap hari untuk mencari data dan menindaklanjuti pekerjaan, bukan untuk dikesankan.

| Dial | Nilai | Artinya di aplikasi ini |
|---|---|---|
| Energi | 1 (tenang) | Tanpa hero, tanpa gradasi dekoratif. Angka dan status yang menonjol. |
| Ritme | 2 (konsisten, sesekali berbeda) | Pola panel yang sama di semua modul; dashboard dan halaman Sistem boleh berbeda karena isinya berbeda. |
| Gerak | 1 (transisi fungsional) | Hanya bar progres navigasi, dialog, toast, dan hover. Dimatikan bila `prefers-reduced-motion`. |

Motif identitas: nomor referensi (`KS-2026-0001`, `ERR-3F9A21C0`) dalam huruf mono Red Hat Mono. Aplikasi ini adalah buku besar kerja sama; kode yang bisa disalin dan dicari adalah ciri yang paling sering terlihat.

## Warna

| Keputusan | Alasan |
|---|---|
| Satu warna merek: teal `#00647C` | Tombol utama, tautan, menu aktif, dan grafik memakai satu warna agar mata langsung tahu apa yang bisa diklik. |
| Warna status hanya hijau, kuning, merah | Warna dipakai untuk kondisi (selesai, perlu perhatian, masalah), bukan hiasan. Warna merah selalu berarti ada yang perlu ditangani. |
| Palet hiasan (ungu, biru langit, hijau zamrud, merah muda) dihapus | Lima warna "soft" tanpa makna membuat pengguna menebak arti warna yang sebenarnya tidak ada. |
| Avatar inisial satu warna | Avatar merah atau kuning akan terbaca sebagai status orang tersebut. |
| Angka "Perlu tindakan" diberi warna sesuai urgensi dari server | Merah untuk masalah (pengiriman bermasalah, konten terlambat), kuning untuk yang mendekati batas, netral untuk sisanya. |

## Tipografi

| Keputusan | Alasan |
|---|---|
| Instrument Sans untuk teks | Terbaca baik di ukuran 12–14 px yang dominan di tabel dan formulir. |
| Red Hat Text untuk judul | Sedikit lebih padat dan tegas daripada teks isi, sehingga hierarki terlihat tanpa memperbesar ukuran. |
| Red Hat Mono untuk kode dan nomor | Nomor referensi, resi, dan kode error harus mudah dibedakan karakter per karakter saat disalin atau didiktekan. |
| Label dan header tabel huruf biasa, bukan KAPITAL berspasi lebar | Huruf kapital berspasi lebar lebih lambat dibaca dan tidak menambah informasi. |

## Ikon

| Keputusan | Alasan |
|---|---|
| Phosphor Icons, bukan Lucide | Phosphor menyediakan beberapa ketebalan: menu aktif memakai versi `fill`, sisanya `regular`, sehingga posisi pengguna terlihat tanpa warna tambahan. |
| Ikon hanya bila membantu mengenali | Menu, tombol aksi, dan jenis notifikasi memakai ikon. Judul panel dan kartu angka tidak, karena teksnya sudah jelas. |
| Tidak ada ikon "sparkle", roket, atau bintang sebagai hiasan | Ikon generik itu tidak berhubungan dengan isi. Bintang hanya dipakai untuk menandai foto atau alamat utama. |
| Logo: monogram "KA" di kotak teal polos | Belum ada logo resmi; tanda tipografis lebih jujur daripada ikon yang dikarang. Ganti `app-logo-icon.tsx` saat logo resmi tersedia. |

## Tata letak dan komponen

| Keputusan | Alasan |
|---|---|
| Panel putih bergaris tipis dengan bayangan sangat halus | Memisahkan kelompok informasi dari latar abu-abu tanpa membuat halaman terlihat "melayang". |
| `SectionCard` hanya judul dan deskripsi | Kotak ikon berwarna di setiap panel menambah lapisan tanpa membedakan panel satu dengan lainnya. |
| `StatCard` tanpa ikon; dengan `href` bila ada daftar terkait | Angkanya yang penting. Angka yang bisa diklik membawa pengguna ke daftar yang sudah difilter, bukan sekadar pajangan. |
| Dashboard dibuka dengan judul biasa, bukan banner gradasi | Sapaan tidak perlu menempati sepertiga layar; ruang itu dipakai untuk angka dan daftar perlu tindakan. |
| Panel "Akses cepat" dihapus | Isinya sama dengan menu samping. |
| Halaman detail tanpa strip sampul berwarna | Strip pastel tidak membawa informasi; nama dan status langsung terlihat di atas. |
| Login polos di atas latar abu | Pola titik dan bulatan blur adalah hiasan tanpa makna. Formulir login cukup jelas sendiri. |
| Blur hanya di header yang menempel | Membantu konten yang bergulir di bawah header tetap terbaca. Bar navigasi bawah dan filter di portal dibuat solid. |

## Umpan balik dan keadaan

| Keputusan | Alasan |
|---|---|
| Pesan berhasil/gagal sebagai toast (sonner) | Tidak menggeser isi halaman. Pesan error bertahan 8 detik dan bisa ditutup. |
| Bar progres navigasi Inertia berwarna teal | Memberi tanda halaman sedang dimuat tanpa menutupi isi. |
| Spinner di tombol yang sedang memproses | Mencegah klik ganda dan menunjukkan bahwa tindakan sedang berjalan. |
| Setiap daftar punya keadaan kosong dengan kalimat yang menjelaskan sebabnya | Membedakan "belum ada data" dari "filter terlalu sempit". |
| Halaman error 403/404/429/500/503 bergaya aplikasi | Pengguna tahu apa yang terjadi dan ke mana harus pergi. Error 500 menampilkan kode `ERR-…` yang sama dengan catatan di Pengaturan → Sistem. |
| Error server tercatat otomatis dan pemantau diberi penanda di header | Masalah ditemukan oleh tim sebelum dilaporkan pengguna. Penanda langsung membuka Pengaturan → Sistem. |

## Grafik

| Keputusan | Alasan |
|---|---|
| Recharts untuk grafik kolom; batang horizontal dan bar bertumpuk dibuat dengan HTML | Recharts menangani sumbu, ukuran responsif, dan tooltip. Rincian per kelompok lebih mudah dibaca dan diklik bila setiap baris adalah tombol biasa. |
| Satu warna teal untuk data biasa; dua tingkat teal untuk pasangan "sudah/belum dibayar" | Warna lain hanya berarti kondisi. Tingkat terang lolos kontras 2:1 terhadap latar putih (dicek dengan validator palet). |
| Merah/kuning hanya untuk termin lewat atau mendekati jatuh tempo; hijau untuk Lunas | Sama artinya dengan badge status di seluruh aplikasi. Abu-abu untuk Dibatalkan dan "Tanpa jatuh tempo" karena keduanya memang tidak perlu ditindaklanjuti. |
| Batang maksimal 24px, ujung membulat 4px dan rata di garis dasar, celah 2px antar segmen | Batang tipis menyisakan ruang sehingga angka yang menonjol, bukan bloknya. |
| Setiap grafik punya tombol **Tabel** | Angka tetap bisa dibaca tanpa hover dan tanpa membedakan warna. |
| Baris rincian dan legenda status dapat diklik untuk menyaring daftar di bawahnya | Grafik menjadi jalan pintas ke data, bukan sekadar pajangan. |
| Grafik mengikuti cakupan yang sama dengan kartu angka di atasnya | Angka di kartu, grafik, dan tabel selalu cocok satu sama lain. |

## Mode gelap

| Keputusan | Alasan |
|---|---|
| Dark mode dengan mengganti nilai token di `.dark`, bukan menambah kelas `dark:` di komponen | Semua warna sudah lewat token, sehingga satu blok di `app.css` cukup dan komponen baru otomatis ikut. |
| Bawaan "Ikuti perangkat", pilihan disimpan per perangkat | Pengguna yang sudah memakai mode gelap di sistemnya langsung mendapat tampilan yang sesuai tanpa mencari pengaturan. |
| Skrip kecil di `app.blade.php` memasang tema sebelum halaman tampil | Mencegah kedipan putih saat membuka halaman dalam mode gelap. |
| Permukaan gelap kebiruan (`#0f1416` → `#161c1f` untuk panel), bukan hitam murni | Menjaga nuansa teal merek dan membuat panel tetap terlihat berlapis tanpa bayangan. |
| Teal di mode gelap lebih terang (`#4cbfdc`) dengan teks gelap di atasnya | Teal asli terlalu gelap untuk dibaca sebagai tautan di latar gelap. Token `on-primary`, `on-error`, dan `on-success` menggantikan `text-white` agar teks di atas blok warna tetap kontras di kedua tema. |
| Warna grafik punya set sendiri untuk mode gelap | Divalidasi ulang terhadap latar panel gelap dengan validator palet; teal "belum dibayar" dibuat lebih gelap (lebih dekat ke latar), kebalikan dari mode terang. |
| Pratinjau konten dari Instagram/TikTok/YouTube tidak diubah | Isinya dimuat dari situs pihak ketiga dan tidak bisa diberi tema dari aplikasi ini. |

## Interaksi dan aksesibilitas

| Keputusan | Alasan |
|---|---|
| Semua kontrol aktif berkursor tangan, kontrol nonaktif bertanda larangan | Tailwind v4 tidak lagi memberi kursor tangan pada tombol; aturan dasarnya dipasang sekali di `app.css` agar komponen baru otomatis ikut. |
| Tombol nonaktif tetap bisa disorot, tetapi tidak bergeser saat ditekan | Kursor larangan baru terlihat bila tombol menerima pointer; efek tekan hanya untuk tombol yang bisa dipakai. |
| Placeholder input memakai warna teks sekunder penuh | Versi pudar (70%) turun di bawah kontras 4.5:1; nilai yang diketik tetap lebih tegas karena memakai warna teks utama. |
| Label tombol dan judul memakai huruf kapital di awal saja ("Tambah talent") | Sama dengan gaya kalimat di seluruh aplikasi; huruf kapital tiap kata terasa seperti iklan. |
| Halaman portal tanpa judul sendiri memakai judul di header sebagai `h1` | Pembaca layar tetap menemukan satu judul utama di setiap halaman. |
| Di layar sentuh setiap kontrol minimal 44px; dengan mouse tetap rapat | Jari butuh target lebih besar daripada kursor. Aturannya memakai `pointer: coarse` sehingga tabel padat di desktop tidak ikut membengkak. Checkbox tetap 20px, tetapi area ketuknya diperluas. |
| Item notifikasi menampilkan bingkai fokus di seluruh kartu | Seluruh kartu dapat diklik, jadi penanda fokusnya juga meliputi seluruh kartu. |

## Yang sengaja dipertahankan

| Hal | Alasan |
|---|---|
| Gradasi di pratinjau konten | Membuat teks di atas gambar tetap terbaca. |
| Blur di bingkai foto produk | Mengisi ruang kosong saat rasio foto tidak sama dengan bingkai. |
| Tanda "—" di sel tabel kosong | Konvensi tabel yang umum untuk "tidak ada nilai". Di kalimat, em dash tidak dipakai. |
| Lingkaran ikon pada fakta di halaman detail (email, telepon) | Membantu memindai baris fakta yang panjang; ukurannya kecil dan warnanya netral. |
| Blur di header (internal dan portal) | Satu elemen per layout, menjaga isi yang tergulung di bawah header tetap samar dan tidak bertabrakan dengan judul. |
| Gambar di penampil foto produk tanpa ukuran tetap | Rasio foto berbeda-beda dan penampil baru dibuka setelah diklik, jadi tidak menggeser isi halaman. |
| Laporan tidak terbuka untuk Superadmin secara bawaan | Hak akses laporan diberikan ke Admin, Finance, dan Management; Superadmin dapat menambahkannya lewat Hak akses bila perlu. |
