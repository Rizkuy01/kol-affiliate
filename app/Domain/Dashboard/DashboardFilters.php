<?php

namespace App\Domain\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter dashboard internal (FR-DSH-05): periode (bawaan bulan berjalan), campaign, dan PIC.
 * Periode hanya berlaku untuk angka "hasil"; angka kondisi saat ini memakai campaign & PIC saja.
 */
final readonly class DashboardFilters
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?int $campaignId = null,
        public ?int $picId = null,
    ) {}

    /**
     * @param  array{dari?: string|null, sampai?: string|null, campaign?: int|string|null, pic?: int|string|null}  $input
     */
    public static function from(array $input): self
    {
        $from = ! empty($input['dari']) ? CarbonImmutable::parse($input['dari'])->startOfDay() : CarbonImmutable::now()->startOfMonth();
        $to = ! empty($input['sampai']) ? CarbonImmutable::parse($input['sampai'])->startOfDay() : CarbonImmutable::now()->endOfMonth()->startOfDay();

        return new self(
            $from,
            $to->lt($from) ? $from : $to,
            ! empty($input['campaign']) ? (int) $input['campaign'] : null,
            ! empty($input['pic']) ? (int) $input['pic'] : null,
        );
    }

    /**
     * Batasi query kerja sama sesuai campaign & PIC.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeCollaboration(Builder $query): Builder
    {
        return $query
            ->when($this->campaignId, fn (Builder $q, int $id) => $q->where('campaign_id', $id))
            ->when($this->picId, fn (Builder $q, int $id) => $q->where('pic_user_id', $id));
    }

    /**
     * Batasi query entitas yang punya relasi `collaboration` (pengiriman, konten, pengajuan).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeRelated(Builder $query): Builder
    {
        return $query->whereHas('collaboration', fn (Builder $c) => $this->scopeCollaboration($c));
    }

    public function isFiltered(): bool
    {
        return $this->campaignId !== null || $this->picId !== null;
    }

    /**
     * Parameter yang diteruskan ke daftar tujuan, hanya yang didukung daftar tersebut.
     *
     * @param  list<'campaign'|'pic'>  $supported
     * @return array<string, int>
     */
    public function linkParams(array $supported): array
    {
        return array_filter([
            'campaign' => in_array('campaign', $supported, true) ? $this->campaignId : null,
            'pic' => in_array('pic', $supported, true) ? $this->picId : null,
        ]);
    }

    /**
     * @return array{dari: string, sampai: string, campaign: string, pic: string}
     */
    public function toArray(): array
    {
        return [
            'dari' => $this->from->toDateString(),
            'sampai' => $this->to->toDateString(),
            'campaign' => $this->campaignId ? (string) $this->campaignId : '',
            'pic' => $this->picId ? (string) $this->picId : '',
        ];
    }
}
