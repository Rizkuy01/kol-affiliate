<?php

namespace App\Domain\Collaboration\Support;

use App\Domain\Collaboration\Models\Collaboration;

/**
 * Pemeriksaan BRL-07 sebelum collaboration ditutup (FR-COL-07): deliverable yang
 * belum published/rejected dan pengajuan yang belum paid/cancelled.
 */
class CompletionBlockers
{
    /**
     * Daftar hal yang belum tuntas, mis. ['Deliverable "TikTok Review" masih Draft'].
     * Kosong berarti collaboration dapat ditutup tanpa catatan pengecualian.
     *
     * @return list<string>
     */
    public function for(Collaboration $collaboration): array
    {
        // Diisi saat modul Konten (deliverables) dan Pembayaran (payment_requests) dibuat.
        return [];
    }
}
