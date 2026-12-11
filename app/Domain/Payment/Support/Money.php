<?php

namespace App\Domain\Payment\Support;

/**
 * Hitungan nominal dalam sen (integer) agar penjumlahan termin tidak terkena
 * pembulatan float (BRL-11).
 */
final class Money
{
    public static function toCents(int|float|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** "Rp1.250.000" untuk deskripsi riwayat. */
    public static function format(int|float|string|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }
}
