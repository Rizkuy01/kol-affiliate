<?php

namespace App\Domain\Payment\Enums;

/**
 * Status termin (SRS §4.9). Termin dianggap dibayar penuh saat ditandai Paid (FR-PAY-07).
 */
enum PaymentTermStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';

    public function label(): string
    {
        return $this === self::Paid ? 'Dibayar' : 'Belum dibayar';
    }

    public function badge(): string
    {
        return $this === self::Paid ? 'success' : 'warning';
    }
}
