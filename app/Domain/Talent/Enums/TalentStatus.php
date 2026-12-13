<?php

namespace App\Domain\Talent\Enums;

/**
 * Status talent (BR-TAL-05). V1.0 tanpa Blacklisted (keputusan pengguna).
 */
enum TalentStatus: string
{
    case Prospect = 'prospect';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Prospect => 'Prospek',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    /**
     * Varian badge di frontend (resources/js/components/ui/badge.tsx).
     */
    public function badge(): string
    {
        return match ($this) {
            self::Prospect => 'warning',
            self::Active => 'success',
            self::Inactive => 'neutral',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
