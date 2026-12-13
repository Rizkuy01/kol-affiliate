<?php

namespace App\Domain\Setting\Enums;

/**
 * Ambang batas yang dapat diatur di Pengaturan → Sistem (SRS §5.12 "Nilai yang dapat diatur").
 * Semua bilangan bulat; default dan batasnya didefinisikan di sini.
 */
enum SettingKey: string
{
    case DeadlineWarningDays = 'deadline_warning_days';
    case PaymentDueWarningDays = 'payment_due_warning_days';
    case ShipmentStuckDays = 'shipment_stuck_days';
    case InvitationExpiryHours = 'invitation_expiry_hours';

    public function label(): string
    {
        return match ($this) {
            self::DeadlineWarningDays => 'Batas mendekati deadline',
            self::PaymentDueWarningDays => 'Batas mendekati jatuh tempo pembayaran',
            self::ShipmentStuckDays => 'Batas pengiriman macet',
            self::InvitationExpiryHours => 'Masa berlaku undangan portal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DeadlineWarningDays => 'Konten yang belum tayang ditandai Mendekati Deadline saat deadline tinggal sekian hari. PIC dan talent diberi pengingat (N-06).',
            self::PaymentDueWarningDays => 'Finance, Admin pembuat, dan PIC diberi ringkasan pengingat (N-18) saat termin belum dibayar tinggal sekian hari dari jatuh tempo.',
            self::ShipmentStuckDays => 'Pengiriman ditandai Macet bila statusnya tidak berubah lebih dari sekian hari. PIC diberi pengingat (N-08).',
            self::InvitationExpiryHours => 'Lama tautan undangan portal talent dapat dipakai. Berlaku untuk undangan yang dikirim setelah nilai diubah.',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::DeadlineWarningDays, self::PaymentDueWarningDays, self::ShipmentStuckDays => 'hari',
            self::InvitationExpiryHours => 'jam',
        };
    }

    public function default(): int
    {
        return match ($this) {
            self::DeadlineWarningDays, self::PaymentDueWarningDays, self::ShipmentStuckDays => 3,
            self::InvitationExpiryHours => 72,
        };
    }

    public function min(): int
    {
        return 1;
    }

    public function max(): int
    {
        return match ($this) {
            self::DeadlineWarningDays, self::PaymentDueWarningDays, self::ShipmentStuckDays => 30,
            self::InvitationExpiryHours => 168,
        };
    }

    public function format(int $value): string
    {
        return "{$value} {$this->unit()}";
    }
}
