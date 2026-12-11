<?php

namespace App\Domain\Report;

use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\ExportSheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Laporan internal RPT-01..07 (FR-RPT). Tiap laporan menyediakan data halaman dan
 * data export dengan filter yang sama, sehingga file selalu cocok dengan layar.
 */
abstract class Report
{
    /** Batas baris pada daftar contoh di halaman; daftar lengkap ada di file export. */
    public const LIST_LIMIT = 20;

    /**
     * @param  array<string, mixed>  $input  Parameter khusus laporan di luar filter umum.
     */
    public function __construct(
        protected readonly DashboardFilters $filters,
        protected readonly User $user,
        protected readonly array $input = [],
    ) {}

    /**
     * Aturan validasi parameter khusus laporan.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [];
    }

    /** Judul laporan, juga jenis data pada log export. */
    abstract public function title(): string;

    /**
     * Filter yang berlaku untuk laporan ini.
     *
     * @return list<'periode'|'campaign'|'pic'>
     */
    public function supportedFilters(): array
    {
        return ['periode', 'campaign', 'pic'];
    }

    /**
     * Props halaman laporan.
     *
     * @return array<string, mixed>
     */
    abstract public function data(): array;

    abstract public function export(): ExportSheet;

    /**
     * @return array<string, string>
     */
    protected function describedFilters(): array
    {
        return $this->filters->describe($this->supportedFilters());
    }

    /**
     * Batasi ke periode laporan berdasarkan ekspresi tanggal (kolom atau SQL mentah).
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    protected function inPeriod(Builder $query, string $dateExpression): Builder
    {
        return $query->whereRaw("{$dateExpression} >= ?", [$this->filters->from->toDateString()])
            ->whereRaw("{$dateExpression} <= ?", [$this->filters->to->toDateString()]);
    }

    /**
     * Tautan ke daftar dengan parameter kosong dibuang.
     *
     * @param  array<string, mixed>  $params
     */
    protected function url(string $route, array $params = []): string
    {
        return route($route, array_filter($params, fn ($v) => $v !== null && $v !== ''));
    }

    protected static function ratio(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole, 4) : null;
    }

    /** Selisih hari kalender (tanpa jam & zona waktu); negatif bila $to lebih awal. */
    protected static function daysBetween(DateTimeInterface $from, DateTimeInterface $to): int
    {
        return (int) CarbonImmutable::parse($from->format('Y-m-d'))->diffInDays(CarbonImmutable::parse($to->format('Y-m-d')), false);
    }
}
