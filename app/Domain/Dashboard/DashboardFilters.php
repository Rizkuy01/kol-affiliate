<?php

namespace App\Domain\Dashboard;

use App\Domain\Campaign\Models\Campaign;
use App\Models\User;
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

    /** Periode sampai sekian hari dikelompokkan per minggu; lebih panjang per bulan. */
    public const WEEKLY_MAX_DAYS = 62;

    /**
     * @return 'week'|'month'
     */
    public function grouping(): string
    {
        return $this->from->diffInDays($this->to) <= self::WEEKLY_MAX_DAYS ? 'week' : 'month';
    }

    /**
     * Rentang per minggu (Senin–Minggu) atau per bulan, dipotong ke batas periode.
     *
     * @return list<array{start: string, end: string}>
     */
    public function buckets(): array
    {
        $weekly = $this->grouping() === 'week';
        $buckets = [];

        $cursor = $this->from;
        while ($cursor->lte($this->to) && count($buckets) < 60) {
            $end = $weekly ? $cursor->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay() : $cursor->endOfMonth()->startOfDay();
            $end = $end->gt($this->to) ? $this->to : $end;
            $buckets[] = ['start' => $cursor->toDateString(), 'end' => $end->toDateString()];
            $cursor = $end->addDay();
        }

        return $buckets;
    }

    /**
     * @param  array{start: string, end: string}  $bucket
     */
    public static function inBucket(mixed $date, array $bucket): bool
    {
        $day = CarbonImmutable::parse($date)->toDateString();

        return $day >= $bucket['start'] && $day <= $bucket['end'];
    }

    /**
     * Pilihan campaign & PIC untuk bilah filter.
     *
     * @return array{campaigns: list<array{value: string, label: string}>, pics: list<array{value: string, label: string}>}
     */
    public static function options(): array
    {
        return [
            'campaigns' => Campaign::query()->orderByDesc('start_date')->get(['id', 'code', 'name'])
                ->map(fn (Campaign $c) => ['value' => (string) $c->id, 'label' => "{$c->code} · {$c->name}"])->all(),
            'pics' => User::query()->internal()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all(),
        ];
    }

    /**
     * Filter aktif dalam bahasa manusia, mis. untuk log export.
     *
     * @param  list<'periode'|'campaign'|'pic'>  $supported
     * @return array<string, string>
     */
    public function describe(array $supported = ['periode', 'campaign', 'pic']): array
    {
        return array_filter([
            'Periode' => in_array('periode', $supported, true) ? $this->from->format('d/m/Y').' – '.$this->to->format('d/m/Y') : null,
            'Campaign' => in_array('campaign', $supported, true) && $this->campaignId
                ? (Campaign::query()->whereKey($this->campaignId)->value('name') ?? "#{$this->campaignId}") : null,
            'PIC' => in_array('pic', $supported, true) && $this->picId
                ? (User::query()->whereKey($this->picId)->value('name') ?? "#{$this->picId}") : null,
        ]);
    }
}
