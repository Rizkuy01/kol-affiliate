<?php

namespace App\Domain\Content\Enums;

/**
 * Status konten (FR-CNT-02). Disederhanakan dari SRS §5.8 atas keputusan user:
 * `draft_submitted` dan `under_review` digabung menjadi "Menunggu review", dan konten
 * wajib disetujui sebelum tayang (OI-03), sehingga "Tayang" hanya dari Disetujui/Terjadwal.
 * Status final (Tayang, Dibatalkan) hanya dapat dikoreksi dengan alasan wajib.
 */
enum DeliverableStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum mulai',
            self::InProgress => 'Dikerjakan',
            self::InReview => 'Menunggu review',
            self::RevisionRequired => 'Perlu revisi',
            self::Approved => 'Disetujui',
            self::Scheduled => 'Terjadwal',
            self::Published => 'Tayang',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Varian badge di frontend (resources/js/components/ui/badge.tsx). */
    public function badge(): string
    {
        return match ($this) {
            self::NotStarted => 'neutral',
            self::InProgress => 'secondary',
            self::InReview => 'warning',
            self::RevisionRequired => 'error',
            self::Approved => 'primary',
            self::Scheduled => 'primary',
            self::Published => 'success',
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
            self::NotStarted => [self::InProgress, self::InReview, self::Cancelled],
            self::InProgress => [self::NotStarted, self::InReview, self::Cancelled],
            self::InReview => [self::RevisionRequired, self::Approved, self::Cancelled],
            self::RevisionRequired => [self::InReview, self::InProgress, self::Cancelled],
            self::Approved => [self::Scheduled, self::Published, self::RevisionRequired, self::Cancelled],
            self::Scheduled => [self::Published, self::Approved, self::Cancelled],
            self::Published => [self::Approved, self::Scheduled],
            self::Cancelled => [self::NotStarted, self::InProgress],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->nextStatuses(), true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Published, self::Cancelled], true);
    }

    /** Perlu revisi wajib disertai catatan untuk talent (FR-CNT-03). */
    public function requiresTalentNote(): bool
    {
        return $this === self::RevisionRequired;
    }

    /** Tayang wajib link konten dan tanggal tayang (FR-CNT-04). */
    public function requiresContentUrl(): bool
    {
        return $this === self::Published;
    }

    /** Status yang masih berjalan dan dapat diberi penanda deadline (FR-CNT-06). */
    public function tracksDeadline(): bool
    {
        return ! $this->isFinal();
    }

    /** Talent sedang ditunggu (belum mulai, dikerjakan, atau revisi): penanda "perlu dikerjakan" di detail talent. */
    public function awaitsTalent(): bool
    {
        return in_array($this, [self::NotStarted, self::InProgress, self::RevisionRequired], true);
    }

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => ! $s->isFinal()));
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::open());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
