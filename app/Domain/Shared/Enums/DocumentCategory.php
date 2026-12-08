<?php

namespace App\Domain\Shared\Enums;

/**
 * Kategori lampiran (SRS §4.10 `attachments.category`).
 */
enum DocumentCategory: string
{
    case Ktp = 'ktp';
    case Npwp = 'npwp';
    case Invoice = 'invoice';
    case Contract = 'contract';
    case ContentProof = 'content_proof';
    case ReceiptProof = 'receipt_proof';
    case TransferProof = 'transfer_proof';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Npwp => 'NPWP',
            self::Invoice => 'Invoice',
            self::Contract => 'Kontrak / dokumen kesepakatan',
            self::ContentProof => 'Bukti konten tayang',
            self::ReceiptProof => 'Bukti terima',
            self::TransferProof => 'Bukti transfer',
            self::Other => 'Lainnya',
        };
    }

    /** KTP dan NPWP hanya boleh diakses Admin dan Finance (NFR-10). */
    public function isSensitive(): bool
    {
        return in_array($this, [self::Ktp, self::Npwp], true);
    }

    /**
     * Dokumen yang dapat diwajibkan pada pengajuan pembayaran (BR-FIN-04).
     *
     * @return list<self>
     */
    public static function forPaymentRequest(): array
    {
        return [self::Invoice, self::Ktp, self::Npwp, self::Contract, self::ContentProof];
    }
}
