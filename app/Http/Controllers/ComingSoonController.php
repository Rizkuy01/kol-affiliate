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
        'pengaturan.sistem' => [
            'area' => 'internal',
            'section' => 'Pengaturan',
            'title' => 'Sistem',
            'description' => 'Ambang batas sistem (misalnya batas hari pengiriman macet) dan daftar job antrean yang gagal.',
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
    ];

    public function __invoke(Request $request, string $page): Response
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return Inertia::render('coming-soon', [
            'page' => self::PAGES[$page] + ['section' => null],
        ]);
    }
}
