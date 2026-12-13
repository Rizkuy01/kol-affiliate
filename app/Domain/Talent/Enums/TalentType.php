<?php

namespace App\Domain\Talent\Enums;

use App\Domain\Talent\Models\Talent;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter tipe di daftar talent (SRS §6.1: Semua | KOL | Affiliate).
 * Satu talent dapat bertipe keduanya (BR-TAL-02).
 */
enum TalentType: string
{
    case Kol = 'kol';
    case Affiliate = 'affiliate';
    case Both = 'keduanya';

    public function label(): string
    {
        return match ($this) {
            self::Kol => 'KOL',
            self::Affiliate => 'Affiliate',
            self::Both => 'KOL & Affiliate',
        };
    }

    public static function fromFlags(bool $isKol, bool $isAffiliate): ?self
    {
        return match (true) {
            $isKol && $isAffiliate => self::Both,
            $isKol => self::Kol,
            $isAffiliate => self::Affiliate,
            default => null,
        };
    }

    /**
     * Tab "KOL" menampilkan semua talent yang KOL, termasuk yang juga Affiliate.
     *
     * @param  Builder<Talent>  $query
     */
    public function apply(Builder $query): void
    {
        match ($this) {
            self::Kol => $query->where('is_kol', true),
            self::Affiliate => $query->where('is_affiliate', true),
            self::Both => $query->where('is_kol', true)->where('is_affiliate', true),
        };
    }
}
