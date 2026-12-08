<?php

namespace App\Domain\Shared\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nomor referensi tampilan, mis. CMP-2026-001 (SRS §3.6). Counter direset
 * setiap tahun dan dinaikkan di dalam transaksi dengan row lock agar tidak
 * ganda saat dua permintaan berjalan bersamaan.
 */
final class ReferenceNumber
{
    public static function next(string $prefix, int $digits, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        $number = DB::transaction(function () use ($prefix, $year) {
            DB::table('reference_counters')->insertOrIgnore([
                'prefix' => $prefix,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('reference_counters')
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $next = (int) $counter->last_number + 1;

            DB::table('reference_counters')
                ->where('id', $counter->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        });

        return sprintf('%s-%d-%s', $prefix, $year, str_pad((string) $number, $digits, '0', STR_PAD_LEFT));
    }
}
