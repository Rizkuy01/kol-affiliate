<?php

namespace App\Domain\Payment\Enums;

/**
 * Status pengajuan pembayaran (FR-PAY-09). Tidak diubah manual: dihitung ulang dari
 * status termin setiap kali termin berubah, kecuali Dibatalkan.
 */
enum PaymentRequestStatus: string
{
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum dibayar',
            self::PartiallyPaid => 'Dibayar sebagian',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Varian badge di frontend (resources/js/components/ui/badge.tsx). */
    public function badge(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::PartiallyPaid => 'primary',
            self::Paid => 'success',
            self::Cancelled => 'neutral',
        };
    }

    /** Lunas atau dibatalkan: tidak menahan penutupan kerja sama (BRL-07). */
    public function isFinal(): bool
    {
        return $this === self::Paid || $this === self::Cancelled;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [self::Unpaid->value, self::PartiallyPaid->value];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
