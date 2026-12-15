<?php

/*
|--------------------------------------------------------------------------
| Tema data demo: Little Joy Indonesia (MPASI)
|--------------------------------------------------------------------------
|
| Dipakai seeder demo (RealisticDemoSeeder dan seeder demo kecil) serta
| app:demo-tick. Mesin seeder tidak berubah bila tema diganti; cukup buat
| file data lain dengan kunci yang sama.
|
| Nama produk dari situs resmi littlejoy.id (dibaca 15 Des 2026). Harga belum
| terbaca dari situs, jadi nilai acuan di bawah adalah PERKIRAAN (keputusan S2)
| dan ditandai di deskripsi produk.
|
| Talent di data demo fiktif (keputusan S3). Link konten tayang memakai post
| publik asli; nama pembuat di pratinjau bisa berbeda dengan nama talent.
|
*/

$estimate = 'Nilai acuan perkiraan untuk data demo, belum dikonfirmasi tim.';

return [
    'brand' => 'Little Joy Indonesia',

    /* [sku, nama, kategori, nilai acuan (perkiraan), deskripsi, aktif] */
    'products' => [
        ['LJ-SES-SLM', 'Salmon Egg Seaweed', 'MPASI siap saji', 45_000, 'Lauk MPASI salmon, telur, dan rumput laut. '.$estimate, true],
        ['LJ-FRM-CBF', 'Cheese Beef Frame', 'MPASI siap saji', 39_000, 'Lauk MPASI daging sapi dan keju. '.$estimate, true],
        ['LJ-FRM-CTP', 'Chicken Tempe Frame', 'MPASI siap saji', 35_000, 'Lauk MPASI ayam dan tempe. '.$estimate, true],
        ['LJ-PTM-SLM', 'Potamix Salmon', 'MPASI siap saji', 49_000, 'Campuran kentang dan salmon untuk MPASI. '.$estimate, true],
        ['LJ-PTM-BEF', 'Potamix Beef', 'MPASI siap saji', 49_000, 'Campuran kentang dan daging sapi untuk MPASI. '.$estimate, true],
        ['LJ-SPX-GLD', 'Suppamix Gold', 'Bumbu & pelengkap MPASI', 55_000, 'Campuran pelengkap gizi untuk MPASI. '.$estimate, true],
        ['LJ-FRK-01', 'Furikake by Little Joy Original', 'Bumbu & pelengkap MPASI', 32_000, 'Taburan nasi anak. '.$estimate, true],
        ['LJ-FRK-04', 'Furikake by Little Joy Salmon', 'Bumbu & pelengkap MPASI', 34_000, 'Taburan nasi anak rasa salmon. '.$estimate, true],
        ['LJ-FRK-05', 'Furikake by Little Joy Beef', 'Bumbu & pelengkap MPASI', 34_000, 'Taburan nasi anak rasa sapi. '.$estimate, true],
        ['JB-WFR-01', 'Joyibites Wafer', 'Camilan anak', 28_000, 'Camilan wafer anak dari Joyibites. '.$estimate, true],
        ['JB-BRD-01', 'Joyibites Breadstick', 'Camilan anak', 30_000, 'Camilan breadstick anak dari Joyibites. '.$estimate, true],
        ['JB-CRK-01', 'Joyibites Crackers', 'Camilan anak', 26_000, 'Camilan crackers anak dari Joyibites. '.$estimate, true],
        ['LJ-HMP-BDAY', 'BDay Hampers Little Joy', 'Paket hadiah', 250_000, 'Paket hadiah ulang tahun berisi produk Little Joy. '.$estimate, true],
        ['LJ-SES-OLD', 'Salmon Egg Seaweed (kemasan lama)', 'MPASI siap saji', 42_000, 'Kemasan lama, tidak dialokasikan lagi. '.$estimate, false],
    ],

    /* Niche talent → kategori produk yang cocok. */
    'niche_categories' => [
        'parenting' => ['MPASI siap saji', 'Bumbu & pelengkap MPASI', 'Camilan anak'],
        'food-beverage' => ['Bumbu & pelengkap MPASI', 'MPASI siap saji', 'Camilan anak'],
        'education' => ['MPASI siap saji', 'Bumbu & pelengkap MPASI'],
        'health-fitness' => ['MPASI siap saji', 'Camilan anak'],
        'lifestyle' => ['Camilan anak', 'Paket hadiah', 'Bumbu & pelengkap MPASI'],
    ],

    /* Niche tambahan acak untuk talent demo. */
    'extra_niches' => ['lifestyle', 'food-beverage', 'education', 'entertainment'],

    /* [platform, format, judul] per kelompok niche. %s = nama produk. */
    'content_ideas' => [
        'parenting' => [
            ['instagram', 'video-pendek', 'Reels resep MPASI dengan %s'],
            ['tiktok', 'video-pendek', 'TikTok anak GTM jadi lahap dengan %s'],
            ['instagram', 'carousel', 'Carousel menu MPASI seminggu pakai %s'],
            ['instagram', 'story', 'Story unboxing %s'],
            ['tiktok', 'video-pendek', 'TikTok review jujur %s untuk si kecil'],
        ],
        'food' => [
            ['tiktok', 'video-pendek', 'TikTok masak praktis dengan %s'],
            ['instagram', 'video-pendek', 'Reels bekal sekolah anak pakai %s'],
            ['instagram', 'carousel', 'Carousel belanja dan cicip %s'],
        ],
        'general' => [
            ['tiktok', 'video-pendek', 'TikTok daily vlog keluarga dengan %s'],
            ['instagram', 'feed-foto', 'Feed foto si kecil dan %s'],
            ['shopee', 'ulasan-produk', 'Ulasan marketplace %s'],
        ],
    ],

    /* [nama, mulai (hari dari sekarang), durasi (hari), tujuan] */
    'campaigns' => [
        ['MPASI Pertama Juli', -165, 30, 'Mengenalkan lauk MPASI siap saji ke ibu dengan bayi 6 bulan.'],
        ['Promo 9.9 Furikake', -100, 14, 'Lonjakan penjualan Furikake lewat link affiliate saat 9.9.'],
        ['MomJoy 2.0', -75, 35, 'Konten edukasi gizi MPASI bersama KOL parenting.'],
        ['11.11 Joyibites', -38, 16, 'Mendorong penjualan camilan Joyibites di marketplace.'],
        ['Harbolnas 12.12', -12, 20, 'Diskon besar Harbolnas untuk seluruh produk Little Joy.'],
        ['BDay Hampers Akhir Tahun', -5, 30, 'Paket hadiah ulang tahun dan akhir tahun untuk keluarga.'],
    ],

    /* Campaign mendatang: dibuat beberapa hari lalu, mulai di masa depan. [nama, mulai, durasi, tujuan, status] */
    'upcoming_campaigns' => [
        ['Imlek Family Bites', 24, 21, 'Camilan keluarga dan hampers untuk momen Imlek.', 'draft'],
        ['Ramadan Sahur Si Kecil', 62, 35, 'Menu sahur dan berbuka praktis untuk anak selama Ramadan.', 'draft'],
    ],

    /*
     * Seeder demo kecil (akun talent@kol.test dan contoh tetap).
     * [nama, mulai (hari dari sekarang), durasi, status, tujuan]
     */
    'demo_campaigns' => [
        ['Little Joy Goes to School', -40, 30, 'completed', 'Bekal sekolah praktis dengan Furikake dan Joyibites.'],
        ['Launching Potamix', -10, 45, 'active', 'Awareness Potamix lewat review KOL parenting.'],
        ['Suppamix Gold Awareness', -3, 30, 'active', 'Edukasi pelengkap gizi MPASI lewat affiliate.'],
        ['Hari Gizi Nasional', 40, 7, 'draft', 'Konten edukasi gizi anak di Hari Gizi Nasional.'],
        ['Kolaborasi Posyandu Q1', 55, 60, 'draft', null],
    ],

    /* [urutan kerja sama demo, sku, jumlah] */
    'demo_allocations' => [
        [1, 'LJ-PTM-SLM', 3],
        [1, 'LJ-SPX-GLD', 2],
        [2, 'LJ-PTM-BEF', 2],
        [2, 'LJ-FRK-01', 1],
        [3, 'JB-WFR-01', 2],
        [3, 'JB-BRD-01', 1],
        [5, 'LJ-FRM-CBF', 4],
        [5, 'LJ-FRK-04', 2],
    ],

    /* [kerja sama, platform, format, judul, jumlah, deadline (hari dari sekarang), status akhir tiap item] */
    'demo_content' => [
        ['COL-2026-00001', 'instagram', 'video-pendek', 'Reels resep Potamix Salmon', 2, -4, ['published', 'in_review']],
        ['COL-2026-00001', 'tiktok', 'video-pendek', 'TikTok unboxing Suppamix Gold', 1, -2, ['revision_required']],
        ['COL-2026-00002', 'instagram', 'story', 'Story bekal sekolah dengan Furikake', 3, 2, ['in_progress', 'not_started', 'not_started']],
        ['COL-2026-00003', 'youtube', 'video-panjang', 'Vlog cicip Joyibites', 1, 12, ['approved']],
        ['COL-2026-00003', 'tiktok', 'video-pendek', 'TikTok camilan sehat anak', 1, -1, ['in_progress']],
        ['COL-2026-00005', 'instagram', 'feed-foto', 'Feed menu MPASI Cheese Beef Frame', 1, -30, ['published']],
    ],

    /*
     * Link konten tayang. Instagram: post publik asli (dibaca dari grid
     * @littlejoyindonesia, 15 Des 2026). TikTok: profil resmi digandakan
     * (keputusan S1); link profil tidak punya pratinjau video, tampil sebagai tautan.
     */
    'content_urls' => [
        'instagram' => [
            'https://www.instagram.com/littlejoyindonesia/reel/DgxVZrLx6Vm/',
            'https://www.instagram.com/littlejoyindonesia/p/DguBbdTDjFG/',
            'https://www.instagram.com/littlejoyindonesia/p/DgsD68CEaIT/',
            'https://www.instagram.com/joyibites.id/reel/DgpYV0dh7-p/',
            'https://www.instagram.com/joyibites.id/reel/Dghp443hMdJ/',
            'https://www.instagram.com/furikake.bylittlejoy/p/DbaiHRik8wj/',
            'https://www.instagram.com/theresiaindriani/reel/Dg2NUwQBZ4T/',
            'https://www.instagram.com/meidisonatha/reel/Dg1QoB_xMdE/',
            'https://www.instagram.com/kikakidsclub/reel/Dgrtj0LBzJ1/',
        ],
        'tiktok' => array_fill(0, 16, 'https://www.tiktok.com/@littlejoyindonesia'),
    ],

    'drafts' => [
        'Mohon dicek ya kak.',
        'Versi pertama, siap direvisi.',
        'Sudah pakai musik yang disarankan.',
    ],

    'revision_notes' => [
        'Kemasan produk belum terlihat jelas, mohon tampilkan lebih lama di awal video.',
        'Mohon sebut usia anak yang cocok (6 bulan ke atas) di caption.',
        'Pencahayaan kurang, warna makanan terlihat gelap.',
        'Mohon cantumkan kode voucher LITTLEJOY di caption.',
    ],

    'notes_for_talent' => [
        null,
        'Mohon kirim draft sebelum tayang untuk direview.',
        'Cantumkan kode voucher di caption.',
        'Tag @littlejoyindonesia di setiap konten.',
        'Tampilkan anak sedang makan, bukan hanya kemasan.',
    ],

    'brief' => 'Tampilkan produk di 3 detik pertama, perlihatkan anak menikmati makanannya, sebut usia yang cocok, dan cantumkan kode promo di caption.',
];
