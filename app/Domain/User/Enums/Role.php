<?php

namespace App\Domain\User\Enums;

/**
 * Role pengguna (SRS §2.1). Satu user memiliki tepat satu role.
 */
enum Role: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
    case Finance = 'finance';
    case Management = 'management';
    case Talent = 'talent';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Admin => 'Admin',
            self::Finance => 'Finance',
            self::Management => 'Management',
            self::Talent => 'Talent',
        };
    }

    public function isInternal(): bool
    {
        return $this !== self::Talent;
    }

    /**
     * Role yang dapat dipakai di Area Internal (`/app`).
     *
     * @return list<self>
     */
    public static function internal(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role->isInternal()));
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }

    /**
     * Ekspresi middleware spatie untuk seluruh role internal, mis. "superadmin|admin|finance|management".
     */
    public static function internalMiddleware(): string
    {
        return implode('|', array_map(fn (self $role) => $role->value, self::internal()));
    }
}
