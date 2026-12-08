<?php

namespace App\Domain\Collaboration\Enums;

use App\Domain\Talent\Models\Talent;

/**
 * Jenis kerja sama (BR-COL-02).
 */
enum CollaborationType: string
{
    case Kol = 'kol';
    case Affiliate = 'affiliate';

    public function label(): string
    {
        return match ($this) {
            self::Kol => 'KOL',
            self::Affiliate => 'Affiliate',
        };
    }

    /** Jenis awal yang disarankan dari tipe talent. */
    public static function suggestedFor(Talent $talent): self
    {
        return $talent->is_affiliate && ! $talent->is_kol ? self::Affiliate : self::Kol;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $t) => ['value' => $t->value, 'label' => $t->label()], self::cases());
    }
}
