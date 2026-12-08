<?php

namespace App\Domain\Shared\Support;

/**
 * Normalisasi nomor telepon Indonesia ke format E.164 (SRS §4.3: disarankan E.164),
 * agar "0812-3456-789", "62812..." dan "+62 812..." dianggap sama saat cek duplikat.
 */
final class PhoneNumber
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $hasPlus = str_starts_with(trim($value), '+');
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        return match (true) {
            $hasPlus => '+'.$digits,
            str_starts_with($digits, '62') => '+'.$digits,
            str_starts_with($digits, '0') => '+62'.substr($digits, 1),
            str_starts_with($digits, '8') => '+62'.$digits,
            default => $digits,
        };
    }
}
