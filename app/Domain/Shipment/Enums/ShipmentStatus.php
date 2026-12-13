<?php

namespace App\Domain\Shipment\Enums;

/**
 * Status pengiriman (FR-SHP-05). Disederhanakan dari SRS §5.7 atas permintaan user:
 * `shipped`/`in_transit`/`out_for_delivery` digabung menjadi satu status "Dalam pengiriman".
 * Status final hanya dapat dikoreksi Admin dengan alasan wajib.
 */
enum ShipmentStatus: string
{
    case Packing = 'packing';
    case Ready = 'ready';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Packing => 'Dikemas',
            self::Ready => 'Siap kirim',
            self::InTransit => 'Dalam pengiriman',
            self::Delivered => 'Diterima',
            self::Failed => 'Gagal kirim',
            self::Returned => 'Dikembalikan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Varian badge di frontend (resources/js/components/ui/badge.tsx). */
    public function badge(): string
    {
        return match ($this) {
            self::Packing => 'neutral',
            self::Ready => 'secondary',
            self::InTransit => 'primary',
            self::Delivered => 'success',
            self::Failed => 'error',
            self::Returned => 'warning',
            self::Cancelled => 'neutral',
        };
    }

    /**
     * Status tujuan yang diizinkan. Untuk status final, ini adalah koreksi
     * yang hanya boleh dilakukan dengan alasan (lihat isFinal()).
     *
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Packing => [self::Ready, self::Cancelled],
            self::Ready => [self::Packing, self::InTransit, self::Cancelled],
            self::InTransit => [self::Delivered, self::Failed, self::Returned],
            self::Failed => [self::InTransit, self::Returned, self::Cancelled],
            self::Delivered => [self::InTransit, self::Failed, self::Returned],
            self::Returned => [self::InTransit, self::Delivered],
            self::Cancelled => [self::Packing],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->nextStatuses(), true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned, self::Cancelled], true);
    }

    /** Nomor resi wajib sejak barang diserahkan ke ekspedisi (FR-SHP-03). */
    public function requiresAwb(): bool
    {
        return in_array($this, [self::InTransit, self::Delivered, self::Failed, self::Returned], true);
    }

    /** Barang dan alamat masih dapat diubah selama belum diserahkan ke ekspedisi. */
    public function allowsItemChanges(): bool
    {
        return in_array($this, [self::Packing, self::Ready], true);
    }

    /** Hanya status ini yang dapat menjadi Macet (FR-SHP-08). */
    public function canBeStuck(): bool
    {
        return $this === self::InTransit;
    }

    /** Pengiriman yang dibatalkan tidak menghitung kuantitas alokasi (FR-SHP-02). */
    public function countsTowardsAllocation(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => ! $s->isFinal()));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
