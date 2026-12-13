<?php

namespace App\Domain\Shared\Support;

use Illuminate\Http\Request;

/**
 * Jumlah baris per halaman untuk tabel daftar. Nilai di luar pilihan
 * diabaikan dan kembali ke default, tanpa error validasi.
 */
final class PerPage
{
    public const OPTIONS = [10, 25, 50];

    public const DEFAULT = 10;

    public static function from(Request $request): int
    {
        $value = $request->integer('per_page', self::DEFAULT);

        return in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }
}
