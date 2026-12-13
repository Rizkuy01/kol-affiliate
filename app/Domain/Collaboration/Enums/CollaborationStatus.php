<?php

namespace App\Domain\Collaboration\Enums;

/**
 * Status collaboration (FR-COL-06). Dari `on_hold`, collaboration kembali ke
 * status sebelum ditahan (`status_before_hold`) atau dibatalkan.
 */
enum CollaborationStatus: string
{
    case Draft = 'draft';
    case Agreed = 'agreed';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Agreed => 'Disepakati',
            self::InProgress => 'Berjalan',
            self::OnHold => 'Ditunda',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Varian badge di frontend (resources/js/components/ui/badge.tsx).
     */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Agreed => 'secondary',
            self::InProgress => 'success',
            self::OnHold => 'warning',
            self::Completed => 'primary',
            self::Cancelled => 'error',
        };
    }

    /**
     * Status tujuan yang diizinkan. Untuk `on_hold`, `$beforeHold` menentukan
     * status yang dapat dilanjutkan.
     *
     * @return list<self>
     */
    public function nextStatuses(?self $beforeHold = null): array
    {
        return match ($this) {
            self::Draft => [self::Agreed, self::Cancelled],
            self::Agreed => [self::InProgress, self::OnHold, self::Cancelled],
            self::InProgress => [self::Completed, self::OnHold, self::Cancelled],
            self::OnHold => array_values(array_filter([$beforeHold, self::Cancelled])),
            self::Completed, self::Cancelled => [],
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /** Status yang dihitung sebagai kerja sama aktif (berjalan atau akan berjalan). */
    public function isOpen(): bool
    {
        return in_array($this, [self::Agreed, self::InProgress, self::OnHold], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
