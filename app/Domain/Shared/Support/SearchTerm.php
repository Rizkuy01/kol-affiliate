<?php

namespace App\Domain\Shared\Support;

/**
 * Bantuan pencarian global di tabel daftar: mencocokkan kata kunci ke semua
 * kolom yang tampil, termasuk kolom berlabel (status, role, tipe).
 */
final class SearchTerm
{
    /** Pola LIKE tanpa membedakan huruf besar/kecil (kolom dibungkus LOWER()). */
    public static function like(string $term): string
    {
        return '%'.mb_strtolower(trim($term)).'%';
    }

    /**
     * Label yang mengandung kata kunci, mis. "nonak" → [false => 'Nonaktif'].
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $labels  nilai => label
     * @return list<TKey>
     */
    public static function matchingKeys(array $labels, string $term): array
    {
        $needle = mb_strtolower(trim($term));

        return array_keys(array_filter($labels, fn (string $label) => str_contains(mb_strtolower($label), $needle)));
    }

    /**
     * Nilai status aktif yang cocok dengan kata kunci ("Aktif" / "Nonaktif").
     *
     * @return list<bool>
     */
    public static function matchingActiveStates(string $term): array
    {
        return array_map(fn ($key) => $key === 1, self::matchingKeys([1 => 'Aktif', 0 => 'Nonaktif'], $term));
    }
}
