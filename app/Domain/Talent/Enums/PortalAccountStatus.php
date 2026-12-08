<?php

namespace App\Domain\Talent\Enums;

/**
 * Status akun portal di halaman detail talent (FR-INV-08). Dihitung, tidak disimpan.
 */
enum PortalAccountStatus: string
{
    case NotInvited = 'not_invited';
    case Invited = 'invited';
    case Expired = 'expired';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::NotInvited => 'Belum diundang',
            self::Invited => 'Diundang (menunggu)',
            self::Expired => 'Undangan kedaluwarsa',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::NotInvited => 'neutral',
            self::Invited => 'primary',
            self::Expired => 'warning',
            self::Active => 'success',
            self::Inactive => 'error',
        };
    }
}
