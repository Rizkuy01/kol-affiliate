<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman sementara untuk menu yang sudah ada di peta halaman SRS §6.1/§6.2
 * tetapi modulnya belum dibuat. Saat modul selesai, route-nya diarahkan ke
 * controller sebenarnya dan entri di sini dihapus.
 */
class ComingSoonController extends Controller
{
    /**
     * @var array<string, array{area: 'internal'|'portal', title: string, description: string, section?: string}>
     */
    public const PAGES = [
        // Area Internal
        'produk' => [
            'area' => 'internal',
            'section' => 'Produk',
            'title' => 'Master produk',
            'description' => 'Daftar produk barter: SKU, kategori, dan nilai acuan.',
        ],
        'produk.alokasi' => [
            'area' => 'internal',
            'section' => 'Produk',
            'title' => 'Rekap alokasi',
            'description' => 'Rekap kuantitas dan nilai produk yang dialokasikan per produk, campaign, dan periode.',
        ],
        'pengiriman' => [
            'area' => 'internal',
            'title' => 'Pengiriman',
            'description' => 'Daftar seluruh pengiriman produk, status resi, dan penanda pengiriman macet.',
        ],
        'konten' => [
            'area' => 'internal',
            'title' => 'Konten',
            'description' => 'Daftar deliverable konten talent, deadline, dan proses persetujuannya.',
        ],
        'keuangan.pengajuan' => [
            'area' => 'internal',
            'section' => 'Keuangan',
            'title' => 'Pengajuan pembayaran',
            'description' => 'Pengajuan pembayaran ke talent beserta dokumen pendukung dan persetujuannya.',
        ],
        'keuangan.termin' => [
            'area' => 'internal',
            'section' => 'Keuangan',
            'title' => 'Termin belum dibayar',
            'description' => 'Termin pembayaran yang belum lunas, termasuk yang sudah lewat jatuh tempo.',
        ],
        'keuangan.riwayat' => [
            'area' => 'internal',
            'section' => 'Keuangan',
            'title' => 'Riwayat pembayaran',
            'description' => 'Pembayaran yang sudah dilakukan beserta bukti transfernya.',
        ],
        'laporan.kerja-sama' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Rekap kerja sama',
            'description' => 'Jumlah kerja sama per status, campaign, PIC, dan periode.',
        ],
        'laporan.produk-barter' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Rekap produk barter',
            'description' => 'Kuantitas dan nilai produk barter per produk, campaign, talent, dan periode.',
        ],
        'laporan.pengiriman' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Status pengiriman',
            'description' => 'Distribusi status pengiriman, daftar yang macet, dan rata-rata lama pengiriman.',
        ],
        'laporan.konten' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Penyelesaian konten',
            'description' => 'Jumlah deliverable per status, persentase tepat waktu, dan daftar yang terlambat.',
        ],
        'laporan.pembayaran' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Pengajuan & pembayaran',
            'description' => 'Total diajukan, dibayar, dan outstanding, termasuk termin yang lewat jatuh tempo.',
        ],
        'laporan.campaign' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Ringkasan campaign',
            'description' => 'Per campaign: talent, kerja sama, nilai barter, pembayaran, dan progres konten.',
        ],
        'laporan.portal-talent' => [
            'area' => 'internal',
            'section' => 'Laporan',
            'title' => 'Aktivasi portal talent',
            'description' => 'Jumlah talent yang diundang, aktif, kedaluwarsa, dan belum diundang ke portal.',
        ],
        'pengaturan.sistem' => [
            'area' => 'internal',
            'section' => 'Pengaturan',
            'title' => 'Sistem',
            'description' => 'Ambang batas sistem (misalnya batas hari pengiriman macet) dan daftar job antrean yang gagal.',
        ],
        'notifikasi' => [
            'area' => 'internal',
            'title' => 'Notifikasi',
            'description' => 'Pemberitahuan pengajuan pembayaran, konfirmasi talent, deadline konten, dan pengiriman bermasalah.',
        ],

        // Portal Talent
        'portal.kerja-sama' => [
            'area' => 'portal',
            'title' => 'Kerja Sama',
            'description' => 'Daftar kerja sama Anda beserta produk, pengiriman, konten, dan pembayarannya.',
        ],
        'portal.konten' => [
            'area' => 'portal',
            'title' => 'Konten',
            'description' => 'Konten yang perlu Anda kerjakan dan tempat mengirim tautan konten yang sudah tayang.',
        ],
        'portal.pembayaran' => [
            'area' => 'portal',
            'title' => 'Pembayaran',
            'description' => 'Status pembayaran dari setiap kerja sama Anda.',
        ],
        'portal.profil' => [
            'area' => 'portal',
            'title' => 'Profil',
            'description' => 'Kontak, alamat pengiriman, password, dan pengaturan privasi Anda.',
        ],
        'portal.notifikasi' => [
            'area' => 'portal',
            'title' => 'Notifikasi',
            'description' => 'Pemberitahuan brief baru, produk dikirim, permintaan revisi, dan deadline.',
        ],
    ];

    public function __invoke(Request $request, string $page): Response
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return Inertia::render('coming-soon', [
            'page' => self::PAGES[$page] + ['section' => null],
        ]);
    }
}
