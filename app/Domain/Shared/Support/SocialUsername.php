<?php

namespace App\Domain\Shared\Support;

use Illuminate\Support\Str;

/**
 * Username sosial media disimpan tanpa "@" dan huruf kecil, agar cek duplikat
 * "platform + username" (FR-TAL-04) tidak terkecoh variasi penulisan.
 */
final class SocialUsername
{
    public static function normalize(string $value): string
    {
        return Str::lower(ltrim(trim($value), '@'));
    }
}
